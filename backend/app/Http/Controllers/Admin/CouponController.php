<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\MainCategory;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Support\Money;

class CouponController extends Controller
{
    private function payload(Coupon $c): array
    {
        $c->loadMissing(['categories:id,name,name_en', 'products:id,name,name_en']);
        $used = $c->redemptions_count ?? $c->redemptions()->count();
        $totalDiscount = $c->redemptions_sum_discount_amount ?? $c->redemptions()->sum('discount_amount');
        return [
            'id' => $c->id,
            'code' => $c->code,
            'description' => $c->description,
            'type' => $c->type,
            'value' => Money::decimal($c->value),
            'min_order_total' => $c->min_order_total !== null ? Money::decimal($c->min_order_total) : null,
            'max_discount' => $c->max_discount !== null ? Money::decimal($c->max_discount) : null,
            'starts_at' => $c->starts_at?->toIso8601String(),
            'ends_at' => $c->ends_at?->toIso8601String(),
            'usage_limit_total' => $c->usage_limit_total,
            'usage_limit_per_user' => $c->usage_limit_per_user,
            'applies_to' => $c->applies_to,
            'is_active' => (bool) $c->is_active,
            'category_ids' => $c->categories->pluck('id')->values(),
            'product_ids' => $c->products->pluck('id')->values(),
            'categories' => $c->categories->map(fn ($x) => ['id' => $x->id, 'name' => $x->name, 'name_en' => $x->name_en])->values(),
            'products' => $c->products->map(fn ($x) => ['id' => $x->id, 'name' => $x->name, 'name_en' => $x->name_en])->values(),
            'used_count' => (int) $used,
            'total_discount_egp' => Money::decimal($totalDiscount),
            'created_at' => $c->created_at?->toIso8601String(),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $q = Coupon::query()->withCount('redemptions')->withSum('redemptions', 'discount_amount');
        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $q->where(function ($w) use ($term) {
                $w->where('code', 'like', '%'.strtoupper($term).'%')
                  ->orWhere('description', 'like', '%'.$term.'%');
            });
        }
        if ($request->filled('active')) {
            $q->where('is_active', $request->boolean('active'));
        }
        $paginator = $q->orderByDesc('id')->paginate(max(1, min(100, (int) $request->input('per_page', 15))))->withQueryString();
        $paginator->through(fn (Coupon $c) => $this->payload($c));
        return response()->json($paginator);
    }

    public function show(Coupon $coupon): JsonResponse
    {
        $coupon->loadCount('redemptions')->loadSum('redemptions', 'discount_amount');
        return response()->json(['coupon' => $this->payload($coupon)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateCoupon($request);
        $coupon = Coupon::create($data['fields']);
        $this->syncTargets($coupon, $data);
        $coupon->loadCount('redemptions')->loadSum('redemptions', 'discount_amount');
        return response()->json(['coupon' => $this->payload($coupon), 'message' => 'تم إنشاء الكوبون.'], 201);
    }

    public function update(Request $request, Coupon $coupon): JsonResponse
    {
        $data = $this->validateCoupon($request, $coupon->id);
        $coupon->update($data['fields']);
        $this->syncTargets($coupon, $data);
        $coupon->loadCount('redemptions')->loadSum('redemptions', 'discount_amount');
        return response()->json(['coupon' => $this->payload($coupon), 'message' => 'تم حفظ الكوبون.']);
    }

    public function toggle(Coupon $coupon): JsonResponse
    {
        $coupon->is_active = ! $coupon->is_active;
        $coupon->save();
        $coupon->loadCount('redemptions')->loadSum('redemptions', 'discount_amount');
        return response()->json([
            'coupon' => $this->payload($coupon),
            'message' => $coupon->is_active ? 'تم تفعيل الكوبون.' : 'تم تعطيل الكوبون.',
        ]);
    }

    public function destroy(Coupon $coupon): JsonResponse
    {
        $hasRedemptions = $coupon->redemptions()->exists();
        if ($hasRedemptions) {
            return response()->json(['message' => 'لا يمكن حذف كوبون تم استخدامه. يمكنك تعطيله بدلاً من ذلك.'], 422);
        }
        $coupon->delete();
        return response()->json(['message' => 'تم حذف الكوبون.']);
    }

    public function redemptions(Coupon $coupon): JsonResponse
    {
        $coupon->loadCount('redemptions')->loadSum('redemptions', 'discount_amount');
        $rows = CouponRedemption::where('coupon_id', $coupon->id)
            ->with(['order:id,order_number,customer_name,phone,total_egp,status,created_at', 'user:id,name,phone'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (CouponRedemption $r) => [
                'id' => $r->id,
                'order_id' => $r->order_id,
                'order_number' => $r->order?->order_number,
                'customer_name' => $r->order?->customer_name,
                'customer_phone' => $r->order?->phone,
                'user_name' => $r->user?->name,
                'discount_amount' => Money::decimal($r->discount_amount),
                'order_total_egp' => $r->order ? Money::decimal($r->order->total_egp) : null,
                'order_status' => $r->order?->status,
                'created_at' => $r->created_at?->toIso8601String(),
            ])->values();

        return response()->json([
            'coupon' => $this->payload($coupon),
            'redemptions' => $rows,
            'summary' => [
                'count' => $coupon->redemptions_count ?? $rows->count(),
                'total_discount_egp' => Money::decimal($coupon->redemptions_sum_discount_amount ?? 0),
            ],
        ]);
    }

    private function validateCoupon(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['percent', 'fixed', 'free_shipping'])],
            'value' => ['nullable', 'numeric', 'min:0'],
            'min_order_total' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'usage_limit_total' => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_user' => ['nullable', 'integer', 'min:1'],
            'applies_to' => ['required', Rule::in(['all', 'categories', 'products'])],
            'is_active' => ['nullable', 'boolean'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:main_categories,id'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ], [
            'code.required' => 'اكتب كود الخصم.',
            'type.required' => 'اختر نوع الخصم.',
            'type.in' => 'نوع الخصم غير صحيح.',
            'ends_at.after_or_equal' => 'تاريخ الانتهاء يجب أن يكون بعد تاريخ البداية.',
            'applies_to.required' => 'اختر نطاق تطبيق الكوبون.',
        ]);

        $code = Coupon::normalizeCode($data['code']);
        $exists = Coupon::where('code', $code)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists();
        if ($exists) {
            throw \Illuminate\Validation\ValidationException::withMessages(['code' => 'كود الخصم مستخدم بالفعل.']);
        }

        $type = $data['type'];
        $value = (float) ($data['value'] ?? 0);
        if ($type === 'percent') {
            if ($value <= 0 || $value > 100) {
                throw \Illuminate\Validation\ValidationException::withMessages(['value' => 'نسبة الخصم يجب أن تكون بين 1 و 100.']);
            }
        } elseif ($type === 'fixed') {
            if ($value <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages(['value' => 'قيمة الخصم يجب أن تكون أكبر من صفر.']);
            }
        } else {
            $value = 0;
        }

        $appliesTo = $data['applies_to'];
        $categoryIds = $data['category_ids'] ?? [];
        $productIds = $data['product_ids'] ?? [];
        if ($appliesTo === 'categories' && empty($categoryIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['category_ids' => 'اختر قسمًا واحدًا على الأقل.']);
        }
        if ($appliesTo === 'products' && empty($productIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['product_ids' => 'اختر منتجًا واحدًا على الأقل.']);
        }

        return [
            'fields' => [
                'code' => $code,
                'description' => $data['description'] ?? null,
                'type' => $type,
                'value' => $value,
                'min_order_total' => $data['min_order_total'] ?? null,
                'max_discount' => $type === 'percent' ? ($data['max_discount'] ?? null) : null,
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'usage_limit_total' => $data['usage_limit_total'] ?? null,
                'usage_limit_per_user' => $data['usage_limit_per_user'] ?? null,
                'applies_to' => $appliesTo,
                'is_active' => $data['is_active'] ?? true,
            ],
            'category_ids' => $appliesTo === 'categories' ? $categoryIds : [],
            'product_ids' => $appliesTo === 'products' ? $productIds : [],
        ];
    }

    private function syncTargets(Coupon $coupon, array $data): void
    {
        $coupon->categories()->sync($data['category_ids']);
        $coupon->products()->sync($data['product_ids']);
    }
}
