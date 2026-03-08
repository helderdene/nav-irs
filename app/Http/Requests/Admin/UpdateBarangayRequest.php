<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBarangayRequest extends FormRequest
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
        $barangayId = $this->route('barangay')->id;

        return [
            'name' => ['required', 'string', 'max:255', 'unique:barangays,name,'.$barangayId],
            'captain_name' => ['nullable', 'string', 'max:255'],
            'zone' => ['nullable', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ];
    }
}
