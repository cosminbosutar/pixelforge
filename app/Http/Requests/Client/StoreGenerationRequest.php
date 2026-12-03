<?php

namespace App\Http\Requests\Client;

use Illuminate\Foundation\Http\FormRequest;

class StoreGenerationRequest extends FormRequest
{
    /** Only signed-in users may submit generations.
     *
     * @return bool Whether the user is signed in.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Validate Pixelforge's supported generation parameters.
     *
     * @return array<string, array<int, string>> Validation rules.
     */
    public function rules(): array
    {
        return [
            'prompt' => ['required', 'string', 'max:4000'],
            'size' => ['required', 'in:1024x1024,1536x1024,1024x1536'],
            'quality' => ['required', 'in:low,medium,high'],
            'reference_images' => ['array', 'max:4'],
            'reference_images.*' => ['required', 'url:http,https', 'max:2048'],
        ];
    }
}
