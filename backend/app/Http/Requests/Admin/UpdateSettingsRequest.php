<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'settings' => ['required', 'array'],
            'settings.putmob_enabled' => ['nullable'],
            'settings.*' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'settings.required' => 'لا توجد إعدادات للحفظ.',
            'settings.*.max' => 'قيمة الإعداد أطول من المسموح.',
        ];
    }
}
