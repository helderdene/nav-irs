<?php

namespace App\Http\Requests\Admin;

use App\Services\FieldSchemaValidator;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFieldSchemaRequest extends FormRequest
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
            'field_schema' => ['required', 'array'],
        ];
    }

    /**
     * Configure the validator instance with field schema validation.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $schemaValidator = new FieldSchemaValidator;
            $errors = $schemaValidator->validate($this->input('field_schema', []));

            foreach ($errors as $error) {
                $validator->errors()->add('field_schema', $error);
            }
        });
    }
}
