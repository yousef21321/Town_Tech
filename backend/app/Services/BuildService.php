<?php

namespace App\Services;

use App\Models\Build;
use App\Models\BuildItem;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Money;
use App\Support\Presenter;
use App\Support\Slug;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuildService
{
    public function __construct(private CompatibilityService $compat) {}

    public function slotConfig(string $slot): ?array
    {
        foreach (config('shop.slots', []) as $s) {
            if ($s['key'] === $slot) {
                return $s;
            }
        }
        return null;
    }

    public function categoryIdForSlot(string $slot): ?int
    {
        $slug = config("shop.slot_categories.$slot");
        if (! $slug) {
            return null;
        }
        return MainCategory::where('slug', $slug)->value('id');
    }

    public function generateSlug(string $name, ?int $ignoreId = null): string
    {
        return Slug::make($name, Build::class, $ignoreId, 'build');
    }

    public function itemPricePiasters(Product $product): int
    {
        return Money::toPiasters($product->build_price_egp ?? $product->price_egp);
    }

    public function setItem(Build $build, string $slot, int $productId, int $quantity = 1): BuildItem
    {
        $slotCfg = $this->slotConfig($slot);
        if (! $slotCfg) {
            throw ValidationException::withMessages(['slot' => 'القطعة المختارة غير معروفة.']);
        }

        $product = Product::with(['mainCategory', 'attributeValues.attribute', 'images', 'brand'])->find($productId);
        if (! $product) {
            throw ValidationException::withMessages(['product_id' => 'القطعة المختارة غير موجودة.']);
        }
        if ($product->status !== 'published' || ! $product->is_active) {
            throw ValidationException::withMessages(['product_id' => 'القطعة «'.$product->name.'» غير متاحة للبيع حاليًا.']);
        }

        $expectedCategory = config("shop.slot_categories.$slot");
        if ($expectedCategory && $product->mainCategory?->slug !== $expectedCategory) {
            throw ValidationException::withMessages(['product_id' => 'القطعة «'.$product->name.'» لا تنتمي إلى قسم '.$slotCfg['label_ar'].'.']);
        }

        $quantity = $slotCfg['qty_editable'] ? max(1, min(99, $quantity)) : 1;
        $price = $this->itemPricePiasters($product);

        $item = BuildItem::updateOrCreate(
            ['build_id' => $build->id, 'slot' => $slot],
            ['product_id' => $product->id, 'quantity' => $quantity, 'unit_price_egp' => Money::fromPiasters($price)]
        );

        $this->recompute($build);

        return $item->load('product');
    }

    public function updateItemQuantity(Build $build, BuildItem $item, int $quantity): BuildItem
    {
        $slotCfg = $this->slotConfig($item->slot);
        if (! $slotCfg || ! $slotCfg['qty_editable']) {
            throw ValidationException::withMessages(['quantity' => 'الكمية قابلة للتعديل للرام والتخزين فقط.']);
        }
        $item->quantity = max(1, min(99, $quantity));
        $item->save();
        $this->recompute($build);
        return $item->load('product');
    }

    public function removeItem(Build $build, BuildItem $item): void
    {
        $item->delete();
        $this->recompute($build);
    }

    /**
     * Recompute and cache the build total from its items using snapshot prices.
     */
    public function recompute(Build $build): array
    {
        $items = $build->items()->get();
        $subtotal = 0;
        $count = 0;
        foreach ($items as $item) {
            $subtotal += Money::toPiasters($item->unit_price_egp) * max(1, (int) $item->quantity);
            $count += max(1, (int) $item->quantity);
        }
        $discount = Money::toPiasters($build->discount_egp);
        $assembly = Money::toPiasters($build->assembly_fee_egp);
        $total = max(0, $subtotal - $discount + $assembly);

        $build->total_egp = Money::fromPiasters($total);
        $build->saveQuietly();

        return [
            'parts_subtotal_egp' => Money::fromPiasters($subtotal),
            'discount_egp' => Money::fromPiasters($discount),
            'assembly_fee_egp' => Money::fromPiasters($assembly),
            'total_egp' => Money::fromPiasters($total),
            'parts_count' => $count,
        ];
    }

    public function missingRequiredSlots(Build $build): array
    {
        $present = $build->items()->pluck('slot')->all();
        $missing = [];
        foreach (config('shop.slots', []) as $slot) {
            if (! empty($slot['required']) && ! in_array($slot['key'], $present, true)) {
                $missing[] = $slot['label_ar'];
            }
        }
        return $missing;
    }

    public function adminDetail(Build $build): array
    {
        $build = $build->fresh(['items.product.brand', 'items.product.images', 'items.product.mainCategory', 'items.product.attributeValues.attribute', 'user', 'convertedOrder']);
        $this->recompute($build);
        $build->load(['items.product.brand', 'items.product.images', 'items.product.mainCategory', 'items.product.attributeValues.attribute', 'user', 'convertedOrder']);

        $items = $build->items->map(fn (BuildItem $item) => Presenter::buildItemLine($item))->values()->all();
        $i = 0;
        $ordered = [];
        foreach (config('shop.slots', []) as $slot) {
            foreach ($items as $line) {
                if ($line['slot'] === $slot['key']) {
                    $ordered[] = $line;
                }
            }
        }
        foreach ($items as $line) {
            if (! collect($ordered)->contains('slot', $line['slot'])) {
                $ordered[] = $line;
            }
        }

        $issues = $this->compat->evaluateBuild($build);
        $missing = $this->missingRequiredSlots($build);
        $card = Presenter::buildCard($build, true);

        return array_merge($card, [
            'items' => $ordered,
            'summary' => $this->recompute($build),
            'issues' => $issues,
            'hard_issues' => $this->compat->hardIssues($issues),
            'missing_required_slots' => $missing,
            'can_publish' => count($missing) === 0 && ! $this->compat->hasHardConflicts($issues),
        ]);
    }

    public function publish(Build $build): Build
    {
        $build->load(['items.product.attributeValues.attribute']);
        $missing = $this->missingRequiredSlots($build);
        if ($missing) {
            throw ValidationException::withMessages([
                'build' => 'لنشر التجميعة لازم تختار: '.implode('، ', $missing),
            ]);
        }
        $issues = $this->compat->evaluateBuild($build);
        $hard = $this->compat->hardIssues($issues);
        if ($hard) {
            throw ValidationException::withMessages([
                'build' => 'لا يمكن نشر التجميعة: '.implode(' — ', array_column($hard, 'message_ar')),
            ]);
        }
        if (! $build->slug) {
            $build->slug = $this->generateSlug($build->name, $build->id);
        }
        $build->status = 'published';
        $build->save();
        $this->recompute($build);
        return $build->fresh();
    }

    public function duplicate(Build $build): Build
    {
        return DB::transaction(function () use ($build) {
            $source = $build->load('items');
            $copy = $source->replicate();
            $copy->name = $source->name.' - نسخة';
            $copy->slug = $this->generateSlug($copy->name);
            $copy->status = 'draft';
            $copy->is_featured = false;
            $copy->user_id = null;
            $copy->customer_name = null;
            $copy->customer_phone = null;
            $copy->notes = null;
            $copy->quote_requested = false;
            $copy->request_status = null;
            $copy->converted_order_id = null;
            $copy->save();

            foreach ($source->items as $item) {
                BuildItem::create([
                    'build_id' => $copy->id,
                    'product_id' => $item->product_id,
                    'slot' => $item->slot,
                    'quantity' => $item->quantity,
                    'unit_price_egp' => $item->unit_price_egp,
                ]);
            }
            $this->recompute($copy);
            return $copy->fresh(['items']);
        });
    }

    /**
     * Validate and normalize a slot selection from request input:
     * ['cpu' => 12, 'ram' => ['product_id' => 15, 'quantity' => 2]]
     *
     * @return array<string, array{product: Product, quantity: int}>
     */
    public function resolveSelection(array $selection, bool $publishedOnly = true): array
    {
        $ids = [];
        $quantities = [];
        foreach ($selection as $slot => $value) {
            $slotCfg = $this->slotConfig($slot);
            if (! $slotCfg) {
                continue;
            }
            if (is_array($value)) {
                $id = (int) ($value['product_id'] ?? $value['id'] ?? 0);
                $qty = $slotCfg['qty_editable'] ? (int) ($value['quantity'] ?? 1) : 1;
            } else {
                $id = (int) $value;
                $qty = 1;
            }
            if ($id > 0) {
                $ids[$slot] = $id;
                $quantities[$slot] = max(1, min(99, $qty));
            }
        }

        if (! $ids) {
            return [];
        }

        $products = Product::with(['brand', 'mainCategory', 'images', 'attributeValues.attribute'])
            ->whereIn('id', array_values($ids))
            ->get()
            ->keyBy('id');

        $out = [];
        foreach ($ids as $slot => $id) {
            $product = $products[$id] ?? null;
            if (! $product) {
                throw ValidationException::withMessages(['items' => 'إحدى القطع المختارة غير موجودة.']);
            }
            if ($publishedOnly && ($product->status !== 'published' || ! $product->is_active)) {
                throw ValidationException::withMessages(['items' => 'القطعة «'.$product->name.'» غير متاحة حاليًا.']);
            }
            $expected = config("shop.slot_categories.$slot");
            if ($publishedOnly && $expected && $product->mainCategory?->slug !== $expected) {
                throw ValidationException::withMessages(['items' => 'القطعة «'.$product->name.'» لا تناسب خانة '.$this->slotConfig($slot)['label_ar'].'.']);
            }
            $out[$slot] = ['product' => $product, 'quantity' => $quantities[$slot]];
        }
        return $out;
    }

    /**
     * Live preview for the custom builder. Totals are always computed on the server.
     */
    public function preview(array $selection): array
    {
        $resolved = $this->resolveSelection($selection, true);
        return $this->computePreview($resolved);
    }

    public function computePreview(array $resolved): array
    {
        $items = [];
        $subtotal = 0;
        $individual = 0;
        $count = 0;
        $stockProblem = null;

        foreach (config('shop.slots', []) as $slotCfg) {
            $slot = $slotCfg['key'];
            if (! isset($resolved[$slot])) {
                continue;
            }
            $product = $resolved[$slot]['product'];
            $qty = $resolved[$slot]['quantity'];
            $unit = $this->itemPricePiasters($product);
            $ind = Money::toPiasters($product->price_egp);
            $line = $unit * $qty;
            $subtotal += $line;
            $individual += $ind * $qty;
            $count += $qty;
            if ($product->stock_quantity < $qty) {
                $stockProblem = $stockProblem ?? 'الكمية المطلوبة من «'.$product->name.'» غير متوفرة (المتاح: '.$product->stock_quantity.').';
            }
            $items[] = [
                'slot' => $slot,
                'slot_label_ar' => $slotCfg['label_ar'],
                'slot_label_en' => $slotCfg['label_en'],
                'quantity_editable' => (bool) $slotCfg['qty_editable'],
                'product_id' => $product->id,
                'name' => $product->name,
                'name_en' => $product->name_en,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'brand' => $product->brand ? ['id' => $product->brand->id, 'name' => $product->brand->name] : null,
                'image' => $product->mainImagePath(),
                'image_thumb' => app(ImageService::class)->thumbPath($product->mainImagePath()),
                'quantity' => $qty,
                'price_egp' => Money::decimal($product->price_egp),
                'build_price_egp' => Money::decimal($unit ?: 0),
                'unit_price_egp' => Money::fromPiasters($unit),
                'line_total_egp' => Money::fromPiasters($line),
                'stock_quantity' => $product->stock_quantity,
                'in_stock' => $product->stock_quantity >= $qty,
            ];
        }

        $assembly = Money::toPiasters(Setting::get('assembly_fee_default', '0'));
        $total = max(0, $subtotal + $assembly);
        $saving = max(0, $individual - $subtotal);
        $issues = $this->compat->evaluateProducts($resolved);
        $missing = [];
        foreach (config('shop.slots', []) as $slotCfg) {
            if (! empty($slotCfg['required']) && ! isset($resolved[$slotCfg['key']])) {
                $missing[] = $slotCfg['label_ar'];
            }
        }
        $hard = $this->compat->hardIssues($issues);

        return [
            'items' => $items,
            'count' => $count,
            'parts_subtotal_egp' => Money::fromPiasters($subtotal),
            'assembly_fee_egp' => Money::fromPiasters($assembly),
            'discount_egp' => '0.00',
            'total_egp' => Money::fromPiasters($total),
            'individual_total_egp' => Money::fromPiasters($individual),
            'saving_egp' => Money::fromPiasters($saving),
            'issues' => $issues,
            'hard_issues' => $hard,
            'soft_issues' => $this->compat->softIssues($issues),
            'missing_required_slots' => $missing,
            'can_add_to_cart' => count($items) > 0 && count($hard) === 0 && $stockProblem === null,
            'stock_problem' => $stockProblem,
        ];
    }

    /**
     * Create a custom build (status = custom) from a selection, with snapshot prices.
     *
     * @param array $data items, customer_name, customer_phone, notes, action
     */
    public function createCustomBuild(array $data, ?int $userId = null): Build
    {
        $selection = $data['items'] ?? [];
        $resolved = $this->resolveSelection($selection, true);
        if (count($resolved) === 0) {
            throw ValidationException::withMessages(['items' => 'اختار قطعة واحدة على الأقل قبل المتابعة.']);
        }

        $preview = $this->computePreview($resolved);
        if (count($preview['hard_issues']) > 0) {
            $messages = array_column($preview['hard_issues'], 'message_ar');
            throw ValidationException::withMessages(['items' => implode(' — ', $messages)]);
        }
        if ($preview['stock_problem']) {
            throw ValidationException::withMessages(['items' => $preview['stock_problem']]);
        }

        $action = $data['action'] ?? 'save';

        return DB::transaction(function () use ($resolved, $preview, $data, $userId, $action) {
            $build = Build::create([
                'name' => 'تجميعة مخصصة',
                'slug' => null,
                'description' => null,
                'use_case' => 'other',
                'status' => 'custom',
                'assembly_fee_egp' => $preview['assembly_fee_egp'],
                'discount_egp' => '0.00',
                'total_egp' => $preview['total_egp'],
                'is_featured' => false,
                'user_id' => $userId,
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'notes' => $data['notes'] ?? null,
                'quote_requested' => $action === 'quote',
                'request_status' => $action === 'quote' ? 'new' : null,
            ]);
            $build->name = 'تجميعة مخصصة #'.$build->id;
            $build->save();

            foreach (config('shop.slots', []) as $slotCfg) {
                $slot = $slotCfg['key'];
                if (! isset($resolved[$slot])) {
                    continue;
                }
                $product = $resolved[$slot]['product'];
                BuildItem::create([
                    'build_id' => $build->id,
                    'product_id' => $product->id,
                    'slot' => $slot,
                    'quantity' => $resolved[$slot]['quantity'],
                    'unit_price_egp' => Money::fromPiasters($this->itemPricePiasters($product)),
                ]);
            }
            $this->recompute($build);
            return $build->fresh(['items.product']);
        });
    }

    public function partsSnapshot(Build $build): array
    {
        $build->loadMissing('items.product');
        $parts = [];
        foreach ($build->items as $item) {
            $lineTotal = Money::toPiasters($item->unit_price_egp) * max(1, (int) $item->quantity);
            $parts[] = [
                'slot' => $item->slot,
                'slot_label_ar' => Presenter::slotLabel($item->slot),
                'slot_label_en' => Presenter::slotLabel($item->slot, true),
                'product_id' => $item->product_id,
                'name' => $item->product?->name ?? 'قطعة محذوفة',
                'name_en' => $item->product?->name_en,
                'image' => $item->product?->mainImagePath(),
                'quantity' => (int) $item->quantity,
                'unit_price_egp' => Money::decimal($item->unit_price_egp),
                'line_total_egp' => Money::fromPiasters($lineTotal),
            ];
        }
        return $parts;
    }

    /**
     * Product ids in a slot category that fit with the already selected parts.
     */
    public function compatibleCandidates(string $slot, array $selection, string $search = '', ?int $brandId = null, string $sort = 'name'): array
    {
        $slotCfg = $this->slotConfig($slot);
        if (! $slotCfg) {
            return [];
        }
        $categoryId = $this->categoryIdForSlot($slot);
        if (! $categoryId) {
            return [];
        }

        // Selected parts (excluding this slot), used as compatibility context.
        $contextSelection = $selection;
        unset($contextSelection[$slot]);
        $selectedProducts = collect();
        $ids = [];
        foreach ($contextSelection as $s => $value) {
            $id = is_array($value) ? (int) ($value['product_id'] ?? $value['id'] ?? 0) : (int) $value;
            if ($id > 0) {
                $ids[$s] = $id;
            }
        }
        if ($ids) {
            $products = Product::with(['attributeValues.attribute'])->whereIn('id', array_values($ids))->get()->keyBy('id');
            foreach ($ids as $s => $id) {
                if (isset($products[$id])) {
                    $selectedProducts[$s] = $products[$id];
                }
            }
        }

        $query = Product::published()
            ->where('main_category_id', $categoryId)
            ->where('stock_quantity', '>', 0)
            ->with(['brand', 'mainCategory', 'images', 'attributeValues.attribute']);

        if ($brandId) {
            $query->where('brand_id', $brandId);
        }
        if (trim($search) !== '') {
            $q = \App\Support\Arabic::normalize($search);
            $query->where('search_normalized', 'like', '%'.$q.'%');
        }

        $sort === 'price_asc' ? $query->orderBy('build_price_egp')->orderBy('price_egp') : null;
        $sort === 'price_desc' ? $query->orderByDesc('build_price_egp')->orderByDesc('price_egp') : null;
        if (! in_array($sort, ['price_asc', 'price_desc'], true)) {
            $query->orderBy('sort_order')->orderBy('id');
        }

        $candidates = $query->get();
        $out = [];
        foreach ($candidates as $candidate) {
            if (! $this->compat->candidateFitsSlot($candidate, $slot, $selectedProducts)) {
                continue;
            }
            $out[] = array_merge(Presenter::productCard($candidate), [
                'build_price_egp' => Money::decimal($this->itemPricePiasters($candidate)),
                'attributes_summary' => collect($candidate->attributeMap())->take(4)->map(fn ($v, $k) => $k.': '.$v)->values()->all(),
            ]);
        }

        if (in_array($sort, ['price_asc', 'price_desc'], true)) {
            usort($out, fn ($a, $b) => $sort === 'price_asc'
                ? Money::toPiasters($a['build_price_egp']) <=> Money::toPiasters($b['build_price_egp'])
                : Money::toPiasters($b['build_price_egp']) <=> Money::toPiasters($a['build_price_egp']));
        }

        return $out;
    }
}
