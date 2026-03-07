<?php

namespace App\Http\Requests\CctvRequest;

use App\Enums\CctvRequestResult;
use App\Enums\CctvRequestStatus;
use App\Models\CctvRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCctvRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if ($this->user()->hasRole('admin')) {
            return true;
        }

        $cctvRequest = $this->route('cctvRequest');

        return in_array($cctvRequest->status, [
            CctvRequestStatus::Open,
            CctvRequestStatus::ForApproval,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'request_date' => ['required', 'date'],
            'case_type' => ['required', 'string', Rule::in(CctvRequest::CASE_TYPES)],
            'case_type_other' => ['required_if:case_type,Other', 'nullable', 'string', 'max:200'],
            'requesting_party' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'barangay_id' => ['required', 'exists:barangays,id'],
            'operator_id' => ['nullable', 'exists:operators,id'],
            'result' => ['nullable', Rule::in(array_column(CctvRequestResult::cases(), 'value'))],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
