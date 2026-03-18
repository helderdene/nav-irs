<?php

namespace App\Http\Requests\Incident;

use App\Models\IncidentType;
use Illuminate\Foundation\Http\FormRequest;

class StoreDynamicIncidentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $type = IncidentType::find($this->incident_type_id);

        if (! $type || ! $type->is_active) {
            return false;
        }

        if ($this->user()->hasRole('viewer')) {
            return false;
        }

        $allowedRoles = $type->allowed_roles ?? [];
        $userRoles = $this->user()->getRoleNames()->toArray();

        return count(array_intersect($userRoles, $allowedRoles)) > 0;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->sharedRules(), $this->buildCustomFieldRules());
    }

    /**
     * Shared validation rules common to all dynamic incident types.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function sharedRules(): array
    {
        return [
            'incident_type_id' => ['required', 'integer', 'exists:incident_types,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'string', 'max:10'],
            'location' => ['required', 'string', 'max:255'],
            'barangay_id' => ['nullable', 'exists:barangays,id'],
            'operator_id' => ['required', 'exists:operators,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'source_type' => ['nullable', 'string', 'in:cctv,public,responder,barangay', 'required_with:reporter_name,reporter_phone'],
            'reporter_name' => ['nullable', 'string', 'max:100'],
            'reporter_phone' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * Build validation rules dynamically from the incident type's field_schema.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function buildCustomFieldRules(): array
    {
        $type = IncidentType::find($this->incident_type_id);

        if (! $type) {
            return [];
        }

        $rules = [];

        foreach ($type->field_schema ?? [] as $field) {
            $key = $field['key'];
            $fieldType = $field['type'];
            $prefix = ($field['required'] ?? false) ? 'required' : 'nullable';

            $fieldRules = match ($fieldType) {
                'text' => [$prefix, 'string', 'max:500'],
                'textarea' => [$prefix, 'string', 'max:5000'],
                'number' => [$prefix, 'numeric'],
                'select' => [$prefix, 'string', 'in:'.implode(',', $field['options'] ?? [])],
                'combobox' => ($field['allow_custom'] ?? false)
                    ? [$prefix, 'string', 'max:200']
                    : [$prefix, 'string', 'in:'.implode(',', $field['options'] ?? [])],
                'date' => [$prefix, 'date'],
                'checkbox' => ['nullable', 'boolean'],
                'photo' => [$prefix, 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
                default => [$prefix, 'string'],
            };

            if ($fieldType === 'photo') {
                $rules["photos.{$key}"] = $fieldRules;
            } else {
                $rules["custom_fields.{$key}"] = $fieldRules;
            }
        }

        return $rules;
    }
}
