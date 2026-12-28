<?php

namespace App\Http\Requests;

use App\Models\Setting;
use App\Rules\EgyptianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $governorates = array_column(config('shop.governorates', []), 'governorate');
        $paymobOn = Setting::get('paymob_enabled', '0') === '1';
        return [
            'customer_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', new EgyptianPhone()],
            'email' => ['nullable', 'email', 'max:150'],
            'governorate' => ['required', 'string', Rule::in($governorates)],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => $paymobOn ? ['required', Rule::in(['cash_on_delivery', 'paymob'])] : ['required', Rule::in(['cash_on_delivery'])],
            'expected_total_egp' => ['nullable', 'numeric'],
            'confirm_price_change' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'governorate.in' => 'اختر محافظة من القائمة.',
            'payment_method.in' => 'طريقة الدفع المختارة غير متاحة حاليًا.',
            'address.min' => 'اكتب العنوان بالتفصيل (الشارع والمنطقة).',
            'customer_name.required' => 'اكتب اسم المستلم.',
        ];
    }
}
