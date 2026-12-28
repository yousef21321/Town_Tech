<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShippingRateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    private function id(): ?int
    {
        $m = $this->route('shippingRate');
        return $m ? (is_object($m) ? $m->id : (int) $m) : null;
    }

    public function rules(): array
    {
        return [
            'governorate' => ['required', 'string', 'max:100', Rule::unique('shipping_rates', 'governorate')->ignore($this->id())],
            'region' => ['required', Rule::in(config('shop.regions', []))],
            'cost_egp' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'free_over_egp' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'governorate.required' => 'اختر المحافظة.',
            'governorate.unique' => 'يوجد سعر شحن لهذه المحافظة بالفعل.',
            'region.required' => 'اختر المنطقة.',
            'region.in' => 'المنطقة المختارة غير صحيحة.',
            'cost_egp.required' => 'اكتب تكلفة الشحن.',
        ];
    }
}
