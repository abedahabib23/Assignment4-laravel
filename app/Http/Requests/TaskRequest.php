<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaskRequest extends FormRequest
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
            // 'title' => 'required|string|max:255',
            'title' => 'sometimes|string|max:255', // ✅ بدل required

            'description' => 'nullable|string',
            'is_completed' => 'sometimes|boolean',
            'tags' => 'array|nullable',
            'tags.*' => 'exists:tags,id',
        ];
    }
}
