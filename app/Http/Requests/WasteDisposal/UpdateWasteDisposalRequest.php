<?php

namespace App\Http\Requests\WasteDisposal;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWasteDisposalRequest extends FormRequest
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
            'incident_date' => ['required', 'date'],
            'time' => ['nullable', 'string', 'max:10'],
            'location' => ['nullable', 'string', 'max:300'],
            'barangay_id' => ['required', 'exists:barangays,id'],
            'operator_id' => ['nullable', 'exists:operators,id'],
            'action_taken' => ['nullable', 'string'],
            'cenro_notes' => ['nullable', 'string'],
            'cleanup_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'photo_before' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'photo_after' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
