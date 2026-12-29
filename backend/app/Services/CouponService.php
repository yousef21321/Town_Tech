<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class CouponService
{
    /**
     * @param array<int,array<string,mixed>> $cartItems cart resource items
     * @return array{coupon:Coupon, discount_egp:string, discount_piasters:int, free_shipping:bool}
     */
    public function validateForCart(string $code, array $cartItems, int $subtotalPi, ?int $userId = null, ?string $customerEmail = null, ?string $customerPhone = null): array
    {
        $code = Coupon::normalizeCode($code);
        $coupon = Coupon::with(['categories:id', 'products:id'])->where('code', $code)->first();

        if (! $coupon) {
            throw ValidationException::withMessages(['coupon_code' => 'كود الخصم غير صحيح.']);
        }
        if (! $coupon->is_active) {
            throw ValidationException::withMessages(['coupon_code' => 'كود الخصم غير مفعّل حاليًا.']);
        }

        $now = now();
        if ($coupon->starts_at && $now->lt($coupon->starts_at)) {
            throw ValidationException::withMessages(['coupon_code' => 'كود الخصم لم يبدأ بعد.']);
        }
        if ($coupon->ends_at && $now->gt($coupon->ends_at)) {
            throw ValidationException::withMessages(['coupon_code' => 'انتهت صلاحية كود الخصم.']);
        }

        if ($coupon->min_order_total !== null) {
            $minPi = Money::toPiasters($coupon->min_order_total);
            if ($subtotalPi < $minPi) {
                throw ValidationException::withMessages(['coupon_code' => 'الحد الأدنى لاستخدام هذا الكوبون هو '.Money::fromPiasters($minPi).' ج.م.']);
            }
        }

        if ($coupon->usage_limit_total !== null) {
            $used = CouponRedemption::where('coupon_id', $coupon->id)->count();
            if ($used >= $coupon->usage_limit_total) {
                throw ValidationException::withMessages(['coupon_code' => 'تم استهلاك الحد الأقصى لاستخدام هذا الكوبون.']);
            }
        }

        if ($coupon->usage_limit_per_user !== null) {
            $perUser = (int) $coupon->usage_limit_per_user;
            $usedByUser = 0;
            if ($userId) {
                $usedByUser = CouponRedemption::where('coupon_id', $coupon->id)
                    ->where('user_id', $userId)
                    ->count();
            } else {
                $email = $customerEmail ? mb_strtolower(trim($customerEmail)) : null;
                $phone = $customerPhone ? \App\Support\Phone::normalize($customerPhone) : null;
                if ($email || $phone) {
                    $usedByUser = CouponRedemption::where('coupon_id', $coupon->id)
                        ->whereHas('order', function ($q) use ($email, $phone) {
                            $q->where(function ($w) use ($email, $phone) {
                                if ($phone) {
                                    $w->orWhere('phone', $phone);
                                }
                                if ($email) {
                                    $w->orWhereRaw('LOWER(email) = ?', [$email]);
                                }
                            });
                        })->count();
                }
            }
            if ($usedByUser >= $perUser) {
                throw ValidationException::withMessages(['coupon_code' => 'لقد استخدمت هذا الكوبون من قبل ولا يمكن استخدامه مرة أخرى.']);
            }
        }

        if ($coupon->applies_to !== 'all') {
            $this->assertAppliesToCart($coupon, $cartItems);
        }

        $discountPi = $this->computeDiscountPiasters($coupon, $subtotalPi);
        if ($coupon->type !== 'free_shipping' && $discountPi <= 0) {
            throw ValidationException::withMessages(['coupon_code' => 'لا يمكن تطبيق هذا الكوبون على السلة الحالية.']);
        }

        return [
            'coupon' => $coupon,
            'discount_egp' => Money::fromPiasters($discountPi),
            'discount_piasters' => $discountPi,
            'free_shipping' => $coupon->type === 'free_shipping',
        ];
    }

    /**
     * @param array<int,array<string,mixed>> $cartItems
     */
    private function assertAppliesToCart(Coupon $coupon, array $cartItems): void
    {
        $eligibleSubtotalPi = 0;
        $categoryIds = $coupon->relationLoaded('categories') ? $coupon->categories->pluck('id')->all() : $coupon->categories()->pluck('main_categories.id')->all();
        $productIds = $coupon->relationLoaded('products') ? $coupon->products->pluck('id')->all() : $coupon->products()->pluck('products.id')->all();

        foreach ($cartItems as $line) {
            if (! ($line['available'] ?? false)) continue;
            $linePi = Money::toPiasters($line['line_total_egp'] ?? '0');
            if ($coupon->applies_to === 'products') {
                if (($line['item_type'] ?? '') === 'product' && in_array((int) $line['item_id'], array_map('intval', $productIds), true)) {
                    $eligibleSubtotalPi += $linePi;
                }
            } elseif ($coupon->applies_to === 'categories') {
                if (($line['item_type'] ?? '') === 'product') {
                    $catId = (int) ($line['category_id'] ?? 0);
                    if ($catId && in_array($catId, array_map('intval', $categoryIds), true)) {
                        $eligibleSubtotalPi += $linePi;
                    }
                } elseif (($line['item_type'] ?? '') === 'build') {
                    // Builds: eligible if any part belongs to an allowed category.
                    $parts = $line['parts'] ?? [];
                    foreach ($parts as $part) {
                        $catId = (int) ($part['category_id'] ?? 0);
                        if ($catId && in_array($catId, array_map('intval', $categoryIds), true)) {
                            $eligibleSubtotalPi += $linePi;
                            break;
                        }
                    }
                }
            }
        }

        if ($eligibleSubtotalPi <= 0) {
            throw ValidationException::withMessages(['coupon_code' => 'هذا الكوبون لا ينطبق على المنتجات الموجودة في السلة.']);
        }
    }

    public function computeDiscountPiasters(Coupon $coupon, int $subtotalPi): int
    {
        if ($coupon->type === 'free_shipping') {
            return 0;
        }
        if ($coupon->type === 'fixed') {
            $valuePi = Money::toPiasters($coupon->value);
            if ($valuePi > $subtotalPi) {
                throw ValidationException::withMessages(['coupon_code' => 'قيمة الكوبون أكبر من إجمالي السلة.']);
            }
            return min($valuePi, $subtotalPi);
        }
        // percent
        $percent = (float) $coupon->value;
        $discountPi = (int) round($subtotalPi * ($percent / 100));
        if ($coupon->max_discount !== null) {
            $maxPi = Money::toPiasters($coupon->max_discount);
            $discountPi = min($discountPi, $maxPi);
        }
        return max(0, min($discountPi, $subtotalPi));
    }

    public function recordRedemption(Coupon $coupon, Order $order, int $discountPi, ?int $userId): CouponRedemption
    {
        return CouponRedemption::create([
            'coupon_id' => $coupon->id,
            'user_id' => $userId,
            'order_id' => $order->id,
            'code' => $coupon->code,
            'discount_amount' => Money::fromPiasters($discountPi),
            'created_at' => now(),
        ]);
    }
}
