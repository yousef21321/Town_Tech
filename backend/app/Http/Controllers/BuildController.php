<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Build;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\Setting;
use App\Services\BuildService;
use App\Services\CompatibilityService;
use App\Services\ImageService;
use App\Support\Money;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BuildController extends Controller
{
    public function __construct(
        private BuildService $builds,
        private CompatibilityService $compat,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Build::published()
            ->with(['items.product.images', 'items.product.brand', 'items.product.mainCategory']);

        if ($request->filled('use_case')) {
            $query->where('use_case', $request->input('use_case'));
        }
        if ($request->filled('platform')) {
            $platform = (string) $request->input('platform');
            if (in_array($platform, ['amd','intel'], true)) {
                $query->where('platform', $platform);
            }
        }
        if ($request->filled('min_price')) {
            $query->where('total_egp', '>=', (float) $request->input('min_price'));
        }
        if ($request->filled('max_price')) {
            $query->where('total_egp', '<=', (float) $request->input('max_price'));
        }
        if ($request->filled('q')) {
            $q = \App\Support\Arabic::normalize((string) $request->input('q'));
            if ($q !== '') {
                $query->whereRaw('LOWER(name) LIKE ?', ['%'.$q.'%']);
            }
        }

        $sort = (string) $request->input('sort', 'featured');
        if ($sort === 'price_asc') {
            $query->orderBy('total_egp');
        } elseif ($sort === 'price_desc') {
            $query->orderByDesc('total_egp');
        } else {
            $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('id');
        }

        $perPage = max(1, min(48, (int) $request->input('per_page', 12)));
        $paginator = $query->paginate($perPage)->withQueryString();
        $paginator->through(fn (Build $b) => Presenter::buildCard($b));

        return response()->json($paginator);
    }

    public function show(string $slug): JsonResponse
    {
        $build = Build::published()
            ->where('slug', $slug)
            ->with(['items.product.brand', 'items.product.images', 'items.product.mainCategory', 'items.product.attributeValues.attribute'])
            ->firstOrFail();

        $detail = Presenter::buildDetail($build);
        return response()->json($detail);
    }

    /**
     * Slot configuration for the custom builder (all 11 slots in order).
     */
    public function builderConfig(): JsonResponse
    {
        $slots = [];
        foreach (config('shop.slots', []) as $slot) {
            $slots[] = [
                'key' => $slot['key'],
                'label_ar' => $slot['label_ar'],
                'label_en' => $slot['label_en'],
                'category_slug' => config("shop.slot_categories.{$slot['key']}"),
                'category_id' => $this->builds->categoryIdForSlot($slot['key']),
                'required' => (bool) $slot['required'],
                'qty_editable' => (bool) $slot['qty_editable'],
            ];
        }
        $platforms = [];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('platforms')) {
                $platforms = \App\Models\Platform::active()->orderBy('sort_order')->orderBy('id')->get()
                    ->map(fn ($p) => ['value' => $p->slug, 'label_ar' => $p->name, 'label_en' => $p->name_en ?: $p->name])
                    ->values()->all();
            }
        } catch (\Throwable $e) {
            $platforms = [];
        }
        if (!$platforms) {
            $platforms = [
                ['value' => 'amd', 'label_ar' => 'Ryzen (AMD)', 'label_en' => 'Ryzen (AMD)'],
                ['value' => 'intel', 'label_ar' => 'Intel', 'label_en' => 'Intel'],
            ];
        }

        return response()->json([
            'slots' => $slots,
            'assembly_fee_egp' => Money::decimal(Setting::get('assembly_fee_default', '0')),
            'platforms' => $platforms,
            'use_cases' => [
                ['value' => 'gaming', 'label_ar' => 'ألعاب', 'label_en' => 'Gaming'],
                ['value' => 'office', 'label_ar' => 'مكتبي', 'label_en' => 'Office'],
                ['value' => 'design', 'label_ar' => 'تصميم وجرافيك', 'label_en' => 'Design'],
                ['value' => 'streaming', 'label_ar' => 'بث ومونتاج', 'label_en' => 'Streaming'],
                ['value' => 'other', 'label_ar' => 'استخدام آخر', 'label_en' => 'Other'],
            ],
        ]);
    }

    /**
     * Live server-side preview of the custom builder selection.
     */
    public function preview(Request $request): JsonResponse
    {
        $items = $request->input('items', []);
        if (! is_array($items)) {
            $items = [];
        }
        $platform = $request->input('platform');
        $data = $this->builds->preview($items, is_string($platform) ? $platform : null);

        // Build quote readiness and warnings attached per slot
        return response()->json($data);
    }

    public function recommend(Request $request): JsonResponse
    {
        $data = $request->validate([
            'budget_egp' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'use_case' => ['required', 'in:gaming,office,design,streaming'],
            'platform' => ['nullable', 'in:all,amd,intel'],
            'monitor_tier' => ['nullable', 'in:none,1080p,1440p'],
            'seed' => ['nullable', 'integer', 'min:0'],
        ]);
        $result = $this->builds->recommend(Money::toPiasters($data['budget_egp']), (string) $data['use_case'], (string) ($data['platform'] ?? 'all'), $data['monitor_tier'] ?? 'none', (int) ($data['seed'] ?? 0));
        if (empty($result['preview'])) return response()->json(['possible' => false, 'items' => [], 'gap_egp' => null]);
        $preview = $result['preview'];
        $reasonKeys = ['gpu' => 'balancedGpu', 'cpu' => 'balancedCpu', 'motherboard' => 'balancedPlatform', 'ram' => 'balancedMemory', 'storage' => 'balancedStorage', 'psu' => 'balancedPower', 'case' => 'balancedFit', 'cooler' => 'balancedCooling', 'monitor' => 'balancedMonitor'];
        foreach ($preview['items'] as &$item) $item['reason_key'] = $reasonKeys[$item['slot']] ?? 'balancedPart';
        unset($item);
        return response()->json(['possible' => (bool) $result['possible'], 'gap_egp' => $result['gap_egp'], 'platform' => $result['platform'], 'items' => $preview['items'], 'parts_subtotal_egp' => $preview['parts_subtotal_egp'], 'assembly_fee_egp' => $preview['assembly_fee_egp'], 'total_egp' => $preview['total_egp'], 'individual_total_egp' => $preview['individual_total_egp'], 'saving_egp' => $preview['saving_egp'], 'split_egp' => $result['split_egp'], 'can_add_to_cart' => $preview['can_add_to_cart']]);
    }

    /**
     * Compatible product candidates for a slot's picker drawer.
     */
    public function options(Request $request, string $slot): JsonResponse
    {
        $selection = $request->input('items', []);
        if (! is_array($selection)) {
            $selection = [];
        }
        if ($request->filled('selected')) {
            $decoded = json_decode((string) $request->input('selected'), true);
            if (is_array($decoded)) {
                $selection = $decoded;
            }
        }
        $search = (string) $request->input('q', '');
        $brandId = $request->filled('brand_id') ? (int) $request->input('brand_id') : null;
        $sort = (string) $request->input('sort', 'name');

        $platform = $request->input('platform');
        $results = $this->builds->compatibleCandidates($slot, $selection, $search, $brandId, $sort, $platform ? (string) $platform : null);

        $slotCfg = $this->builds->slotConfig($slot);
        $categoryId = $this->builds->categoryIdForSlot($slot);
        $brands = [];
        if ($categoryId) {
            $brands = Brand::where('is_active', true)
                ->whereIn('id', Product::published()->where('main_category_id', $categoryId)->whereNotNull('brand_id')->select('brand_id'))
                ->orderBy('name')->get()
                ->map(fn ($b) => ['id' => $b->id, 'name' => $b->name, 'slug' => $b->slug])
                ->values()->all();
        }

        return response()->json([
            'slot' => $slot,
            'slot_label_ar' => $slotCfg['label_ar'] ?? $slot,
            'slot_label_en' => $slotCfg['label_en'] ?? $slot,
            'category_id' => $categoryId,
            'brands' => $brands,
            'items' => $results,
            'excluded_out_of_stock_count' => count(array_filter($results, fn ($item) => (int) ($item['stock_quantity'] ?? 0) <= 0)),
            'all_count' => $categoryId && $slotCfg
                ? Product::published()->where('main_category_id', $categoryId)->where('stock_quantity', '>', 0)->count()
                : 0,
        ]);
    }

    /**
     * Create a custom build and add it to cart as one line at the build total.
     */
    public function customCart(Request $request, \App\Services\CartService $carts): JsonResponse
    {
        return $this->handleCustom($request, 'cart', $carts);
    }

    /**
     * Save a custom build request and send a price quote request.
     */
    public function customQuote(Request $request): JsonResponse
    {
        return $this->handleCustom($request, 'quote');
    }

    /**
     * Save a custom build for a logged-in customer (no order yet).
     */
    public function customSave(Request $request): JsonResponse
    {
        return $this->handleCustom($request, 'save');
    }

    private function handleCustom(Request $request, string $action, ?\App\Services\CartService $carts = null): JsonResponse
    {
        $validated = app(\App\Http\Requests\CustomBuildRequest::class)->validated();
        $validated['platform'] = $request->input('platform');

        if ($action === 'save' && ! $request->user()) {
            return response()->json([
                'message' => 'لازم تسجل الدخول الأول عشان تحفظ التجميعة.',
                'code' => 'login_required',
            ], 401);
        }
        if ($action === 'quote' && empty($validated['customer_phone'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'customer_phone' => 'اكتب رقم الموبايل عشان نقدر نبعتلك عرض السعر.',
            ]);
        }

        $validated['action'] = $action;
        $build = $this->builds->createCustomBuild($validated, $request->user()?->id);

        $out = [
            'build_id' => $build->id,
            'status' => $build->status,
            'total_egp' => Money::decimal($build->total_egp),
        ];

        if ($action === 'cart' && $carts) {
            $guestToken = $request->header('X-Guest-Token') ?: $request->input('guest_token');
            $cart = $carts->resolve($request->user(), $guestToken, true);
            if (! $cart) {
                // Guest must have a token; create a fresh cart with no token bound is not meaningful.
                return response()->json(['message' => 'تعذر إنشاء السلة، أعد تحميل الصفحة.'], 422);
            }
            $line = $carts->addCustomBuildToCart($cart, $build);
            $out['cart_item_id'] = $line->id;
            $out['cart'] = $carts->resource($cart);
        }

        return response()->json($out, 201);
    }
}
