<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BuildItemRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $slots = array_column(config('shop.slots', []), 'key');
        return [
            'slot' => ['required', Rule::in($slots)],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function messages(): array
    {
        return [
            'slot.required' => 'الخانة مطلوبة.',
            'slot.in' => 'الخانة المختارة غير صحيحة.',
            'product_id.required' => 'اختر القطعة.',
            'product_id.exists' => 'القطعة المختارة غير موجودة.',
        ];
    }
}
