<?php

namespace App\Http\Requests\Admin;

use App\Models\Platform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class BuildRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    private function buildId(): ?int
    {
        $b = $this->route('build');
        return $b ? (is_object($b) ? $b->id : (int) $b) : null;
    }

    protected function prepareForValidation(): void
    {
        $p = $this->input('platform');
        if (is_string($p)) {
            $this->merge(['platform' => strtolower(trim($p))]);
        }
    }

    private function allowedBuildPlatformSlugs(): array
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
        return array_values(array_filter(array_map(fn ($s) => strtolower(trim((string) $s)), $slugs)));
    }

    public function rules(): array
    {
        $id = $this->buildId();
        return [
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('builds', 'slug')->ignore($id)],
            'description' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'platform' => ['required', 'string', 'max:50', Rule::in($this->allowedBuildPlatformSlugs())],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'use_case' => ['required', Rule::in(['gaming', 'office', 'design', 'streaming', 'budget', 'other'])],
            'status' => [$this->isMethod('POST') ? 'required' : 'sometimes', Rule::in(['draft', 'published'])],
            'assembly_fee_egp' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'discount_egp' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اكتب اسم التجميعة.',
            'use_case.required' => 'اختار نوع الاستخدام.',
            'assembly_fee_egp.required' => 'اكتب مصنعية التجميع (ممكن 0).',
            'slug.unique' => 'الرابط المختصر مستخدم لتجميعة أخرى.',
            'platform.required' => 'اختار منصة التجميعة (AMD / Intel أو المنصات المتاحة).',
            'platform.in' => 'منصة التجميعة غير مدعومة. اختار منصة من المنصات المتاحة.',
        ];
    }
}
