<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\Money;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): JsonResponse
    {
        $query = $this->filtered($request);
        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $paginator = $query->with('items')->orderByDesc('id')->paginate($perPage)->withQueryString();

        $summary = [
            'pending' => Order::where('status', 'pending')->count(),
            'confirmed' => Order::where('status', 'confirmed')->count(),
            'preparing' => Order::where('status', 'preparing')->count(),
            'shipped' => Order::where('status', 'shipped')->count(),
            'delivered' => Order::where('status', 'delivered')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
        ];

        $paginator->through(fn (Order $o) => Presenter::order($o));
        return response()->json(array_merge($paginator->toArray(), ['summary' => $summary]));
    }

    public function show(Order $order): JsonResponse
    {
        $order->load('items');
        return response()->json(Presenter::order($order));
    }

    public function updateStatus(OrderStatusRequest $request, Order $order): JsonResponse
    {
        $data = $request->validated();
        $updated = $this->orders->updateStatus($order, $data['status'], $data['cancelled_reason'] ?? null);
        $updated->load('items');
        return response()->json([
            'order' => Presenter::order($updated),
            'message' => $data['status'] === 'cancelled' ? 'تم إلغاء الطلب.' : 'تم تحديث حالة الطلب.',
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $orders = $this->filtered($request)->with('items')->orderBy('id')->get();
        $filename = 'orders-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Arabic shows correctly in Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'رقم الطلب', 'التاريخ', 'الاسم', 'الموبايل', 'الإيميل', 'المحافظة', 'العنوان',
                'الإجمالي الفرعي', 'الشحن', 'الإجمالي', 'الحالة', 'طريقة الدفع', 'حالة الدفع', 'الملاحظات', 'الأصناف',
            ]);
            foreach ($orders as $order) {
                $items = $order->items->map(function ($i) {
                    $name = $i->name_snapshot;
                    if ($i->item_type === 'build' && ! empty($i->parts_snapshot)) {
                        $parts = collect($i->parts_snapshot)->map(fn ($p) => ($p['slot_label_ar'] ?? $p['slot'] ?? '').': '.($p['name'] ?? '').' ×'.($p['quantity'] ?? 1))->implode(' | ');
                        $name .= ' ['.$parts.']';
                    }
                    return $name.' ×'.$i->quantity.' @ '.Money::decimal($i->unit_price_egp);
                })->implode(' ; ');

                fputcsv($out, [
                    $order->order_number,
                    $order->created_at?->format('Y-m-d H:i'),
                    $order->customer_name,
                    $order->phone,
                    $order->email,
                    $order->governorate,
                    $order->address,
                    Money::decimal($order->subtotal_egp),
                    Money::decimal($order->shipping_egp),
                    Money::decimal($order->total_egp),
                    Order::statusLabel((string) $order->status),
                    $order->payment_method,
                    $order->payment_status,
                    $order->notes,
                    $items,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request)
    {
        $query = Order::query();
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }
        if ($request->filled('governorate')) {
            $query->where('governorate', $request->input('governorate'));
        }
        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($w) use ($q) {
                $w->where('order_number', 'like', '%'.$q.'%')
                    ->orWhere('customer_name', 'like', '%'.$q.'%')
                    ->orWhere('phone', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            });
        }
        return $query;
    }
}
