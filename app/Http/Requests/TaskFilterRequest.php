<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates and normalizes the filters of GET /api/tasks that need it (currently `tags`).
 *
 * `tags` is documented as comma-separated IDs ("1,2,3"); the array form (tags[]=1&tags[]=2)
 * keeps working. Both are normalized to a list of IDs before validation. An empty value means
 * "no tag filter".
 */
class TaskFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('tags')) {
            return;
        }

        $raw = $this->input('tags');
        $items = [];

        foreach ((array) $raw as $item) {
            if (is_string($item)) {
                // "1, 2,3" and tags[]="1,2" are both flattened into separate trimmed items.
                foreach (explode(',', $item) as $part) {
                    $items[] = trim($part);
                }
            } else {
                $items[] = $item; // numbers stay as they are; nested arrays are rejected by the rules
            }
        }

        // Drop empty items ("1,,2", trailing comma, ?tags=) so an empty filter means "no filter".
        $items = array_values(array_filter($items, fn ($item) => $item !== '' && $item !== null));

        $this->merge(['tags' => $items === [] ? null : $items]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'min:1'],
        ];
    }
}
