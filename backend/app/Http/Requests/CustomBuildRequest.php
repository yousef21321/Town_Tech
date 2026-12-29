<?php

namespace App\Http\Requests;

use App\Models\Platform;
use App\Rules\EgyptianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CustomBuildRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $p = $this->input('platform');
        if (is_string($p) && trim($p) !== '') {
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
        return [
            'items' => ['required', 'array', 'min:1'],
            'platform' => ['nullable', 'string', 'max:50', Rule::in($this->allowedBuildPlatformSlugs())],
            'action' => ['required', Rule::in(['cart', 'quote', 'save'])],
            'build_name' => ['nullable', 'string', 'max:100'],
            'suggested' => ['nullable', 'boolean'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'customer_phone' => ['required_if:action,quote', 'nullable', new EgyptianPhone()],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'اختار قطعة واحدة على الأقل قبل المتابعة.',
            'platform.in' => 'منصة التجميعة غير مدعومة.',
            'items.min' => 'اختار قطعة واحدة على الأقل قبل المتابعة.',
            'customer_phone.required_if' => 'اكتب رقم الموبايل عشان نقدر نبعتلك عرض السعر.',
            'action.in' => 'الإجراء المطلوب غير صحيح.',
        ];
    }
}
