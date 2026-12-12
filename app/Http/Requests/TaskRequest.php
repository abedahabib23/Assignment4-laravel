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
            // Creation (POST) must send a title; partial updates (PUT/PATCH) may omit it, but a
            // title that is sent can never be empty.
            'title' => $this->isMethod('POST') ? 'required|string|max:255' : 'sometimes|required|string|max:255',

            'description' => 'nullable|string',
            'is_completed' => 'sometimes|boolean',
            'tags' => 'array|nullable',
            'tags.*' => 'exists:tags,id',
        ];
    }
}
