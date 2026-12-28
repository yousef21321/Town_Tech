<?php

namespace App\Http\Requests;

use App\Rules\EgyptianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomBuildRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'platform' => ['nullable', Rule::in(['amd', 'intel'])],
            'action' => ['required', Rule::in(['cart', 'quote', 'save'])],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'customer_phone' => ['required_if:action,quote', 'nullable', new EgyptianPhone()],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'اختار قطعة واحدة على الأقل قبل المتابعة.',
            'platform.in' => 'منصة التجميعة لازم تكون AMD (Ryzen) أو Intel.',
            'items.min' => 'اختار قطعة واحدة على الأقل قبل المتابعة.',
            'customer_phone.required_if' => 'اكتب رقم الموبايل عشان نقدر نبعتلك عرض السعر.',
            'action.in' => 'الإجراء المطلوب غير صحيح.',
        ];
    }
}
