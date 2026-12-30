<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BuildItemRequest;
use App\Http\Requests\Admin\BuildRequest;
use App\Http\Requests\Admin\BuildRequestStatusRequest;
use App\Http\Requests\Admin\ConvertBuildOrderRequest;
use App\Http\Requests\Admin\UpdateBuildItemRequest;
use App\Http\Requests\ImageUploadRequest;
use App\Models\Build;
use App\Models\BuildItem;
use App\Models\Setting;
use App\Services\BuildService;
use App\Services\ImageService;
use App\Services\OrderService;
use App\Support\Money;
use App\Support\Presenter;
use App\Support\Slug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuildController extends Controller
{
    public function __construct(
        private BuildService $builds,
        private ImageService $images,
        private OrderService $orders,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Build::with(['items.product.images', 'items.product.brand', 'items.product.mainCategory']);

        $tab = (string) $request->input('tab', 'all');
        if ($tab === 'requests') {
            $query->where('status', 'custom');
        } elseif ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        } else {
            $query->whereIn('status', ['draft', 'published']);
        }

        if ($request->filled('use_case')) {
            $query->where('use_case', $request->input('use_case'));
        }
        if ($request->filled('platform')) {
            $platform = strtolower(trim((string) $request->input('platform')));
            if ($platform !== '') {
                $query->where('platform', $platform);
            }
        }
        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', '%'.$q.'%')
                    ->orWhere('customer_phone', 'like', '%'.$q.'%')
                    ->orWhere('customer_name', 'like', '%'.$q.'%');
            });
        }
        if ($tab === 'requests' && $request->filled('request_status')) {
            $requestedStatus = (string) $request->input('request_status');
            if ($requestedStatus === 'new') {
                $query->where(function ($w) {
                    $w->where('request_status', 'new')->orWhereNull('request_status');
                });
            } else {
                $query->where('request_status', $requestedStatus);
            }
        }

        $query->orderByDesc('id');
        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $paginator = $query->paginate($perPage)->withQueryString();

        $counts = [
            'all' => Build::whereIn('status', ['draft', 'published'])->count(),
            'published' => Build::where('status', 'published')->count(),
            'draft' => Build::where('status', 'draft')->count(),
            'requests' => Build::where('status', 'custom')->count(),
            'new_requests' => Build::newRequests()->count(),
        ];

        $paginator->through(fn (Build $b) => Presenter::buildCard($b, true));

        return response()->json(array_merge($paginator->toArray(), ['counts' => $counts]));
    }

    public function store(BuildRequest $request): JsonResponse
    {
        $data = $request->validated();
        $build = Build::create([
            'name' => trim($data['name']),
            'name_en' => $data['name_en'] ?? null,
            'slug' => ! empty($data['slug']) ? $data['slug'] : null,
            'description' => $data['description'] ?? null,
            'description_en' => $data['description_en'] ?? null,
            'platform' => $data['platform'],
            'use_case' => $data['use_case'],
            'status' => $data['status'] ?? 'draft',
            'assembly_fee_egp' => Money::decimal($data['assembly_fee_egp'] ?? Setting::get('assembly_fee_default', '0')),
            'discount_egp' => Money::decimal($data['discount_egp'] ?? 0),
            'total_egp' => '0.00',
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        $this->builds->recompute($build);

        return response()->json($this->builds->adminDetail($build), 201);
    }

    public function show(Build $build): JsonResponse
    {
        return response()->json($this->builds->adminDetail($build));
    }

    public function update(BuildRequest $request, Build $build): JsonResponse
    {
        $data = $request->validated();
        return DB::transaction(function () use ($request, $build, $data): JsonResponse {
        $newPlatform = $data['platform'];
        $status = $data['status'] ?? $build->status;
        $removedLockedParts = false;
        if ($build->platform && $build->platform !== $newPlatform) {
            $locked = $build->items()->whereIn('slot', ['cpu', 'motherboard'])->exists();
            if ($locked && ! $request->boolean('confirm_platform_change')) {
                throw ValidationException::withMessages([
                    'platform' => 'لو غيّرت المنصة، المعالج والمذربورد هيتشالوا. أكّد التغيير عشان نكمّل.',
                ]);
            }
            if ($locked) {
                $build->items()->whereIn('slot', ['cpu', 'motherboard'])->delete();
                $removedLockedParts = true;
            }
        }
        if ($removedLockedParts && $status === 'published') {
            // The build is no longer publishable without a CPU/motherboard;
            // keep the platform change and return it to draft instead of
            // rolling the whole save back silently.
            $status = 'draft';
        }
        $payload = [
            'name' => trim($data['name']),
            'name_en' => $data['name_en'] ?? null,
            'description' => $data['description'] ?? null,
            'description_en' => $data['description_en'] ?? null,
            'platform' => $newPlatform,
            'status' => $status,
            'use_case' => $data['use_case'],
            'assembly_fee_egp' => Money::decimal($data['assembly_fee_egp'] ?? 0),
            'discount_egp' => Money::decimal($data['discount_egp'] ?? 0),
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
        if (! empty($data['slug']) && $data['slug'] !== $build->slug) {
            $payload['slug'] = $data['slug'];
        }
        $build->update($payload);
        $build->refresh();
        if ((string) $build->platform !== (string) $newPlatform) {
            throw ValidationException::withMessages([
                'platform' => 'تعذر حفظ منصة التجميعة. حاول مرة أخرى.',
            ]);
        }
        $this->builds->recompute($build);
        if ($build->status === 'published') {
            $build = $this->builds->publish($build->fresh());
        }

        return response()->json($this->builds->adminDetail($build));
        });
    }

    public function destroy(Build $build): JsonResponse
    {
        $imagePath = $build->image_path;
        $build->items()->delete();
        $build->delete();
        if ($imagePath) {
            $this->images->delete($imagePath);
        }
        return response()->json(['message' => 'تم حذف التجميعة.']);
    }

    public function duplicate(Build $build): JsonResponse
    {
        if ($build->status === 'custom') {
            throw ValidationException::withMessages(['build' => 'نسخ التجميعات المخصصة غير متاح. استخدم «نشر كتجميعة جاهزة».']);
        }
        $copy = $this->builds->duplicate($build);
        return response()->json($this->builds->adminDetail($copy), 201);
    }

    public function toggleFeatured(Build $build): JsonResponse
    {
        if ($build->status === 'custom') {
            throw ValidationException::withMessages(['build' => 'التجميعات المخصصة لا تظهر في المتجر.']);
        }
        $build->is_featured = ! $build->is_featured;
        $build->save();
        return response()->json(Presenter::buildCard($build->fresh(), true));
    }

    public function uploadImage(ImageUploadRequest $request, Build $build): JsonResponse
    {
        $oldPath = $build->image_path;
        $path = $this->images->store($request->file('image'), 'builds');
        $build->update(['image_path' => $path]);
        if ($oldPath && $oldPath !== $path) {
            $this->images->delete($oldPath);
        }
        return response()->json(Presenter::buildCard($build->fresh(), true));
    }

    public function addItem(BuildItemRequest $request, Build $build): JsonResponse
    {
        $data = $request->validated();
        if ($build->status === 'published') {
            // Editing a published build is allowed but re-validated on publish; still keep prices as snapshots.
        }
        $this->builds->setItem($build, $data['slot'], (int) $data['product_id'], (int) ($data['quantity'] ?? 1));
        return response()->json($this->builds->adminDetail($build), 201);
    }

    public function updateItem(UpdateBuildItemRequest $request, Build $build, int $item): JsonResponse
    {
        $model = BuildItem::where('build_id', $build->id)->whereKey($item)->firstOrFail();
        $this->builds->updateItemQuantity($build, $model, (int) $request->validated()['quantity']);
        return response()->json($this->builds->adminDetail($build));
    }

    public function removeItem(Build $build, int $item): JsonResponse
    {
        $model = BuildItem::where('build_id', $build->id)->whereKey($item)->firstOrFail();
        $this->builds->removeItem($build, $model);
        return response()->json($this->builds->adminDetail($build));
    }

    public function publish(Build $build): JsonResponse
    {
        $this->builds->publish($build);
        return response()->json($this->builds->adminDetail($build->fresh()));
    }

    public function unpublish(Build $build): JsonResponse
    {
        if ($build->status === 'custom') {
            throw ValidationException::withMessages(['build' => 'التجميعات المخصصة لا يمكن نشرها أو سحبها من هنا.']);
        }
        $build->status = 'draft';
        $build->save();
        return response()->json($this->builds->adminDetail($build->fresh()));
    }

    public function picker(Request $request, string $slot): JsonResponse
    {
        $selection = $request->input('items', []);
        if (! is_array($selection)) {
            $selection = [];
        }
        $search = (string) $request->input('q', '');
        $brandId = $request->filled('brand_id') ? (int) $request->input('brand_id') : null;
        $sort = (string) $request->input('sort', 'name');

        $platform = $request->input('platform');
        $buildId = $request->input('build_id');
        if (!$platform && $buildId) {
            $platform = \App\Models\Build::whereKey($buildId)->value('platform');
        }
        $items = $this->builds->compatibleCandidates($slot, $selection, $search, $brandId, $sort, $platform ? (string) $platform : null);

        $categoryId = $this->builds->categoryIdForSlot($slot);
        $brands = [];
        if ($categoryId) {
            $brands = \App\Models\Brand::where('is_active', true)
                ->whereIn('id', \App\Models\Product::published()->where('main_category_id', $categoryId)->whereNotNull('brand_id')->select('brand_id'))
                ->orderBy('name')->get()
                ->map(fn ($b) => ['id' => $b->id, 'name' => $b->name, 'slug' => $b->slug])->values()->all();
        }

        return response()->json([
            'slot' => $slot,
            'category_id' => $categoryId,
            'brands' => $brands,
            'items' => $items,
        ]);
    }

    public function requests(Request $request): JsonResponse
    {
        $query = Build::where('status', 'custom')
            ->with(['items.product.brand', 'items.product.images', 'items.product.mainCategory', 'convertedOrder']);
        if ($request->filled('request_status')) {
            $requestedStatus = (string) $request->input('request_status');
            if ($requestedStatus === 'new') {
                $query->where(function ($w) {
                    $w->where('request_status', 'new')->orWhereNull('request_status');
                });
            } else {
                $query->where('request_status', $requestedStatus);
            }
        }
        if ($request->input('only_quotes') === '1') {
            $query->where('quote_requested', true);
        }
        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($w) use ($q) {
                $w->where('customer_phone', 'like', '%'.$q.'%')
                    ->orWhere('customer_name', 'like', '%'.$q.'%');
            });
        }
        $paginator = $query->orderByDesc('id')->paginate(max(1, min(100, (int) $request->input('per_page', 15))))->withQueryString();
        $paginator->through(function (Build $b) {
            $detail = $this->builds->adminDetail($b);
            $detail['converted_order_number'] = $b->convertedOrder?->order_number;
            $detail['converted_order_id'] = $b->converted_order_id;
            return $detail;
        });
        return response()->json($paginator);
    }

    public function updateRequestStatus(BuildRequestStatusRequest $request, Build $build): JsonResponse
    {
        if ($build->status !== 'custom') {
            throw ValidationException::withMessages(['request_status' => 'هذه التجميعة ليست طلب تجميع.']);
        }
        $build->request_status = $request->validated()['request_status'];
        $build->save();
        return response()->json($this->builds->adminDetail($build->fresh()));
    }

    public function convertOrder(ConvertBuildOrderRequest $request, Build $build): JsonResponse
    {
        if ($build->status !== 'custom') {
            throw ValidationException::withMessages(['build' => 'تحويل الطلب متاح لطلبات التجميع فقط.']);
        }
        if ($build->converted_order_id) {
            throw ValidationException::withMessages(['build' => 'تم تحويل هذا الطلب لطلب بيع بالفعل.']);
        }
        $order = $this->orders->convertBuildToOrder($build, $request->validated());
        return response()->json([
            'order' => Presenter::order($order, true),
            'build' => $this->builds->adminDetail($build->fresh()),
        ], 201);
    }

    public function convertToPublished(Request $request, Build $build): JsonResponse
    {
        if ($build->status !== 'custom') {
            throw ValidationException::withMessages(['build' => 'هذه التجميعة منشورة أو مسودة بالفعل.']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'use_case' => ['required', \Illuminate\Validation\Rule::in(['gaming', 'office', 'design', 'streaming', 'other'])],
            'assembly_fee_egp' => ['nullable', 'numeric', 'min:0'],
            'discount_egp' => ['nullable', 'numeric', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'اكتب اسم التجميعة الجاهزة.',
            'use_case.in' => 'استخدام التجميعة غير صحيح.',
        ]);

        $build->name = trim($data['name']);
        $build->description = $data['description'] ?? $build->description;
        $build->use_case = $data['use_case'];
        if (array_key_exists('assembly_fee_egp', $data) && $data['assembly_fee_egp'] !== null) {
            $build->assembly_fee_egp = Money::decimal($data['assembly_fee_egp']);
        }
        if (array_key_exists('discount_egp', $data) && $data['discount_egp'] !== null) {
            $build->discount_egp = Money::decimal($data['discount_egp']);
        }
        if (array_key_exists('is_featured', $data)) {
            $build->is_featured = (bool) $data['is_featured'];
        }
        $build->slug = Slug::make($build->name, Build::class, $build->id, 'build');
        $build->request_status = 'closed';
        $build->save();
        $this->builds->recompute($build);

        $this->builds->publish($build->fresh());

        return response()->json($this->builds->adminDetail($build->fresh()));
    }
}
