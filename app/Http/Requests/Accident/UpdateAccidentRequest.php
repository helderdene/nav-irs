<?php

namespace App\Http\Requests\Accident;

use App\Enums\AccidentPartyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccidentRequest extends FormRequest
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
            'accident_date' => ['required', 'date'],
            'time' => ['nullable', 'string', 'max:10'],
            'party_type' => ['required', Rule::in(array_column(AccidentPartyType::cases(), 'value'))],
            'vehicles_involved' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:300'],
            'barangay_id' => ['required', 'exists:barangays,id'],
            'operator_id' => ['nullable', 'exists:operators,id'],
            'ovr_number' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'ovr_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
