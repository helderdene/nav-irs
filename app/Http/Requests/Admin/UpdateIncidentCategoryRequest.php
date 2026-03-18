<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIncidentCategoryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255', Rule::unique('incident_categories')->ignore($this->route('category'))],
            'icon' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'max:20', Rule::in([
                'red', 'orange', 'amber', 'yellow', 'green', 'emerald',
                'sky', 'blue', 'purple', 'rose', 'slate', 'gray',
            ])],
        ];
    }
}
