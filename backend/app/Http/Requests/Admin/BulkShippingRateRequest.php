<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkShippingRateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'region' => ['required', Rule::in(config('shop.regions', []))],
            'cost_egp' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'free_over_egp' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'region.required' => 'اختر المنطقة.',
            'region.in' => 'المنطقة المختارة غير صحيحة.',
            'cost_egp.required' => 'اكتب تكلفة الشحن.',
        ];
    }
}
