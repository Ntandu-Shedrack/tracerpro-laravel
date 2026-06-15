<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportAssetsRequest extends FormRequest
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
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required_without:assets', 'file', 'mimes:csv,txt'],
            'assets' => ['required_without:file', 'array'],
            'assets.*.barcode' => ['required_with:assets', 'string'],
            'assets.*.values' => ['sometimes', 'array'],
            'category_id' => ['required_with:assets', 'nullable', 'string', 'exists:categories,id'],
        ];
    }
}
