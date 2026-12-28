<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
}
