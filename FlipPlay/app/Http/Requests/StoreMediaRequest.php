<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreMediaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:255', 'unique:media,title'],
            'type'        => ['required', 'string', 'in:Anime,Movie,Manga,anime,movie,manga'],
            'genre'       => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'rating'      => ['required', 'numeric', 'between:0,10'],
            'year'        => ['required', 'integer', 'min:1900', 'max:' . (date('Y') + 5)],
            'studio'      => ['nullable', 'string', 'max:255'],
            'author'      => ['nullable', 'string', 'max:255'],
            'country'     => ['nullable', 'string', 'max:100'],
            'episodes'    => ['nullable', 'integer', 'min:1'],
            'chapters'    => ['nullable', 'integer', 'min:1'],
            'status'      => ['nullable', 'string', 'max:50'],
            'cover_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'title.required'  => 'The media title is required.',
            'title.unique'    => 'A media item with this title already exists in FlipPlay.',
            'type.required'   => 'The media type is required.',
            'type.in'         => 'The media type must be one of: Anime, Movie, Manga.',
            'genre.required'  => 'The genre field is required.',
            'rating.required' => 'The rating is required.',
            'rating.between'  => 'The rating must be between 0.0 and 10.0.',
            'year.required'   => 'The release year is required.',
        ];
    }

    /**
     * Handle a failed validation attempt.
     * Mengembalikan HTTP 409 Conflict khusus jika judul duplikat, dan 422 untuk validasi lainnya.
     */
    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors();

        // Jika error berasal dari duplikasi judul ('unique'), kembalikan 409 Conflict
        if ($errors->has('title') && \App\Models\Media::where('title', $this->input('title'))->exists()) {
            throw new HttpResponseException(response()->json([
                'status'  => 'conflict',
                'message' => 'A media item with this title already exists in FlipPlay.',
                'errors'  => $errors,
            ], 409));
        }

        // Untuk error validasi biasa lainnya (required, format, dll), tetap 422
        parent::failedValidation($validator);
    }
}
