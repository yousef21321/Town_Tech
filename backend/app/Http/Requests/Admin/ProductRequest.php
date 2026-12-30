<?php

namespace App\Http\Requests\Admin;

use App\Models\MainCategory;
use App\Models\Platform;
use App\Models\ProductType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    private function productId(): ?int
    {
        $p = $this->route('product');
        return $p ? (is_object($p) ? $p->id : (int) $p) : null;
    }

    protected function prepareForValidation(): void
    {
        $merge = [
            'status' => $this->input('status', 'draft'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
            'stock_quantity' => $this->input('stock_quantity', 0),
            'low_stock_alert' => $this->has('low_stock_alert') ? $this->input('low_stock_alert') : 3,
        ];
        if ($this->exists('sku')) {
            $sku = trim((string) $this->input('sku'));
            $merge['sku'] = $sku !== '' ? $sku : null;
        }
        $sku = $this->input('sku');
        if (is_string($sku)) {
            $sku = trim($sku);
            $merge['sku'] = $sku === '' ? null : $sku;
        }
        $categoryId = (int) $this->input('main_category_id');
        $slug = $categoryId ? (string) \App\Models\MainCategory::whereKey($categoryId)->value('slug') : '';
        if (!in_array($slug, ['processors', 'motherboards'], true)) {
            $merge['platform'] = 'shared';
        } else {
            // normalize
            $p = $this->input('platform');
            if (is_string($p)) $merge['platform'] = strtolower(trim($p));
        }
        $this->merge($merge);
    }

    private function allowedPlatformSlugs(): array
    {
        $slugs = [];
        try {
            if (Schema::hasTable('platforms')) {
                $slugs = Platform::activeSlugs();
            }
        } catch (\Throwable $e) {
            $slugs = [];
        }
        if (!$slugs) $slugs = array_keys((array) config('platforms', []));
        $slugs = array_values(array_filter(array_map(fn ($s) => strtolower(trim((string) $s)), $slugs)));
        return array_values(array_unique(array_merge(['shared'], $slugs)));
    }

    private function allowedBuildPlatformSlugs(): array
    {
        return array_values(array_filter($this->allowedPlatformSlugs(), fn ($s) => $s !== 'shared'));
    }

    private function platformName(string $slug): string
    {
        $slug = strtolower(trim($slug));
        try {
            if (Schema::hasTable('platforms')) {
                $name = Platform::where('slug', $slug)->value('name');
                if ($name) return (string) $name;
            }
        } catch (\Throwable $e) {
            // ignore
        }
        return strtoupper($slug);
    }

    public function rules(): array
    {
        $id = $this->productId();
        return [
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($id)],
            'description' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'why_ar' => ['nullable', 'string', 'max:5000'],
            'why_en' => ['nullable', 'string', 'max:5000'],
            'gaming_estimates' => ['nullable', 'array', 'max:100'],
            'gaming_estimates.*.game_ar' => ['required_with:gaming_estimates', 'string', 'max:150'],
            'gaming_estimates.*.game_en' => ['nullable', 'string', 'max:150'],
            'gaming_estimates.*.fps_1080p' => ['nullable', 'string', 'max:50'],
            'gaming_estimates.*.fps_1440p' => ['nullable', 'string', 'max:50'],
            'gaming_estimates.*.fps_1440p_high' => ['nullable', 'string', 'max:50'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'main_category_id' => ['required', 'integer', 'exists:main_categories,id'],
            'product_type_id' => ['nullable', 'integer', 'exists:product_types,id'],
            'platform' => ['required', 'string', 'max:50', Rule::in($this->allowedPlatformSlugs())],
            'price_egp' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'build_price_egp' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'price_usd' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'compare_at_price_egp' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($id)],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_alert' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'warranty_months' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'attributes' => ['nullable', 'array'],
            'variants' => ['nullable', 'array'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['required', 'string', 'max:190'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.price_delta_egp' => ['nullable', 'numeric', 'min:-99999999', 'max:99999999'],
            'variants.*.stock_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.is_active' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $category = MainCategory::with('attributes')->find($this->input('main_category_id'));
                if (! $category) {
                    return;
                }
                $attrs = $this->input('attributes', []);
                if (! is_array($attrs)) {
                    $attrs = [];
                }
                foreach ($category->attributes as $attr) {
                    if (! $attr->pivot->is_required) {
                        continue;
                    }
                    $present = array_key_exists($attr->key, $attrs);
                    $value = $present ? $attrs[$attr->key] : null;
                    if (! $present || $value === null || $value === '') {
                        $validator->errors()->add(
                            'attributes.'.$attr->key,
                            'الخصيصة «'.$attr->label_ar.'» مطلوبة لقسم '.$category->name.'.'
                        );
                    }
                }
                if ($this->filled('product_type_id')) {
                    $type = ProductType::find($this->input('product_type_id'));
                    if ($type && (int) $type->main_category_id !== (int) $category->id) {
                        $validator->errors()->add('product_type_id', 'النوع الفرعي المختار لا يتبع القسم المختار.');
                    }
                }

                $slug = (string) $category->slug;
                $platform = strtolower(trim((string) $this->input('platform', 'shared')));
                $locked = in_array($slug, ['processors', 'motherboards'], true);
                $buildPlatforms = $this->allowedBuildPlatformSlugs();

                if ($locked) {
                    if (!in_array($platform, $buildPlatforms, true)) {
                        $names = implode(' أو ', array_map(fn ($s) => $this->platformName($s), $buildPlatforms));
                        $validator->errors()->add('platform', $names ? "اختار منصة المعالج/المذربورد: {$names}." : 'اختار منصة المعالج/المذربورد.');
                    }
                    $socket = $attrs['socket'] ?? null;
                    $socket = is_string($socket) ? trim($socket) : (is_numeric($socket) ? (string) $socket : '');
                    if ($socket !== '') {
                        $socketPlatform = \App\Models\Product::platformForSocket($socket);
                        if ($socketPlatform && $socketPlatform !== $platform) {
                            $name = $this->platformName($platform);
                            $socketName = $this->platformName($socketPlatform);
                            $validator->errors()->add('platform', "المنصة {$name} مش متوافقة مع السوكت {$socket} (السوكت ده تابع لـ {$socketName}).");
                            $validator->errors()->add('attributes.socket', "السوكت {$socket} لا يتوافق مع منصة {$name}.");
                        } elseif (! $socketPlatform && $buildPlatforms) {
                            $names = implode(' أو ', array_map(fn ($s) => $this->platformName($s), $buildPlatforms));
                            $validator->errors()->add('attributes.socket', "السوكت {$socket} غير معروف للمنصات المتاحة ({$names}).");
                        }
                    }
                } else {
                    if ($platform !== 'shared') {
                        $validator->errors()->add('platform', 'المنصة تتحدد فقط للمعالجات والمذربوردات.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'price_egp.required' => 'السعر الفردي مطلوب.',
            'main_category_id.required' => 'اختر القسم الرئيسي.',
            'name.required' => 'اكتب اسم المنتج.',
            'slug.unique' => 'الرابط المختصر مستخدم لمنتج آخر.',
            'sku.unique' => 'كود المنتج (SKU) مستخدم لمنتج آخر.',
            'platform.required' => 'اختار المنصة.',
            'platform.in' => 'المنصة غير صحيحة.',
            'variants.*.name.required' => 'اكتب اسم الاختيار (مثل اللون أو السعة).',
        ];
    }
}
