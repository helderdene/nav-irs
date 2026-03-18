<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentTypeRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['required', 'string', 'max:50'],
            'incident_category_id' => ['required', 'integer', 'exists:incident_categories,id'],
            'allowed_roles' => ['required', 'array', 'min:1'],
            'allowed_roles.*' => ['required', 'string', Rule::in(['admin', 'operator', 'enforcer', 'viewer'])],
            'field_schema' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'doc_number_suffix' => ['nullable', 'string', 'max:10'],
            'doc_number_module' => ['nullable', 'string', 'max:50'],
        ];
    }
}
