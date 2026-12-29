<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Support\Money;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orders,
        private CartService $carts,
    ) {}

    private function guestToken(Request $request): ?string
    {
        $t = $request->header('X-Guest-Token') ?: $request->input('guest_token');
        return $t !== null && trim((string) $t) !== '' ? trim((string) $t) : null;
    }

    public function checkout(CheckoutRequest $request): JsonResponse
    {
        $data = $request->validated();
        $confirm = $request->boolean('confirm_price_change');
        $result = $this->orders->checkout($data, $request->user(), $this->guestToken($request), $confirm);

        if ($result['price_changed']) {
            return response()->json([
                'price_changed' => true,
                'message' => 'بعض الأسعار اتغيرت من وقت ما ضفتها للسلة. راجع الإجمالي الجديد وأكد الطلب.',
                'corrected' => $result['corrected'],
            ], 409);
        }

        return response()->json([
            'price_changed' => false,
            'order' => $result['order'],
        ], 201);
    }

    public function myOrders(Request $request): JsonResponse
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with('items')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Order $o) => Presenter::order($o))
            ->values();
        return response()->json($orders);
    }

    public function myOrder(Request $request, int $id): JsonResponse
    {
        $order = Order::where('user_id', $request->user()->id)->with('items')->findOrFail($id);
        return response()->json(Presenter::order($order));
    }

    public function reorder(Request $request, int $id): JsonResponse
    {
        $order = Order::where('user_id', $request->user()->id)->with('items')->findOrFail($id);
        $cart = $this->carts->resolve($request->user(), null, true);
        $res = $this->orders->reorder($order, $cart);
        return response()->json([
            'skipped' => $res['skipped'],
            'cart' => $this->carts->resource($cart),
            'message' => $res['skipped']
                ? 'تمت إضافة المتاح للسلة. عناصر غير متوفرة: '.implode('، ', $res['skipped'])
                : 'تمت إضافة طلبك للسلة.',
        ]);
    }

    public function guestOrder(Request $request, string $orderNumber): JsonResponse
    {
        $token = (string) ($request->header('X-Order-Token') ?: $request->input('token', ''));
        $order = Order::where('order_number', $orderNumber)->with('items')->firstOrFail();
        if ($token === '' || ! hash_equals((string) $order->access_token, $token)) {
            return response()->json(['message' => 'رابط الطلب غير صالح.'], 403);
        }
        return response()->json(Presenter::order($order));
    }

    public function track(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:30'],
        ]);
        $number = strtoupper(trim($data['order_number']));
        $key = 'guest-order-track:'.hash('sha256', $request->ip().'|'.$number);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['code' => 'track_rate_limited'], 429);
        }
        RateLimiter::hit($key, 60);

        $order = Order::where('order_number', $number)->with('items')->first();
        $providedPhone = preg_replace('/\D+/', '', (string) $data['phone']);
        $storedPhone = preg_replace('/\D+/', '', (string) ($order?->phone ?? ''));
        if (!$order || $providedPhone === '' || !hash_equals($storedPhone, $providedPhone)) {
            return response()->json(['code' => 'track_not_found'], 404);
        }

        $timeline = ['pending', 'confirmed', 'preparing', 'shipped', 'delivered'];
        $cancelled = $order->status === 'cancelled';
        $currentIndex = array_search($order->status, $timeline, true);
        $steps = $cancelled ? [] : array_map(fn ($status, $index) => [
            'status' => $status,
            'complete' => $currentIndex !== false && $index <= $currentIndex,
            'current' => $currentIndex === $index,
        ], $timeline, array_keys($timeline));

        return response()->json([
            'order_number' => $order->order_number,
            'status' => $order->status,
            'cancelled' => $cancelled,
            'created_at' => $order->created_at?->toIso8601String(),
            'governorate' => $order->governorate,
            'total_egp' => Money::decimal($order->total_egp),
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->name_snapshot,
                'quantity' => (int) $item->quantity,
                'line_total_egp' => Money::decimal(Money::fromPiasters(Money::toPiasters($item->unit_price_egp) * (int) $item->quantity)),
            ])->values(),
            'timeline' => $steps,
        ]);
    }
}
