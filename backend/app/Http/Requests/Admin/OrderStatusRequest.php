<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderStatusRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['pending', 'confirmed', 'preparing', 'shipped', 'delivered', 'cancelled'])],
            'cancelled_reason' => ['required_if:status,cancelled', 'nullable', 'string', 'min:2', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'اختر حالة الطلب.',
            'status.in' => 'الحالة المختارة غير صحيحة.',
            'cancelled_reason.required_if' => 'اكتب سبب الإلغاء.',
            'cancelled_reason.min' => 'سبب الإلغاء قصير جدًا.',
        ];
    }
}
