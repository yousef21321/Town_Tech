<?php

namespace App\Services;

use App\Models\Build;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Support\Money;
use App\Support\Presenter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public const STATUSES = ['pending', 'confirmed', 'preparing', 'shipped', 'delivered'];

    public function __construct(
        private CartService $carts,
        private ShippingService $shipping,
        private BuildService $builds,
        private CompatibilityService $compat,
        private CouponService $coupons,
    ) {}

    public function nextOrderNumber(): string
    {
        $prefix = 'CS-'.now()->year.'-';
        $max = Order::where('order_number', 'like', $prefix.'%')
            ->selectRaw('MAX(CAST(SUBSTRING(order_number, ?) AS UNSIGNED)) as m', [strlen($prefix) + 1])
            ->value('m');
        $seq = ((int) $max) + 1;
        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{price_changed: bool, order?: array, corrected?: array}
     */
    public function checkout(array $data, ?User $user, ?string $guestToken, bool $confirmPriceChange = false): array
    {
        $cart = $this->carts->resolve($user, $guestToken, false);
        if (! $cart || $cart->items()->count() === 0) {
            throw ValidationException::withMessages(['cart' => 'السلة فاضية.']);
        }

        $phone = \App\Support\Phone::normalize($data['phone']);
        $couponContext = [
            'user_id' => $user?->id,
            'email' => $data['email'] ?? $user?->email,
            'phone' => $phone,
        ];

        $couponCode = $cart->coupon_code ? Coupon::normalizeCode($cart->coupon_code) : null;
        $res = $this->carts->resource($cart, $data['governorate'], $couponContext);

        $unavailable = [];
        $outOfStock = [];
        foreach ($res['items'] as $line) {
            if (! $line['available']) {
                $unavailable[] = $line['name'];
            } elseif (! $line['in_stock']) {
                $outOfStock[] = $line['name'];
            }
        }
        if ($unavailable) {
            throw ValidationException::withMessages([
                'cart' => 'بعض العناصر في السلة لم تعد متاحة: '.implode('، ', $unavailable).'. احذفها وكمل الطلب.',
            ]);
        }
        if ($outOfStock) {
            throw ValidationException::withMessages([
                'cart' => 'الكمية المطلوبة غير متوفرة في المخزون: '.implode('، ', $outOfStock).'.',
            ]);
        }
        if ($res['count'] === 0) {
            throw ValidationException::withMessages(['cart' => 'السلة فاضية.']);
        }

        $minOrder = Money::toPiasters(Setting::get('minimum_order_value', '0'));
        $subtotalPi = Money::toPiasters($res['subtotal_egp']);
        if ($minOrder > 0 && $subtotalPi < $minOrder) {
            throw ValidationException::withMessages([
                'cart' => 'الحد الأدنى لقيمة الطلب هو '.Money::fromPiasters($minOrder).' ج.م.',
            ]);
        }

        // Coupon re-validation at order creation (source of truth).
        $couponResult = null;
        if ($couponCode) {
            $couponResult = $this->coupons->validateForCart(
                $couponCode,
                $res['items'],
                $subtotalPi,
                $user?->id,
                $data['email'] ?? $user?->email,
                $phone,
            );
            // Recompute totals using validated coupon (cart resource may have already dropped invalid one).
            $discountPi = $couponResult['discount_piasters'];
            $shippingPi = Money::toPiasters($res['shipping_egp'] ?? '0');
            $shippingPending = (bool) ($res['shipping_pending'] ?? false);
            $freeShipping = (bool) ($res['free_shipping'] ?? false);
            if ($couponResult['free_shipping'] && ! $shippingPending) {
                $shippingPi = 0;
                $freeShipping = true;
            }
            $totalPi = max(0, $subtotalPi - $discountPi + $shippingPi);
            $res['discount_egp'] = Money::fromPiasters($discountPi);
            $res['shipping_egp'] = Money::fromPiasters($shippingPi);
            $res['shipping_pending'] = $shippingPending;
            $res['free_shipping'] = $freeShipping;
            $res['total_egp'] = Money::fromPiasters($totalPi);
            $res['coupon_code'] = $couponResult['coupon']->code;
            $res['coupon'] = [
                'id' => $couponResult['coupon']->id,
                'code' => $couponResult['coupon']->code,
                'type' => $couponResult['coupon']->type,
            ];
        } else {
            // Ensure no stale discount
            $shippingPi = Money::toPiasters($res['shipping_egp'] ?? '0');
            $res['discount_egp'] = $res['discount_egp'] ?? '0.00';
            $res['total_egp'] = Money::fromPiasters(max(0, $subtotalPi - Money::toPiasters($res['discount_egp']) + $shippingPi));
        }

        $totalPi = Money::toPiasters($res['total_egp']);
        $expected = $data['expected_total_egp'] ?? null;
        $expectedMismatch = $expected !== null && $expected !== '' && Money::toPiasters($expected) !== $totalPi;

        if (! $confirmPriceChange && ($res['has_price_changes'] || $expectedMismatch)) {
            return ['price_changed' => true, 'corrected' => $res];
        }

        // Build compatibility validation (server-side, before saving order)
        $builds = [];
        foreach ($res['items'] as $line) {
            if ($line['item_type'] !== 'build') {
                continue;
            }
            $build = Build::with(['items.product.attributeValues.attribute', 'items.product.brand', 'items.product.images'])
                ->find($line['item_id']);
            if (! $build || $build->items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'إحدى التجميعات في السلة لم تعد متاحة.']);
            }
            $hard = $this->compat->hardIssues($this->compat->evaluateBuild($build));
            if ($hard) {
                throw ValidationException::withMessages([
                    'cart' => 'تجميعة «'.$build->name.'» بها تعارض: '.implode(' — ', array_column($hard, 'message_ar')),
                ]);
            }
            $builds[$line['item_id']] = $build;
        }

        $order = DB::transaction(function () use ($data, $user, $cart, $res, $builds, $phone, $couponResult, $couponCode) {
            // Lock coupon row for usage-limit safety
            $lockedCoupon = null;
            $discountPi = 0;
            if ($couponResult) {
                $lockedCoupon = Coupon::where('id', $couponResult['coupon']->id)->lockForUpdate()->first();
                if (! $lockedCoupon) {
                    throw ValidationException::withMessages(['coupon_code' => 'كود الخصم غير صحيح.']);
                }
                // Re-check limits under lock
                if ($lockedCoupon->usage_limit_total !== null) {
                    $used = CouponRedemption::where('coupon_id', $lockedCoupon->id)->count();
                    if ($used >= $lockedCoupon->usage_limit_total) {
                        throw ValidationException::withMessages(['coupon_code' => 'تم استهلاك الحد الأقصى لاستخدام هذا الكوبون.']);
                    }
                }
                if ($lockedCoupon->usage_limit_per_user !== null) {
                    $perUser = (int) $lockedCoupon->usage_limit_per_user;
                    $usedByUser = 0;
                    if ($user?->id) {
                        $usedByUser = CouponRedemption::where('coupon_id', $lockedCoupon->id)->where('user_id', $user->id)->count();
                    } else {
                        $email = isset($data['email']) && $data['email'] !== '' ? mb_strtolower(trim((string) $data['email'])) : null;
                        $usedByUser = CouponRedemption::where('coupon_id', $lockedCoupon->id)
                            ->whereHas('order', function ($q) use ($email, $phone) {
                                $q->where(function ($w) use ($email, $phone) {
                                    $w->orWhere('phone', $phone);
                                    if ($email) $w->orWhereRaw('LOWER(email) = ?', [$email]);
                                });
                            })->count();
                    }
                    if ($usedByUser >= $perUser) {
                        throw ValidationException::withMessages(['coupon_code' => 'لقد استخدمت هذا الكوبون من قبل ولا يمكن استخدامه مرة أخرى.']);
                    }
                }
                $discountPi = $this->coupons->computeDiscountPiasters($lockedCoupon, Money::toPiasters($res['subtotal_egp']));
            }

            $order = Order::create([
                'order_number' => $this->nextOrderNumber(),
                'user_id' => $user?->id,
                'coupon_id' => $lockedCoupon?->id,
                'coupon_code' => $lockedCoupon?->code,
                'customer_name' => $data['customer_name'],
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'governorate' => $data['governorate'],
                'address' => $data['address'],
                'notes' => $data['notes'] ?? null,
                'subtotal_egp' => $res['subtotal_egp'],
                'shipping_egp' => $res['shipping_egp'] ?? '0.00',
                'discount_amount' => Money::fromPiasters($discountPi),
                'total_egp' => $res['total_egp'],
                'status' => 'pending',
                'payment_method' => $data['payment_method'] ?? 'cash_on_delivery',
                'payment_status' => 'pending',
                'shipping_pending' => (bool) $res['shipping_pending'],
                'access_token' => (string) Str::uuid(),
            ]);

            foreach ($res['items'] as $line) {
                if ($line['item_type'] === 'product') {
                    $name = $line['name'];
                    if (! empty($line['variant']['name'])) {
                        $name .= ' - '.$line['variant']['name'];
                    }
                    OrderItem::create([
                        'order_id' => $order->id,
                        'item_type' => 'product',
                        'item_id' => $line['item_id'],
                        'variant_id' => $line['variant_id'],
                        'name_snapshot' => $name,
                        'unit_price_egp' => $line['unit_price_egp'],
                        'quantity' => $line['quantity'],
                        'parts_snapshot' => null,
                    ]);

                    if ($line['variant_id']) {
                        $variant = ProductVariant::find($line['variant_id']);
                        if ($variant) {
                            $variant->stock_quantity = max(0, $variant->stock_quantity - $line['quantity']);
                            $variant->save();
                        }
                    } else {
                        $product = Product::find($line['item_id']);
                        if ($product) {
                            $product->stock_quantity = max(0, $product->stock_quantity - $line['quantity']);
                            $product->save();
                        }
                    }
                } else {
                    $build = $builds[$line['item_id']];
                    $parts = $this->builds->partsSnapshot($build);
                    OrderItem::create([
                        'order_id' => $order->id,
                        'item_type' => 'build',
                        'item_id' => $build->id,
                        'variant_id' => null,
                        'name_snapshot' => $build->name,
                        'unit_price_egp' => $line['unit_price_egp'],
                        'quantity' => $line['quantity'],
                        'parts_snapshot' => $parts,
                    ]);
                    foreach ($build->items as $bi) {
                        $comp = Product::find($bi->product_id);
                        if ($comp) {
                            $take = max(1, (int) $bi->quantity) * $line['quantity'];
                            $comp->stock_quantity = max(0, $comp->stock_quantity - $take);
                            $comp->save();
                        }
                    }
                }
            }

            if ($lockedCoupon) {
                $this->coupons->recordRedemption($lockedCoupon, $order, $discountPi, $user?->id);
            }

            $cart->items()->delete();
            $cart->coupon_code = null;
            $cart->saveQuietly();

            return $order->fresh('items');
        });

        return ['price_changed' => false, 'order' => Presenter::order($order, true)];
    }

    /**
     * Admin conversion of a custom build request into an order.
     */
    public function convertBuildToOrder(Build $build, array $data): Order
    {
        $build->load(['items.product.attributeValues.attribute', 'items.product.images', 'items.product.brand']);
        if ($build->items->isEmpty()) {
            throw ValidationException::withMessages(['build' => 'التجميعة لا تحتوي على قطع.']);
        }
        $hard = $this->compat->hardIssues($this->compat->evaluateBuild($build));
        if ($hard) {
            throw ValidationException::withMessages([
                'build' => 'لا يمكن تحويل التجميعة لطلب: '.implode(' — ', array_column($hard, 'message_ar')),
            ]);
        }
        foreach ($build->items as $bi) {
            $available = $bi->product?->stock_quantity ?? 0;
            if ($available < $bi->quantity) {
                throw ValidationException::withMessages([
                    'build' => 'الكمية المتاحة من «'.($bi->product?->name ?? 'قطعة').'» غير كافية (المتاح: '.$available.').',
                ]);
            }
        }

        $phone = \App\Support\Phone::normalize($data['phone']);
        $subtotalPi = Money::toPiasters($build->total_egp);
        $quote = $this->shipping->quote($data['governorate'], $subtotalPi);
        $shippingPi = Money::toPiasters($quote['cost_egp']);
        $totalPi = $subtotalPi + $shippingPi;

        return DB::transaction(function () use ($build, $data, $phone, $quote, $shippingPi, $totalPi) {
            $order = Order::create([
                'order_number' => $this->nextOrderNumber(),
                'user_id' => $build->user_id,
                'customer_name' => $data['customer_name'] ?? $build->customer_name ?? 'عميل تجميعة',
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'governorate' => $data['governorate'],
                'address' => $data['address'],
                'notes' => $data['notes'] ?? null,
                'subtotal_egp' => Money::decimal($build->total_egp),
                'shipping_egp' => Money::fromPiasters($shippingPi),
                'discount_amount' => '0.00',
                'total_egp' => Money::fromPiasters($totalPi),
                'status' => 'pending',
                'payment_method' => $data['payment_method'] ?? 'cash_on_delivery',
                'payment_status' => 'pending',
                'shipping_pending' => (bool) $quote['shipping_pending'],
                'access_token' => (string) Str::uuid(),
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'item_type' => 'build',
                'item_id' => $build->id,
                'variant_id' => null,
                'name_snapshot' => $build->name,
                'unit_price_egp' => Money::decimal($build->total_egp),
                'quantity' => 1,
                'parts_snapshot' => $this->builds->partsSnapshot($build),
            ]);

            foreach ($build->items as $bi) {
                $comp = Product::find($bi->product_id);
                if ($comp) {
                    $comp->stock_quantity = max(0, $comp->stock_quantity - max(1, (int) $bi->quantity));
                    $comp->save();
                }
            }

            $build->converted_order_id = $order->id;
            $build->request_status = 'converted';
            $build->save();

            return $order->fresh('items');
        });
    }

    public function updateStatus(Order $order, string $status, ?string $reason = null): Order
    {
        if ($status === 'cancelled') {
            if (in_array($order->status, ['delivered', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => $order->status === 'cancelled' ? 'الطلب ملغي بالفعل.' : 'لا يمكن إلغاء طلب تم تسليمه.',
                ]);
            }
            if (! $reason || mb_strlen(trim($reason)) < 2) {
                throw ValidationException::withMessages(['cancelled_reason' => 'اكتب سبب الإلغاء.']);
            }
            return DB::transaction(function () use ($order, $reason) {
                $order->status = 'cancelled';
                $order->cancelled_reason = trim($reason);
                $order->save();
                // Decrement coupon usage by removing redemption(s) for this order.
                CouponRedemption::where('order_id', $order->id)->delete();
                return $order->fresh('items');
            });
        }

        if (! in_array($status, self::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'حالة الطلب غير صحيحة.']);
        }
        if ($order->status === 'cancelled') {
            throw ValidationException::withMessages(['status' => 'لا يمكن تعديل حالة طلب ملغي.']);
        }
        $currentIdx = array_search($order->status, self::STATUSES, true);
        $newIdx = array_search($status, self::STATUSES, true);
        if ($currentIdx === false || $newIdx <= $currentIdx) {
            throw ValidationException::withMessages(['status' => 'لا يمكن الرجوع لحالة سابقة للطلب.']);
        }

        $order->status = $status;
        if ($status === 'delivered' && $order->payment_method === 'cash_on_delivery' && $order->payment_status !== 'paid') {
            $order->payment_status = 'paid';
        }
        $order->save();
        return $order->fresh('items');
    }

    /**
     * Add an order's items back to the cart.
     *
     * @return array{skipped: array<int, string>}
     */
    public function reorder(Order $order, Cart $cart): array
    {
        $skipped = [];
        foreach ($order->items as $item) {
            try {
                if ($item->item_type === 'product') {
                    $this->carts->addProduct($cart, (int) $item->item_id, (int) $item->quantity, $item->variant_id ? (int) $item->variant_id : null);
                } elseif ($item->item_type === 'build') {
                    $this->carts->addBuild($cart, (int) $item->item_id, (int) $item->quantity);
                }
            } catch (ValidationException $e) {
                $skipped[] = $item->name_snapshot;
            }
        }
        return ['skipped' => $skipped];
    }
}
