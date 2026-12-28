<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $carts) {}

    private function guestToken(Request $request): ?string
    {
        $t = $request->header('X-Guest-Token') ?: $request->input('guest_token');
        return $t !== null && trim((string) $t) !== '' ? trim((string) $t) : null;
    }

    public function show(Request $request): JsonResponse
    {
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        return response()->json($this->carts->resource($cart, $request->filled('governorate') ? (string) $request->input('governorate') : null));
    }

    public function add(AddCartItemRequest $request): JsonResponse
    {
        $data = $request->validated();
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), true);
        if (! $cart) {
            return response()->json(['message' => 'تعذر إنشاء السلة.'], 422);
        }
        if ($data['item_type'] === 'product') {
            $this->carts->addProduct($cart, (int) $data['item_id'], (int) ($data['quantity'] ?? 1), isset($data['variant_id']) ? (int) $data['variant_id'] : null);
        } else {
            $this->carts->addBuild($cart, (int) $data['item_id'], (int) ($data['quantity'] ?? 1));
        }
        return response()->json($this->carts->resource($cart), 201);
    }

    public function update(UpdateCartItemRequest $request, int $item): JsonResponse
    {
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        if (! $cart) {
            return response()->json(['message' => 'السلة غير موجودة.'], 404);
        }
        $this->carts->updateItemQuantity($cart, $item, (int) $request->validated()['quantity']);
        return response()->json($this->carts->resource($cart, $request->filled('governorate') ? (string) $request->input('governorate') : null));
    }

    public function remove(Request $request, int $item): JsonResponse
    {
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        if (! $cart) {
            return response()->json(['message' => 'السلة غير موجودة.'], 404);
        }
        $this->carts->removeItem($cart, $item);
        return response()->json($this->carts->resource($cart, $request->filled('governorate') ? (string) $request->input('governorate') : null));
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        if ($cart) {
            $this->carts->clear($cart);
        }
        return response()->json($this->carts->resource($cart, null));
    }

    public function shipping(Request $request): JsonResponse
    {
        $data = $request->validate([
            'governorate' => ['required', 'string', 'max:100'],
        ], ['governorate.required' => 'اختر المحافظة أولاً.']);
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        $res = $this->carts->resource($cart, $data['governorate']);
        return response()->json([
            'governorate' => $data['governorate'],
            'shipping_egp' => $res['shipping_egp'],
            'shipping_pending' => $res['shipping_pending'],
            'free_shipping' => $res['free_shipping'],
            'subtotal_egp' => $res['subtotal_egp'],
            'total_egp' => $res['total_egp'],
            'has_price_changes' => $res['has_price_changes'],
        ]);
    }
}
