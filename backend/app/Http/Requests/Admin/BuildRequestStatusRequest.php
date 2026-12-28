<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BuildRequestStatusRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'request_status' => ['required', Rule::in(['new', 'contacted', 'converted', 'closed'])],
        ];
    }

    public function messages(): array
    {
        return [
            'request_status.required' => 'اختر حالة الطلب.',
            'request_status.in' => 'الحالة المختارة غير صحيحة.',
        ];
    }
}
