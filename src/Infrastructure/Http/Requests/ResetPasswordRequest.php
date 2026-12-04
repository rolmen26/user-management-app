<?php

namespace UserManagement\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use UserManagement\Infrastructure\Http\Rules\UserRules;

/**
 * Valida el restablecimiento de contraseña.
 */
class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'string', 'confirmed', UserRules::password()],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required' => 'El enlace de recuperación no es válido.',
            'token.size' => 'El enlace de recuperación no es válido.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ];
    }
}
