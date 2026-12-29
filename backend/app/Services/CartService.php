<?php

namespace App\Services;

use App\Models\Build;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function __construct(
        private CompatibilityService $compat,
        private BuildService $builds,
        private ShippingService $shipping,
        private CouponService $coupons,
    ) {}

    public function resolve(?User $user, ?string $guestToken, bool $create = true): ?Cart
    {
        if ($user) {
            $cart = Cart::firstOrCreate(['user_id' => $user->id]);
            if ($guestToken) {
                $this->mergeGuestInto($cart, $guestToken);
            }
            return $cart;
        }

        if (! $guestToken) {
            return null;
        }
        $guestToken = trim($guestToken);
        if ($guestToken === '') {
            return null;
        }

        if ($create) {
            return Cart::firstOrCreate(['guest_token' => $guestToken], ['user_id' => null]);
        }
        return Cart::whereNull('user_id')->where('guest_token', $guestToken)->first();
    }

    public function mergeGuestInto(Cart $userCart, string $guestToken): void
    {
        $guestCart = Cart::whereNull('user_id')->where('guest_token', trim($guestToken))->first();
        if (! $guestCart || $guestCart->id === $userCart->id) {
            return;
        }

        foreach ($guestCart->items as $gItem) {
            $existing = $userCart->items()
                ->where('item_type', $gItem->item_type)
                ->where('item_id', $gItem->item_id)
                ->when($gItem->variant_id, fn ($q) => $q->where('variant_id', $gItem->variant_id))
                ->when(! $gItem->variant_id, fn ($q) => $q->whereNull('variant_id'))
                ->first();

            if ($existing) {
                $existing->quantity += $gItem->quantity;
                $existing->save();
                $gItem->delete();
            } else {
                $gItem->cart_id = $userCart->id;
                $gItem->save();
            }
        }
        $guestCart->delete();
    }

    public function addProduct(Cart $cart, int $productId, int $quantity = 1, ?int $variantId = null): CartItem
    {
        $product = Product::with(['variants', 'images'])->published()->find($productId);
        if (! $product) {
            throw ValidationException::withMessages(['product' => 'المنتج غير متوفر حاليًا.']);
        }

        $pricePi = Money::toPiasters($product->price_egp);
        $stock = $product->stock_quantity;
        $meta = ['name' => $product->name, 'image' => $product->mainImagePath()];

        if ($variantId) {
            $variant = $product->variants->firstWhere('id', $variantId);
            if (! $variant || ! $variant->is_active) {
                throw ValidationException::withMessages(['variant' => 'الاختيار المطلوب غير متوفر.']);
            }
            $pricePi += Money::toPiasters($variant->price_delta_egp);
            $stock = $variant->stock_quantity;
            $meta['variant'] = ['id' => $variant->id, 'name' => $variant->name];
        }
        $pricePi = max(0, $pricePi);
        $quantity = max(1, min(99, $quantity));

        $existing = $cart->items()
            ->where('item_type', 'product')
            ->where('item_id', $product->id)
            ->when($variantId, fn ($q) => $q->where('variant_id', $variantId))
            ->when(! $variantId, fn ($q) => $q->whereNull('variant_id'))
            ->first();

        $newQty = ($existing?->quantity ?? 0) + $quantity;
        if ($newQty > $stock) {
            throw ValidationException::withMessages([
                'quantity' => 'الكمية المطلوبة من «'.$product->name.'» غير متوفرة في المخزون (المتاح: '.$stock.').',
            ]);
        }

        if ($existing) {
            $existing->quantity = $newQty;
            $existing->save();
            return $existing;
        }

        return $cart->items()->create([
            'item_type' => 'product',
            'item_id' => $product->id,
            'variant_id' => $variantId ?: null,
            'quantity' => $quantity,
            'unit_price_egp' => Money::fromPiasters($pricePi),
            'meta' => $meta,
        ]);
    }

    public function addBuild(Cart $cart, int $buildId, int $quantity = 1): CartItem
    {
        $build = Build::with(['items.product'])->published()->find($buildId);
        if (! $build) {
            throw ValidationException::withMessages(['build' => 'التجميعة غير متاحة حاليًا.']);
        }

        $this->assertBuildCompatible($build);

        $existing = $cart->items()
            ->where('item_type', 'build')
            ->where('item_id', $build->id)
            ->whereNull('variant_id')
            ->first();

        $quantity = max(1, min(99, $quantity));
        $newQty = ($existing?->quantity ?? 0) + $quantity;
        $this->assertBuildStock($build, $newQty);

        if ($existing) {
            $existing->quantity = $newQty;
            $existing->save();
            return $existing;
        }

        return $cart->items()->create([
            'item_type' => 'build',
            'item_id' => $build->id,
            'variant_id' => null,
            'quantity' => $quantity,
            'unit_price_egp' => Money::decimal($build->total_egp),
            'meta' => [
                'build_id' => $build->id,
                'name' => $build->name,
                'platform' => $build->platform,
                'image' => $build->image_path,
                'parts' => $this->builds->partsSnapshot($build),
            ],
        ]);
    }

    public function addCustomBuildToCart(Cart $cart, Build $build): CartItem
    {
        $this->assertBuildCompatible($build);
        $this->assertBuildStock($build, 1);

        return $cart->items()->create([
            'item_type' => 'build',
            'item_id' => $build->id,
            'variant_id' => null,
            'quantity' => 1,
            'unit_price_egp' => Money::decimal($build->total_egp),
            'meta' => [
                'build_id' => $build->id,
                'name' => $build->name,
                'platform' => $build->platform,
                'image' => $build->image_path,
                'parts' => $this->builds->partsSnapshot($build),
            ],
        ]);
    }

    public function updateItemQuantity(Cart $cart, int $itemId, int $quantity): ?CartItem
    {
        $item = $cart->items()->whereKey($itemId)->first();
        if (! $item) {
            throw ValidationException::withMessages(['item' => 'العنصر غير موجود في السلة.']);
        }

        if ($quantity <= 0) {
            $item->delete();
            return null;
        }
        $quantity = min(99, $quantity);

        if ($item->item_type === 'product') {
            $product = Product::with('variants')->find($item->item_id);
            if (! $product || $product->status !== 'published' || ! $product->is_active) {
                throw ValidationException::withMessages(['quantity' => 'المنتج غير متوفر حاليًا.']);
            }
            $stock = $product->stock_quantity;
            if ($item->variant_id) {
                $variant = $product->variants->firstWhere('id', $item->variant_id);
                if (! $variant || ! $variant->is_active) {
                    throw ValidationException::withMessages(['quantity' => 'الاختيار المطلوب غير متوفر.']);
                }
                $stock = $variant->stock_quantity;
            }
            if ($quantity > $stock) {
                throw ValidationException::withMessages([
                    'quantity' => 'الكمية المطلوبة من «'.$product->name.'» غير متوفرة في المخزون (المتاح: '.$stock.').',
                ]);
            }
        } else {
            $build = Build::with(['items.product'])->find($item->item_id);
            if (! $build) {
                throw ValidationException::withMessages(['quantity' => 'التجميعة غير متاحة حاليًا.']);
            }
            $this->assertBuildStock($build, $quantity);
        }

        $item->quantity = $quantity;
        $item->save();
        return $item;
    }

    public function removeItem(Cart $cart, int $itemId): void
    {
        $cart->items()->whereKey($itemId)->delete();
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
    }

    public function assertBuildCompatible(Build $build): void
    {
        $build->loadMissing('items.product.attributeValues.attribute');
        $hard = $this->compat->hardIssues($this->compat->evaluateBuild($build));
        if ($hard) {
            throw ValidationException::withMessages([
                'build' => 'تجميعة «'.$build->name.'» بها تعارض: '.implode(' — ', array_column($hard, 'message_ar')),
            ]);
        }
    }

    public function assertBuildStock(Build $build, int $lineQty): void
    {
        $build->loadMissing('items.product');
        if ($build->items->isEmpty()) {
            throw ValidationException::withMessages(['quantity' => 'التجميعة لا تحتوي على قطع.']);
        }
        foreach ($build->items as $item) {
            $product = $item->product;
            $needed = max(1, (int) $item->quantity) * max(1, $lineQty);
            if (! $product) {
                throw ValidationException::withMessages(['quantity' => 'إحدى قطع التجميعة غير متوفرة حاليًا.']);
            }
            if ($product->stock_quantity < $needed) {
                throw ValidationException::withMessages([
                    'quantity' => 'الكمية المطلوبة من «'.$build->name.'» غير متوفرة: قطعة «'.$product->name.'» المتاح منها '.$product->stock_quantity.'.',
                ]);
            }
        }
    }

    /**
     * Cart representation. All prices and totals are recomputed server-side from current data.
     */
    public function resource(?Cart $cart, ?string $governorate = null, ?array $couponContext = null): array
    {
        $empty = [
            'items' => [],
            'count' => 0,
            'subtotal_egp' => '0.00',
            'discount_egp' => '0.00',
            'coupon_code' => null,
            'coupon' => null,
            'coupon_error' => null,
            'shipping_egp' => null,
            'shipping_pending' => false,
            'free_shipping' => false,
            'total_egp' => '0.00',
            'has_price_changes' => false,
            'governorate' => $governorate,
        ];
        if (! $cart) {
            return $empty;
        }

        $cart->load('items');
        $lines = [];
        $subtotalPi = 0;
        $count = 0;
        $hasPriceChanges = false;

        foreach ($cart->items as $item) {
            if ($item->item_type === 'product') {
                $product = Product::with(['brand', 'images', 'variants'])->find($item->item_id);
                $variant = null;
                $available = $product && $product->status === 'published' && $product->is_active;
                if ($available && $item->variant_id) {
                    $variant = $product->variants->firstWhere('id', $item->variant_id);
                    if (! $variant || ! $variant->is_active) {
                        $available = false;
                    }
                }
                $meta = $item->meta ?? [];
                $storedPi = Money::toPiasters($item->unit_price_egp);
                $currentUnitPi = 0;
                if ($available) {
                    $currentUnitPi = Money::toPiasters($product->price_egp);
                    if ($variant) {
                        $currentUnitPi += Money::toPiasters($variant->price_delta_egp);
                    }
                    $currentUnitPi = max(0, $currentUnitPi);
                }
                $stock = $available ? ($variant ? $variant->stock_quantity : $product->stock_quantity) : 0;
                $priceChanged = $available && $currentUnitPi !== $storedPi;
                $lineTotalPi = $available ? $currentUnitPi * $item->quantity : 0;
                if ($available) {
                    $subtotalPi += $lineTotalPi;
                    $count += $item->quantity;
                }
                if ($priceChanged) {
                    $hasPriceChanges = true;
                }
                $imgPath = $product?->mainImagePath() ?? ($meta['image'] ?? null);
                $lines[] = array_merge([
                    'id' => $item->id,
                    'item_type' => 'product',
                    'item_id' => $item->item_id,
                    'variant_id' => $item->variant_id,
                    'variant' => $variant ? ['id' => $variant->id, 'name' => $variant->name] : null,
                    'name' => $product?->name ?? ($meta['name'] ?? 'منتج غير متوفر'),
                    'name_en' => $product?->name_en,
                    'slug' => $product?->slug,
                    'category_id' => $product?->main_category_id,
                    'brand_name' => $product?->brand?->name,
                    'image' => $imgPath,
                    'image_thumb' => app(ImageService::class)->thumbPath($imgPath),
                    'quantity' => $item->quantity,
                    'unit_price_egp' => $available ? Money::fromPiasters($currentUnitPi) : '0.00',
                    'stored_unit_price_egp' => Money::fromPiasters($storedPi),
                    'line_total_egp' => Money::fromPiasters($lineTotalPi),
                    'price_changed' => $priceChanged,
                    'available' => $available,
                    'in_stock' => $available && $stock >= $item->quantity,
                    'stock_quantity' => $stock,
                    'meta' => null,
                    'parts' => [],
                ]);
            } else {
                $build = Build::with(['items.product.images', 'items.product.brand', 'items.product.mainCategory'])->find($item->item_id);
                $available = $build && in_array($build->status, ['published', 'custom'], true);
                $meta = $item->meta ?? [];
                $storedPi = Money::toPiasters($item->unit_price_egp);
                $currentUnitPi = $available ? Money::toPiasters($build->total_egp) : 0;
                $priceChanged = $available && $currentUnitPi !== $storedPi;
                $lineTotalPi = $available ? $currentUnitPi * $item->quantity : 0;

                $stock = 0;
                if ($available) {
                    $stock = PHP_INT_MAX;
                    foreach ($build->items as $bi) {
                        $pStock = $bi->product?->stock_quantity ?? 0;
                        $stock = min($stock, intdiv($pStock, max(1, (int) $bi->quantity)));
                    }
                    if ($build->items->isEmpty()) {
                        $stock = 0;
                    }
                }

                if ($available) {
                    $subtotalPi += $lineTotalPi;
                    $count += $item->quantity;
                }
                if ($priceChanged) {
                    $hasPriceChanges = true;
                }

                $parts = $meta['parts'] ?? ($build ? $this->builds->partsSnapshot($build) : []);
                $imgPath = $build?->image_path ?? ($meta['image'] ?? null);
                $lines[] = array_merge([
                    'id' => $item->id,
                    'item_type' => 'build',
                    'item_id' => $item->item_id,
                    'variant_id' => null,
                    'variant' => null,
                    'name' => $build?->name ?? ($meta['name'] ?? 'تجميعة'),
                    'name_en' => null,
                    'slug' => $build?->slug,
                    'brand_name' => null,
                    'image' => $imgPath,
                    'image_thumb' => app(ImageService::class)->thumbPath($imgPath),
                    'quantity' => $item->quantity,
                    'unit_price_egp' => $available ? Money::fromPiasters($currentUnitPi) : '0.00',
                    'stored_unit_price_egp' => Money::fromPiasters($storedPi),
                    'line_total_egp' => Money::fromPiasters($lineTotalPi),
                    'price_changed' => $priceChanged,
                    'available' => $available,
                    'in_stock' => $available && $stock >= $item->quantity,
                    'stock_quantity' => $available ? $stock : 0,
                    'meta' => ['build_status' => $build?->status],
                    'parts' => $parts,
                ]);
            }
        }

        // Coupon (validated against current cart)
        $discountPi = 0;
        $couponPayload = null;
        $couponError = null;
        $couponCode = $cart->coupon_code ? Coupon::normalizeCode($cart->coupon_code) : null;
        $couponFreeShipping = false;
        if ($couponCode && $count > 0) {
            try {
                $ctx = $couponContext ?? [];
                $result = $this->coupons->validateForCart(
                    $couponCode,
                    $lines,
                    $subtotalPi,
                    $ctx['user_id'] ?? $cart->user_id,
                    $ctx['email'] ?? null,
                    $ctx['phone'] ?? null,
                );
                $discountPi = $result['discount_piasters'];
                $couponFreeShipping = $result['free_shipping'];
                $couponPayload = [
                    'code' => $result['coupon']->code,
                    'type' => $result['coupon']->type,
                    'value' => Money::decimal($result['coupon']->value),
                    'description' => $result['coupon']->description,
                    'discount_egp' => Money::fromPiasters($discountPi),
                    'free_shipping' => $couponFreeShipping,
                ];
            } catch (ValidationException $e) {
                $couponError = $e->errors()['coupon_code'][0] ?? 'كود الخصم لم يعد صالحًا.';
                $cart->coupon_code = null;
                $cart->saveQuietly();
                $couponCode = null;
                $discountPi = 0;
                $couponFreeShipping = false;
            }
        } elseif ($couponCode && $count === 0) {
            $cart->coupon_code = null;
            $cart->saveQuietly();
            $couponCode = null;
        }

        $shippingPi = 0;
        $shippingPending = false;
        $freeShipping = false;
        $shippingStr = null;

        if ($governorate) {
            if ($count > 0) {
                $quote = $this->shipping->quote($governorate, $subtotalPi);
                $shippingPi = Money::toPiasters($quote['cost_egp']);
                $shippingPending = $quote['shipping_pending'];
                $freeShipping = $quote['free_shipping'];
                if ($couponFreeShipping && ! $shippingPending) {
                    $shippingPi = 0;
                    $freeShipping = true;
                }
                $shippingStr = Money::fromPiasters($shippingPi);
            } else {
                $shippingStr = '0.00';
            }
        }

        $totalPi = max(0, $subtotalPi - $discountPi + $shippingPi);

        return [
            'items' => $lines,
            'count' => $count,
            'subtotal_egp' => Money::fromPiasters($subtotalPi),
            'discount_egp' => Money::fromPiasters($discountPi),
            'coupon_code' => $couponCode,
            'coupon' => $couponPayload,
            'coupon_error' => $couponError,
            'shipping_egp' => $shippingStr,
            'shipping_pending' => $shippingPending,
            'free_shipping' => $freeShipping,
            'total_egp' => Money::fromPiasters($totalPi),
            'has_price_changes' => $hasPriceChanges,
            'governorate' => $governorate,
        ];
    }
}
