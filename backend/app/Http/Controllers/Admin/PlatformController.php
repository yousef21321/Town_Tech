<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Platform;
use App\Support\Slug;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlatformController extends Controller
{
    public function index(Request $request)
    {
        $q = Platform::query()->orderBy('sort_order')->orderBy('id');
        if ($request->boolean('active_only')) {
            $q->active();
        }
        $items = $q->get()->map(fn (Platform $p) => $this->present($p))->values();

        return response()->json([
            'data' => $items,
            'items' => $items,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: Slug::make($data['name_en'] ?: $data['name'], Platform::class));
        $p = Platform::create($data);
        return response()->json(['message' => 'تمت إضافة المنصة.', 'data' => $this->present($p)], 201);
    }

    public function show(Platform $platform)
    {
        return response()->json(['data' => $this->present($platform)]);
    }

    public function update(Request $request, Platform $platform)
    {
        $data = $this->validated($request, $platform->id);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: Slug::make($data['name_en'] ?: $data['name'], Platform::class, $platform->id), $platform->id);
        $platform->update($data);
        return response()->json(['message' => 'تم تحديث المنصة.', 'data' => $this->present($platform->fresh())]);
    }

    public function destroy(Platform $platform)
    {
        // Safety: prevent deleting a platform in use.
        $inProducts = \App\Models\Product::where('platform', $platform->slug)->exists();
        $inBuilds = \App\Models\Build::where('platform', $platform->slug)->exists();
        if ($inProducts || $inBuilds) {
            throw ValidationException::withMessages([
                'platform' => 'لا يمكن حذف المنصة لأنها مستخدمة في منتجات/تجميعات. يمكنك تعطيلها بدلًا من الحذف.',
            ]);
        }
        $platform->delete();
        return response()->json(['message' => 'تم حذف المنصة.']);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('platforms', 'slug')->ignore($ignoreId)],
            'sockets' => ['nullable'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ], [
            'name.required' => 'اكتب اسم المنصة.',
            'slug.regex' => 'المعرف (slug) لازم يكون حروف إنجليزية صغيرة/أرقام وشرطات فقط.',
            'slug.unique' => 'معرف المنصة مستخدم بالفعل.',
        ]);

        $slug = strtolower(trim((string) ($data['slug'] ?? '')));
        if ($slug === 'shared') {
            throw ValidationException::withMessages(['slug' => 'المعرف shared محجوز.']);
        }

        $sockets = $this->normalizeSockets($data['sockets'] ?? []);
        return [
            'name' => trim((string) $data['name']),
            'name_en' => isset($data['name_en']) && trim((string) $data['name_en']) !== '' ? trim((string) $data['name_en']) : null,
            'slug' => $slug,
            'sockets' => $sockets,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }

    private function normalizeSockets($value): array
    {
        $items = [];
        if (is_array($value)) {
            $items = $value;
        } elseif (is_string($value)) {
            // allow comma/line separated
            $items = preg_split('/[\n,]+/', $value) ?: [];
        }
        $out = [];
        foreach ($items as $s) {
            $s = strtoupper(trim((string) $s));
            if ($s === '') continue;
            if (!in_array($s, $out, true)) $out[] = $s;
        }
        return $out;
    }

    private function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $slug = strtolower(trim($slug));
        if ($slug === '') $slug = 'platform';
        $base = $slug;
        $i = 2;
        while (Platform::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }
        return $slug;
    }

    private function present(Platform $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'name_en' => $p->name_en,
            'slug' => $p->slug,
            'sockets' => $p->socketsList(),
            'is_active' => (bool) $p->is_active,
            'sort_order' => (int) $p->sort_order,
            'created_at' => $p->created_at,
            'updated_at' => $p->updated_at,
        ];
    }
}
