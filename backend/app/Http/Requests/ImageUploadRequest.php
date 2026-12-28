<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImageUploadRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                if (! $this->hasFile('image') && ! $this->hasFile('images')) {
                    $validator->errors()->add('image', 'اختر صورة للرفع.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'image.image' => 'الملف المختار لازم يكون صورة.',
            'image.mimes' => 'الصورة لازم تكون بصيغة JPG أو PNG أو WEBP أو GIF.',
            'image.max' => 'حجم الصورة أكبر من 5 ميجابايت.',
            'images.*.image' => 'كل الملفات المختارة لازم تكون صور.',
            'images.*.mimes' => 'الصور لازم تكون بصيغة JPG أو PNG أو WEBP أو GIF.',
            'images.*.max' => 'حجم الصورة أكبر من 5 ميجابايت.',
        ];
    }
}
