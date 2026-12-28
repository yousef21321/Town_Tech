<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttributeRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    private function id(): ?int
    {
        $m = $this->route('attribute');
        return $m ? (is_object($m) ? $m->id : (int) $m) : null;
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/', Rule::unique('attributes', 'key')->ignore($this->id())],
            'label_ar' => ['required', 'string', 'max:190'],
            'label_en' => ['required', 'string', 'max:190'],
            'data_type' => ['required', Rule::in(['text', 'number', 'enum', 'bool'])],
            'unit' => ['nullable', 'string', 'max:30'],
            'options' => ['nullable', 'array'],
            'options.*' => ['nullable', 'string', 'max:190'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*.main_category_id' => ['required', 'integer', 'exists:main_categories,id'],
            'categories.*.is_required' => ['nullable', 'boolean'],
            'categories.*.is_filterable' => ['nullable', 'boolean'],
            'categories.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'key.required' => 'اكتب مفتاح الخصيصة (مثل socket).',
            'key.regex' => 'مفتاح الخصيصة لازم يكون بحروف إنجليزية صغيرة وأرقام وشرطة سفلية فقط.',
            'key.unique' => 'مفتاح الخصيصة مستخدم بالفعل.',
            'label_ar.required' => 'اكتب اسم الخصيصة بالعربية.',
            'label_en.required' => 'اكتب اسم الخصيصة بالإنجليزية.',
            'categories.required' => 'اختر قسم واحد على الأقل للخصيصة.',
            'categories.min' => 'اختر قسم واحد على الأقل للخصيصة.',
        ];
    }
}
