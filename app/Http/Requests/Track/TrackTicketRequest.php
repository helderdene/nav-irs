<?php

namespace App\Http\Requests\Track;

use Illuminate\Foundation\Http\FormRequest;

class TrackTicketRequest extends FormRequest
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
            'code' => ['required', 'string', 'size:6', 'alpha_num'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Please enter a tracking number.',
            'code.size' => 'No report found with this tracking number. Please check and try again.',
            'code.alpha_num' => 'No report found with this tracking number. Please check and try again.',
        ];
    }
}
