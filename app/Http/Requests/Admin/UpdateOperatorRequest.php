<?php

namespace App\Http\Requests\Admin;

use App\Enums\Shift;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOperatorRequest extends FormRequest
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
        $operatorId = $this->route('operator')->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'badge_number' => ['required', 'string', 'max:50', 'unique:operators,badge_number,'.$operatorId],
            'team' => ['required', 'string', 'max:100'],
            'shift' => ['required', 'string', Rule::in(array_column(Shift::cases(), 'value'))],
            'is_active' => ['boolean'],
        ];
    }
}
