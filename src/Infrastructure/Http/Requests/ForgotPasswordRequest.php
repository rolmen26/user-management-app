<?php

namespace UserManagement\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida la solicitud de recuperación de contraseña.
 */
class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Ingrese su correo.',
            'email.email' => 'Ingrese un correo válido.',
        ];
    }
}
