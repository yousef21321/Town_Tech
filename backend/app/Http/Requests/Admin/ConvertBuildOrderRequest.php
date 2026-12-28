<?php

namespace App\Http\Requests\Admin;

use App\Rules\EgyptianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConvertBuildOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $governorates = array_column(config('shop.governorates', []), 'governorate');
        return [
            'customer_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', new EgyptianPhone()],
            'email' => ['nullable', 'email', 'max:150'],
            'governorate' => ['required', 'string', Rule::in($governorates)],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['nullable', Rule::in(['cash_on_delivery', 'paymob'])],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'اكتب اسم العميل.',
            'governorate.required' => 'اختر المحافظة.',
            'governorate.in' => 'المحافظة المختارة غير صحيحة.',
            'address.required' => 'اكتب العنوان.',
        ];
    }
}
