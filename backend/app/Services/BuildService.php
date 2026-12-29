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

    public function assertPlatformAllowed(Build $build, string $slot, Product $product): void
    {
        if (! in_array($slot, ['cpu', 'motherboard'], true)) {
            return;
        }
        $buildPlatform = (string) ($build->platform ?? '');
        $allowedPlatforms = $this->allowedBuildPlatformSlugs();
        if ($buildPlatform === '' || !in_array($buildPlatform, $allowedPlatforms, true)) {
            $names = $this->platformNamesList();
            throw ValidationException::withMessages([
                'platform' => $names ? ('اختار منصة التجميعة الأول: '.$names.'.') : 'اختار منصة التجميعة الأول.',
            ]);
        }
        $productPlatform = $product->platform ?: 'shared';
        if ($productPlatform === 'shared') {
            // Legacy/unset: derive from socket when possible.
            $socket = (string) ($product->attributeMap()['socket'] ?? '');
            $derived = Product::platformForSocket($socket);
            if ($derived) $productPlatform = $derived;
        }
        if ($productPlatform !== $buildPlatform) {
            $buildName = $this->platformDisplayName($buildPlatform);
            $partName = $productPlatform === 'shared' ? 'منصة مختلفة' : $this->platformDisplayName($productPlatform);
            $slotName = $slot === 'cpu' ? 'معالج' : 'مذربورد';
            throw ValidationException::withMessages([
                'product_id' => "التجميعة دي {$buildName}، مينفعش تحط عليها {$slotName} {$partName}. غيّر القطعة أو ابدأ تجميعة {$partName}.",
            ]);
        }
        // Also validate socket belongs to platform mapping (defensive).
        $socket = (string) ($product->attributeMap()['socket'] ?? '');
        $socketPlatform = Product::platformForSocket($socket);
        if ($socket !== '' && $socketPlatform && $socketPlatform !== $buildPlatform) {
            $buildName = $this->platformDisplayName($buildPlatform);
            throw ValidationException::withMessages([
                'product_id' => "السوكت {$socket} مش تابع لمنصة {$buildName}.",
            ]);
        }
    }

    private function allowedBuildPlatformSlugs(): array
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('platforms')) {
                $slugs = \App\Models\Platform::activeSlugs();
                if ($slugs) return $slugs;
            }
        } catch (\Throwable $e) {
            // fallback below
        }
        return array_keys((array) config('platforms', []));
    }

    private function platformSockets(string $platform): array
    {
        $platform = strtolower(trim($platform));
        if ($platform === '') return [];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('platforms')) {
                $row = \App\Models\Platform::where('slug', $platform)->active()->first();
                if ($row) return $row->socketsList();
            }
        } catch (\Throwable $e) {
            // fallback below
        }
        return array_map('strtoupper', (array) config('platforms.'.$platform, []));
    }

    private function platformDisplayName(string $slug): string
    {
        $slug = strtolower(trim($slug));
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('platforms')) {
                $name = \App\Models\Platform::where('slug', $slug)->value('name');
                if ($name) return (string) $name;
            }
        } catch (\Throwable $e) {
            // fallback
        }
        return strtoupper($slug);
    }

    private function platformNamesList(): string
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('platforms')) {
                $names = \App\Models\Platform::active()->orderBy('sort_order')->orderBy('id')->pluck('name')->all();
                if ($names) return implode(' أو ', $names);
            }
        } catch (\Throwable $e) {
            // fallback
        }
        $names = array_keys((array) config('platforms', []));
        return $names ? implode(' / ', array_map('strtoupper', $names)) : '';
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

        $this->assertPlatformAllowed($build, $slot, $product);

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
        $allowed = $this->allowedBuildPlatformSlugs();
        if (! in_array((string) $build->platform, $allowed, true)) {
            $names = $this->platformNamesList();
            throw ValidationException::withMessages([
                'platform' => $names ? ('اختار منصة التجميعة ('.$names.') قبل النشر.') : 'اختار منصة التجميعة قبل النشر.',
            ]);
        }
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
    public function preview(array $selection, ?string $platform = null): array
    {
        $resolved = $this->resolveSelection($selection, true);
        $this->assertSelectionPlatform($resolved, $platform);
        return $this->computePreview($resolved, $platform);
    }

    /** Pick a complete in-stock build from the live catalogue, using the normal compatibility rules. */
    public function recommend(int $budgetPiasters, string $useCase, string $platformFilter, ?string $monitorTier, int $seed = 0): array
    {
        $platforms = $platformFilter === 'all' ? $this->allowedBuildPlatformSlugs() : [$platformFilter];
        $weights = match ($useCase) {
            'office' => ['cpu' => .25, 'motherboard' => .16, 'ram' => .14, 'storage' => .12, 'psu' => .09, 'case' => .08, 'cooler' => .08, 'gpu' => 0, 'monitor' => .08],
            'design' => ['cpu' => .23, 'motherboard' => .11, 'ram' => .12, 'storage' => .10, 'psu' => .08, 'case' => .06, 'cooler' => .05, 'gpu' => .25, 'monitor' => 0],
            default => ['cpu' => .20, 'motherboard' => .11, 'ram' => .09, 'storage' => .07, 'psu' => .09, 'case' => .07, 'cooler' => .06, 'gpu' => .31, 'monitor' => 0],
        };
        $slots = ['cpu', 'motherboard', 'ram'];
        if (in_array($useCase, ['gaming', 'design', 'streaming'], true)) $slots[] = 'gpu';
        $slots = array_merge($slots, ['storage', 'psu', 'case', 'cooler']);
        if ($monitorTier && $monitorTier !== 'none') $slots[] = 'monitor';

        $pool = [];
        foreach ($slots as $slot) {
            $categoryId = $this->categoryIdForSlot($slot);
            $query = Product::published()->where('stock_quantity', '>', 0)->with(['brand', 'mainCategory', 'images', 'attributeValues.attribute']);
            if ($categoryId) $query->where('main_category_id', $categoryId);
            if (in_array($slot, ['cpu', 'motherboard'], true)) {
                $query->where(function ($q) use ($platforms) { $q->whereIn('platform', $platforms)->orWhere('platform', 'shared'); });
            }
            $products = $query->orderBy('build_price_egp')->orderBy('price_egp')->get()->values();
            if ($slot === 'monitor' && $monitorTier && $monitorTier !== 'none') {
                $products = $products->filter(function (Product $product) use ($monitorTier) {
                    $values = array_values($product->attributeMap());
                    return collect($values)->contains(fn ($value) => str_contains(strtolower((string) $value), str_replace('p', '', $monitorTier)));
                })->values();
            }
            if ($products->isEmpty()) return ['possible' => false, 'cheapest' => null, 'gap_egp' => null];
            if ($products->count() > 1) {
                $offset = abs($seed) % $products->count();
                $products = $products->slice($offset)->concat($products->take($offset))->values();
            }
            $pool[$slot] = $products;
        }

        $assemblyPi = Money::toPiasters(Setting::get('assembly_fee_default', '0'));
        $partsBudget = max(0, $budgetPiasters - $assemblyPi);
        $underCandidates = [];
        $completeCandidates = [];

        foreach ($platforms as $platform) {
            $beam = [['selected' => [], 'total' => 0, 'quality' => 0.0]];
            foreach ($slots as $slot) {
                $next = [];
                foreach ($beam as $state) {
                    $selectedProducts = collect($state['selected'])->map(fn ($row) => $row['product']);
                    foreach ($pool[$slot] as $product) {
                        if (!$this->compat->candidateFitsSlot($product, $slot, $selectedProducts)) continue;
                        if (in_array($slot, ['cpu', 'motherboard'], true)) {
                            $partPlatform = $product->platform ?: 'shared';
                            $socketPlatform = Product::platformForSocket((string) ($product->attributeMap()['socket'] ?? ''));
                            if ($partPlatform === 'shared' && $socketPlatform) $partPlatform = $socketPlatform;
                            if ($partPlatform !== 'shared' && $partPlatform !== $platform) continue;
                        }
                        $price = $this->itemPricePiasters($product);
                        $selected = $state['selected'];
                        $selected[$slot] = ['product' => $product, 'quantity' => 1];
                        $target = max(1, (int) ($partsBudget * ($weights[$slot] ?? .05)));
                        $quality = $state['quality'] + min(1, $price / $target) * 100 * ($weights[$slot] ?? .05);
                        $next[] = ['selected' => $selected, 'total' => $state['total'] + $price, 'quality' => $quality];
                    }
                }
                $cheapestNext = $next;
                usort($cheapestNext, fn ($a, $b) => $a['total'] <=> $b['total'] ?: $b['quality'] <=> $a['quality']);
                $budgetNext = $next;
                usort($budgetNext, function ($a, $b) use ($partsBudget) {
                    $aUnder = $a['total'] <= $partsBudget;
                    $bUnder = $b['total'] <= $partsBudget;
                    if ($aUnder !== $bUnder) return $aUnder ? -1 : 1;
                    if ($aUnder && $a['total'] !== $b['total']) return $b['total'] <=> $a['total'];
                    if (!$aUnder && $a['total'] !== $b['total']) return $a['total'] <=> $b['total'];
                    return $b['quality'] <=> $a['quality'];
                });
                // Keep low-cost paths as well as budget-filling paths so a cheap
                // partial combination is not pruned before later slots are added.
                $beam = [];
                $seen = [];
                foreach (array_merge(array_slice($budgetNext, 0, 80), array_slice($cheapestNext, 0, 80)) as $state) {
                    $key = implode(',', array_map(fn ($row) => $row['product']->id, $state['selected']));
                    if (isset($seen[$key])) continue;
                    $seen[$key] = true;
                    $beam[] = $state;
                }
                if (!$beam) break;
            }

            foreach ($beam as $state) {
                if (count($state['selected']) !== count($slots)) continue;
                $issues = $this->compat->evaluateProducts($state['selected'], $platform);
                if ($this->compat->hasHardConflicts($issues)) continue;
                $preview = $this->computePreview($state['selected'], $platform);
                $candidate = ['preview' => $preview, 'platform' => $platform, 'parts_piasters' => $state['total'], 'slots' => $state['selected']];
                $completeCandidates[] = $candidate;
                if ($state['total'] <= $partsBudget) $underCandidates[] = $candidate;
            }
        }

        usort($underCandidates, fn ($a, $b) => $b['parts_piasters'] <=> $a['parts_piasters'] ?: $b['preview']['saving_egp'] <=> $a['preview']['saving_egp']);
        usort($completeCandidates, fn ($a, $b) => $a['parts_piasters'] <=> $b['parts_piasters']);
        $possible = count($underCandidates) > 0;
        if ($possible) {
            $chosen = $underCandidates[$seed % count($underCandidates)];
        } elseif ($completeCandidates) {
            $minimum = $completeCandidates[0]['parts_piasters'];
            $cheapestOptions = array_values(array_filter($completeCandidates, fn ($candidate) => $candidate['parts_piasters'] === $minimum));
            $chosen = $cheapestOptions[$seed % count($cheapestOptions)];
        } else {
            $chosen = null;
        }
        if (!$chosen) return ['possible' => false, 'cheapest' => null, 'gap_egp' => null];
        $chosen['possible'] = $possible;
        $chosen['gap_egp'] = $possible ? '0.00' : Money::fromPiasters(max(0, $chosen['parts_piasters'] + $assemblyPi - $budgetPiasters));
        $chosen['split_egp'] = [
            'gpu' => Money::fromPiasters((int) ($chosen['preview']['items'] ? collect($chosen['preview']['items'])->where('slot', 'gpu')->sum(fn ($i) => Money::toPiasters($i['line_total_egp'])) : 0)),
            'cpu' => Money::fromPiasters((int) collect($chosen['preview']['items'])->where('slot', 'cpu')->sum(fn ($i) => Money::toPiasters($i['line_total_egp']))),
            'board_ram' => Money::fromPiasters((int) collect($chosen['preview']['items'])->whereIn('slot', ['motherboard', 'ram'])->sum(fn ($i) => Money::toPiasters($i['line_total_egp']))),
            'rest' => Money::fromPiasters(max(0, $chosen['parts_piasters'] - Money::toPiasters($chosen['split_egp']['gpu'] ?? 0) - Money::toPiasters($chosen['split_egp']['cpu'] ?? 0) - Money::toPiasters($chosen['split_egp']['board_ram'] ?? 0))),
        ];
        $chosen['reasons'] = array_fill_keys($slots, 'balanced');
        return $chosen;
    }

    public function assertSelectionPlatform(array $resolved, ?string $platform): void
    {
        $platform = is_string($platform) ? strtolower(trim($platform)) : null;
        $allowed = $this->allowedBuildPlatformSlugs();
        if (! $platform || ! in_array($platform, $allowed, true)) {
            // if selection includes cpu/mb, require platform
            if (isset($resolved['cpu']) || isset($resolved['motherboard'])) {
                $names = $this->platformNamesList();
                throw ValidationException::withMessages(['platform' => $names ? ('اختار منصة التجميعة ('.$names.') الأول.') : 'اختار منصة التجميعة الأول.']);
            }
            return;
        }
        foreach (['cpu','motherboard'] as $slot) {
            if (! isset($resolved[$slot])) continue;
            $tmp = new \App\Models\Build(['platform' => $platform]);
            $this->assertPlatformAllowed($tmp, $slot, $resolved[$slot]['product']);
        }
    }

    public function computePreview(array $resolved, ?string $platform = null): array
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
        $issues = $this->compat->evaluateProducts($resolved, $platform);
        $missing = [];
        foreach (config('shop.slots', []) as $slotCfg) {
            if (! empty($slotCfg['required']) && ! isset($resolved[$slotCfg['key']])) {
                $missing[] = $slotCfg['label_ar'];
            }
        }
        $hard = $this->compat->hardIssues($issues);

        $allowedPlatforms = $this->allowedBuildPlatformSlugs();
        $platformOk = $platform && in_array($platform, $allowedPlatforms, true);

        return [
            'items' => $items,
            'count' => $count,
            'platform' => $platform,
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
            'can_add_to_cart' => count($items) > 0 && count($hard) === 0 && $stockProblem === null && $platformOk,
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
        $platform = isset($data['platform']) && is_string($data['platform']) ? strtolower(trim($data['platform'])) : null;
        $allowed = $this->allowedBuildPlatformSlugs();
        if (! $platform || ! in_array($platform, $allowed, true)) {
            $platform = null;
        }
        $resolved = $this->resolveSelection($selection, true);
        if (count($resolved) === 0) {
            throw ValidationException::withMessages(['items' => 'اختار قطعة واحدة على الأقل قبل المتابعة.']);
        }
        if (! $platform) {
            $names = $this->platformNamesList();
            throw ValidationException::withMessages(['platform' => $names ? ('اختار منصة التجميعة ('.$names.') الأول.') : 'اختار منصة التجميعة الأول.']);
        }
        $this->assertSelectionPlatform($resolved, $platform);

        $preview = $this->computePreview($resolved, $platform);
        if (count($preview['hard_issues']) > 0) {
            $messages = array_column($preview['hard_issues'], 'message_ar');
            throw ValidationException::withMessages(['items' => implode(' — ', $messages)]);
        }
        if ($preview['stock_problem']) {
            throw ValidationException::withMessages(['items' => $preview['stock_problem']]);
        }

        $action = $data['action'] ?? 'save';

        return DB::transaction(function () use ($resolved, $preview, $data, $userId, $action, $platform) {
            $build = Build::create([
                'name' => trim((string) ($data['build_name'] ?? '')) ?: 'تجميعة مخصصة',
                'slug' => null,
                'description' => null,
                'platform' => $platform,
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
            $build->name = (trim((string) ($data['build_name'] ?? '')) ?: 'تجميعة مخصصة').' #'.$build->id;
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
        $build->loadMissing('items.product.mainCategory', 'items.product.images');
        $parts = [];
        foreach ($build->items as $item) {
            $lineTotal = Money::toPiasters($item->unit_price_egp) * max(1, (int) $item->quantity);
            $parts[] = [
                'slot' => $item->slot,
                'slot_label_ar' => Presenter::slotLabel($item->slot),
                'slot_label_en' => Presenter::slotLabel($item->slot, true),
                'product_id' => $item->product_id,
                'category_id' => $item->product?->main_category_id,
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
    public function compatibleCandidates(string $slot, array $selection, string $search = '', ?int $brandId = null, string $sort = 'name', ?string $platform = null): array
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
            ->with(['brand', 'mainCategory', 'images', 'attributeValues.attribute']);

        $platform = is_string($platform) ? strtolower(trim($platform)) : null;
        $allowedPlatforms = $this->allowedBuildPlatformSlugs();
        if (in_array($slot, ['cpu', 'motherboard'], true) && $platform && in_array($platform, $allowedPlatforms, true)) {
            $query->where(function ($q) use ($platform) {
                $q->where('platform', $platform)->orWhere('platform', 'shared');
            });
            $allowedSockets = $this->platformSockets($platform);
            if ($allowedSockets) {
                $query->whereHas('attributeValues', function ($q) use ($allowedSockets) {
                    $q->whereHas('attribute', fn ($a) => $a->where('key', 'socket'))
                      ->whereIn(\Illuminate\Support\Facades\DB::raw('UPPER(value_text)'), $allowedSockets);
                });
            }
        }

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
                'build_price_egp' => Money::fromPiasters($this->itemPricePiasters($candidate)),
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
