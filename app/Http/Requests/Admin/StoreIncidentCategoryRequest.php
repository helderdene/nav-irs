<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentCategoryRequest extends FormRequest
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
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:incident_categories'],
            'icon' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'max:20', Rule::in([
                'red', 'orange', 'amber', 'yellow', 'green', 'emerald',
                'sky', 'blue', 'purple', 'rose', 'slate', 'gray',
            ])],
        ];
    }
}
