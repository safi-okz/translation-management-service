<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class TranslationRequest extends FormRequest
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
        $rules = [
            'key' => 'required|string|max:255',
            'value' => 'required|string',
            'locale_id' => 'required|exists:locales,id',
            'namespace' => 'nullable|string|max:100',
            'is_active' => 'boolean',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:translation_tags,id',
        ];

        // For updates, make some fields optional
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules = array_map(function ($rule) {
                return str_replace('required|', '', $rule);
            }, $rules);
            $rules['key'] = 'sometimes|string|max:255';
            $rules['value'] = 'sometimes|string';
            $rules['locale_id'] = 'sometimes|exists:locales,id';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'key.required' => 'Translation key is required.',
            'key.max' => 'Translation key cannot exceed 255 characters.',
            'value.required' => 'Translation value is required.',
            'locale_id.required' => 'Locale is required.',
            'locale_id.exists' => 'Selected locale does not exist.',
            'namespace.max' => 'Namespace cannot exceed 100 characters.',
            'tags.array' => 'Tags must be an array.',
            'tags.*.exists' => 'One or more selected tags do not exist.',
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
