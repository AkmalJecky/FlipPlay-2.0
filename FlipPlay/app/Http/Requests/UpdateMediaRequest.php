<?php

namespace App\Http\Requests;

use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends FormRequest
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
        $media = $this->route('media');
        $mediaId = $media instanceof Media ? $media->id : $media;

        return [
            'title'       => ['sometimes', 'required', 'string', 'max:255', Rule::unique('media', 'title')->ignore($mediaId)],
            'type'        => ['sometimes', 'required', 'string', 'in:Anime,Movie,Manga,anime,movie,manga'],
            'genre'       => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'rating'      => ['sometimes', 'required', 'numeric', 'between:0,10'],
            'year'        => ['sometimes', 'required', 'integer', 'min:1900', 'max:' . (date('Y') + 5)],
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
            'type.in'         => 'The media type must be one of: Anime, Movie, Manga.',
            'rating.between'  => 'The rating must be between 0.0 and 10.0.',
        ];
    }
}
