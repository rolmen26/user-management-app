<?php

namespace UserManagement\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida el archivo de carga masiva.
 */
class ImportUsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Seleccione un archivo CSV.',
            'file.mimes' => 'El archivo debe ser CSV.',
            'file.max' => 'El archivo no puede superar 2 MB.',
        ];
    }
}
