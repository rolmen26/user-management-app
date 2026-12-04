<?php

namespace UserManagement\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use UserManagement\Application\Service\PersonWriter;
use UserManagement\Infrastructure\Http\Rules\UserRules;

/**
 * Valida la edición de una persona.
 */
class UpdatePersonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'names' => ['sometimes', 'required', 'string', UserRules::name('names')],
            'last_names' => ['sometimes', 'required', 'string', UserRules::name('last_names')],
            'birth_date' => ['sometimes', ...UserRules::birthDate()],
            'identification' => ['sometimes', 'required', 'string', UserRules::identification()],
        ];
    }

    public function messages(): array
    {
        return UserRules::messages();
    }

    /**
     * Solo los campos conocidos que el cliente envió.
     *
     * @return array<string, mixed>
     */
    public function changes(): array
    {
        return $this->safe()->only(PersonWriter::FIELDS);
    }
}
