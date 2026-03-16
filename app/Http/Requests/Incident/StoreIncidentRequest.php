<?php

namespace App\Http\Requests\Incident;

use Illuminate\Foundation\Http\FormRequest;

class StoreIncidentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create-incident', $this->incident_type);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->sharedRules(), $this->typeRules());
    }

    /**
     * Shared validation rules common to all incident types.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function sharedRules(): array
    {
        return [
            'incident_type' => ['required', 'string', 'in:request,vio-ovr,vio-no-ovr,accident,apprehension,waste,electrical'],
            'doc_number' => ['required', 'string', 'max:30'],
            'date' => ['required', 'date'],
            'time' => ['required', 'string', 'max:10'],
            'location' => ['required', 'string', 'max:255'],
            'barangay_id' => ['nullable', 'exists:barangays,id'],
            'operator_id' => ['required', 'exists:operators,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo_before' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'photo_after' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'photo_ovr' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'photo_scene' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'source_type' => ['nullable', 'string', 'in:cctv,public,responder,barangay', 'required_with:reporter_name,reporter_phone'],
            'reporter_name' => ['nullable', 'string', 'max:100'],
            'reporter_phone' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * Type-specific validation rules.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function typeRules(): array
    {
        return match ($this->incident_type) {
            'request' => [
                'case_type' => ['required', 'string', 'max:100'],
                'case_type_other' => ['nullable', 'string', 'max:100'],
                'requesting_party' => ['nullable', 'string', 'max:100'],
            ],
            'vio-ovr' => [
                'violation_type' => ['required', 'string', 'max:100'],
                'vehicle_type' => ['nullable', 'string', 'max:100'],
                'plate_number' => ['nullable', 'string', 'max:20'],
                'ctpmo_name' => ['nullable', 'string', 'max:100'],
                'ovr_number' => ['required', 'string', 'max:30'],
            ],
            'vio-no-ovr' => [
                'violation_type' => ['required', 'string', 'max:100'],
                'vehicle_type' => ['nullable', 'string', 'max:100'],
                'plate_number' => ['nullable', 'string', 'max:20'],
                'action_taken' => ['required', 'string', 'max:500'],
                'outcome' => ['required', 'in:Resolved,Unresolved,Pending'],
            ],
            'accident' => [
                'party_type' => ['required', 'in:Individual,Pedestrian,Passenger'],
                'vehicles' => ['required', 'string', 'max:255'],
            ],
            'apprehension' => [
                'violation_type' => ['required', 'string', 'max:100'],
                'vehicle_type' => ['nullable', 'string', 'max:100'],
                'plate_number' => ['required', 'string', 'max:20'],
                'ctpmo_name' => ['required', 'string', 'max:100'],
                'ovr_number' => ['required', 'string', 'max:30'],
            ],
            'waste' => [
                'action_taken' => ['required', 'string', 'max:500'],
                'cleanup_datetime' => ['nullable', 'date'],
                'cenro_notes' => ['nullable', 'string', 'max:500'],
            ],
            'electrical' => [
                'action_taken' => ['required', 'string', 'max:500'],
            ],
            default => [],
        };
    }
}
