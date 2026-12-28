<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Build;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $todayOrders = Order::whereDate('created_at', today())->count();
        $todayRevenuePi = Money::toPiasters(Order::whereDate('created_at', today())->where('status', '!=', 'cancelled')->sum('total_egp'));
        $monthRevenuePi = Money::toPiasters(
            Order::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->where('status', '!=', 'cancelled')
                ->sum('total_egp')
        );
        $pendingOrders = Order::where('status', 'pending')->count();
        $pendingRequests = Build::where('quote_requested', true)
            ->whereNotIn('request_status', ['converted', 'closed'])
            ->count();

        $lowStock = Product::where('is_active', true)
            ->whereColumn('stock_quantity', '<=', 'low_stock_alert')
            ->orderBy('stock_quantity')
            ->limit(20)
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'stock_quantity' => $p->stock_quantity,
                'low_stock_alert' => $p->low_stock_alert,
            ])->values()->all();

        $bestSellers = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', 'cancelled')
            ->where('order_items.item_type', 'product')
            ->select('order_items.item_id', DB::raw('SUM(order_items.quantity) as sold'))
            ->groupBy('order_items.item_id')
            ->orderByDesc('sold')
            ->limit(8)
            ->get()
            ->map(function ($row) {
                $p = Product::find($row->item_id);
                return [
                    'product_id' => (int) $row->item_id,
                    'name' => $p?->name ?? 'منتج محذوف',
                    'sku' => $p?->sku,
                    'sold' => (int) $row->sold,
                ];
            })->values()->all();

        $latestOrders = Order::with('items')->orderByDesc('id')->limit(6)->get()->map(fn (Order $o) => [
            'id' => $o->id,
            'order_number' => $o->order_number,
            'customer_name' => $o->customer_name,
            'total_egp' => Money::decimal($o->total_egp),
            'status' => $o->status,
            'created_at' => $o->created_at?->toIso8601String(),
        ])->values()->all();

        return response()->json([
            'today_orders' => $todayOrders,
            'today_revenue_egp' => Money::fromPiasters($todayRevenuePi),
            'month_revenue_egp' => Money::fromPiasters($monthRevenuePi),
            'pending_orders' => $pendingOrders,
            'pending_build_requests' => $pendingRequests,
            'low_stock' => $lowStock,
            'best_sellers' => $bestSellers,
            'latest_orders' => $latestOrders,
        ]);
    }
}
