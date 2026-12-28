<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    private function id(): ?int
    {
        $m = $this->route('brand');
        return $m ? (is_object($m) ? $m->id : (int) $m) : null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('brands', 'slug')->ignore($this->id())],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اكتب اسم الماركة.',
            'slug.unique' => 'الرابط المختصر مستخدم لماركة أخرى.',
        ];
    }
}
