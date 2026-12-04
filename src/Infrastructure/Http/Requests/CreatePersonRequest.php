<?php

namespace UserManagement\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use UserManagement\Infrastructure\Http\Rules\UserRules;

/**
 * Valida el alta de una persona.
 */
class CreatePersonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'names' => ['required', 'string', UserRules::name('names')],
            'last_names' => ['required', 'string', UserRules::name('last_names')],
            'identification' => ['required', 'string', UserRules::identification()],
            'birth_date' => UserRules::birthDate(),
        ];
    }

    public function messages(): array
    {
        return UserRules::messages();
    }
}
