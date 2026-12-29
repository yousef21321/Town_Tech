<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Coupon;
use App\Services\CartService;
use App\Services\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function __construct(private CartService $carts, private CouponService $coupons) {}

    private function guestToken(Request $request): ?string
    {
        $t = $request->header('X-Guest-Token') ?: $request->input('guest_token');
        return $t !== null && trim((string) $t) !== '' ? trim((string) $t) : null;
    }

    private function context(Request $request): array
    {
        return [
            'user_id' => $request->user()?->id,
            'email' => $request->user()?->email,
            'phone' => $request->user()?->phone,
        ];
    }

    public function show(Request $request): JsonResponse
    {
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        $gov = $request->filled('governorate') ? (string) $request->input('governorate') : null;
        return response()->json($this->carts->resource($cart, $gov, $this->context($request)));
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
        return response()->json($this->carts->resource($cart, null, $this->context($request)), 201);
    }

    public function update(UpdateCartItemRequest $request, int $item): JsonResponse
    {
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        if (! $cart) {
            return response()->json(['message' => 'السلة غير موجودة.'], 404);
        }
        $this->carts->updateItemQuantity($cart, $item, (int) $request->validated()['quantity']);
        return response()->json($this->carts->resource($cart, $request->filled('governorate') ? (string) $request->input('governorate') : null, $this->context($request)));
    }

    public function remove(Request $request, int $item): JsonResponse
    {
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        if (! $cart) {
            return response()->json(['message' => 'السلة غير موجودة.'], 404);
        }
        $this->carts->removeItem($cart, $item);
        return response()->json($this->carts->resource($cart, $request->filled('governorate') ? (string) $request->input('governorate') : null, $this->context($request)));
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        if ($cart) {
            $this->carts->clear($cart);
            $cart->coupon_code = null;
            $cart->saveQuietly();
        }
        return response()->json($this->carts->resource($cart, null, $this->context($request)));
    }

    public function shipping(Request $request): JsonResponse
    {
        $data = $request->validate([
            'governorate' => ['required', 'string', 'max:100'],
        ], ['governorate.required' => 'اختر المحافظة أولاً.']);
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        $res = $this->carts->resource($cart, $data['governorate'], $this->context($request));
        return response()->json([
            'governorate' => $data['governorate'],
            'shipping_egp' => $res['shipping_egp'],
            'shipping_pending' => $res['shipping_pending'],
            'free_shipping' => $res['free_shipping'],
            'subtotal_egp' => $res['subtotal_egp'],
            'discount_egp' => $res['discount_egp'],
            'coupon_code' => $res['coupon_code'],
            'coupon' => $res['coupon'],
            'coupon_error' => $res['coupon_error'],
            'total_egp' => $res['total_egp'],
            'has_price_changes' => $res['has_price_changes'],
        ]);
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'governorate' => ['nullable', 'string', 'max:100'],
        ], [
            'code.required' => 'اكتب كود الخصم.',
        ]);

        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        if (! $cart || $cart->items()->count() === 0) {
            throw ValidationException::withMessages(['coupon_code' => 'السلة فاضية. أضف منتجات أولاً.']);
        }

        $gov = $data['governorate'] ?? null;
        // Validate against current cart
        $res = $this->carts->resource($cart, $gov, $this->context($request));
        $subtotalPi = \App\Support\Money::toPiasters($res['subtotal_egp']);
        // This will throw a ValidationException with a clear Arabic message if invalid
        $this->coupons->validateForCart($data['code'], $res['items'], $subtotalPi, $request->user()?->id, $request->user()?->email, $request->user()?->phone);

        $cart->coupon_code = Coupon::normalizeCode($data['code']);
        $cart->save();

        $fresh = $this->carts->resource($cart->fresh(), $gov, $this->context($request));
        return response()->json($fresh);
    }

    public function removeCoupon(Request $request): JsonResponse
    {
        $cart = $this->carts->resolve($request->user(), $this->guestToken($request), false);
        if ($cart) {
            $cart->coupon_code = null;
            $cart->save();
        }
        $gov = $request->filled('governorate') ? (string) $request->input('governorate') : null;
        return response()->json($this->carts->resource($cart, $gov, $this->context($request)));
    }
}
