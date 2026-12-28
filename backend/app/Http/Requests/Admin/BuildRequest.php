<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BuildRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    private function id(): ?int
    {
        $m = $this->route('build');
        return $m ? (is_object($m) ? $m->id : (int) $m) : null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('builds', 'slug')->ignore($this->id())],
            'description' => ['nullable', 'string'],
            'platform' => ['required', Rule::in(['amd', 'intel'])],
            'use_case' => ['required', Rule::in(['gaming', 'office', 'design', 'streaming', 'other'])],
            'assembly_fee_egp' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'discount_egp' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اكتب اسم التجميعة.',
            'platform.required' => 'اختار منصة التجميعة: AMD (Ryzen) أو Intel.',
            'platform.in' => 'منصة التجميعة لازم تكون AMD (Ryzen) أو Intel.',
            'use_case.required' => 'اختر استخدام التجميعة.',
            'use_case.in' => 'استخدام التجميعة غير صحيح.',
            'slug.unique' => 'الرابط المختصر مستخدم لتجميعة أخرى.',
        ];
    }
}
