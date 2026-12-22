<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadMediaCoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cover_image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'cover_image.required' => 'Cover image file is required.',
            'cover_image.file'     => 'Uploaded cover must be a valid file.',
            'cover_image.image'    => 'Uploaded cover must be an image.',
            'cover_image.mimes'    => 'Cover image must be a file of type: jpg, jpeg, png, webp.',
            'cover_image.max'      => 'Cover image size must not exceed 2MB (2048 KB).',
        ];
    }
}
