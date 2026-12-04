<?php

namespace UserManagement\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use UserManagement\Domain\User\UserStatus;
use UserManagement\Infrastructure\Http\Rules\UserRules;

/**
 * Valida la edición de un usuario.
 */
class UpdateUserRequest extends FormRequest
{
    public const FIELDS = ['names', 'last_names', 'birth_date', 'identification', 'username', 'status', 'password', 'current_password'];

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
            'username' => ['sometimes', 'required', 'string', UserRules::username()],
            'status' => ['sometimes', 'required', Rule::in([UserStatus::ACTIVE->value, UserStatus::INACTIVE->value])],
            'password' => ['sometimes', 'required', 'string', 'confirmed', UserRules::password()],
            'current_password' => ['required_with:password', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            ...UserRules::messages(),
            'status.in' => 'El estado debe ser ACTIVE o INACTIVE.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'current_password.required_with' => 'Ingrese su contraseña actual.',
        ];
    }

    /**
     * Solo los campos conocidos que el cliente envió.
     *
     * @return array<string, mixed>
     */
    public function changes(): array
    {
        return $this->safe()->only(self::FIELDS);
    }
}
