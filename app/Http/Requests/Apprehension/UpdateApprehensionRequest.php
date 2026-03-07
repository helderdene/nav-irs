<?php

namespace App\Http\Requests\Apprehension;

use Illuminate\Foundation\Http\FormRequest;

class UpdateApprehensionRequest extends FormRequest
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
            'apprehension_date' => ['required', 'date'],
            'time' => ['nullable', 'string', 'max:10'],
            'violation_type' => ['required', 'string', 'max:100'],
            'vehicle_type' => ['nullable', 'string', 'max:100'],
            'plate_number' => ['nullable', 'string', 'max:20'],
            'location' => ['nullable', 'string', 'max:300'],
            'barangay_id' => ['required', 'exists:barangays,id'],
            'operator_id' => ['nullable', 'exists:operators,id'],
            'ctpmo_name' => ['nullable', 'string', 'max:100'],
            'ovr_number' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],
            'apprehension_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'ovr_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
