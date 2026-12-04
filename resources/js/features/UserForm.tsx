import { useState, type FormEvent } from 'react';
import { ApiError } from '../api/client';
import type { User, UserFormValues } from '../api/types';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { FormField } from '../components/FormField';
import { SelectField } from '../components/SelectField';
import { PASSWORD_HINT } from '../pages/ResetPasswordPage';

/**
 * Modo del formulario: alta, edición por admin o perfil propio.
 */
export type UserFormMode = 'create' | 'admin' | 'self';

const FIELDS: Record<UserFormMode, (keyof UserFormValues)[]> = {
    create: ['names', 'last_names', 'identification', 'birth_date', 'username', 'password', 'password_confirmation'],
    admin: ['names', 'last_names', 'identification', 'birth_date', 'username', 'status'],
    self: ['names', 'last_names', 'birth_date', 'current_password', 'password', 'password_confirmation'],
};

interface UserFormProps {
    mode: UserFormMode;
    user?: User;
    submitLabel: string;
    onSubmit: (values: Partial<UserFormValues>) => Promise<void>;
    onCancel?: () => void;
}

/**
 * Formulario de usuario para alta, edición por admin y perfil propio.
 */
export function UserForm({ mode, user, submitLabel, onSubmit, onCancel }: UserFormProps) {
    const initial: UserFormValues = {
        names: user?.person.names ?? '',
        last_names: user?.person.last_names ?? '',
        identification: user?.person.identification ?? '',
        birth_date: user?.person.birth_date ?? '',
        username: user?.username ?? '',
        status: user?.status === 'INACTIVE' ? 'INACTIVE' : 'ACTIVE',
        password: '',
        password_confirmation: '',
        current_password: '',
    };

    const [values, setValues] = useState<UserFormValues>(initial);
    const [error, setError] = useState<ApiError | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const fields = FIELDS[mode];
    const has = (field: keyof UserFormValues) => fields.includes(field);

    const set = (field: keyof UserFormValues) => (event: { target: { value: string } }) =>
        setValues((current) => ({ ...current, [field]: event.target.value }));

    /** Arma el cuerpo a enviar: en edición, solo los campos modificados. */
    const payload = (): Partial<UserFormValues> => {
        const result: Partial<UserFormValues> = {};

        for (const field of fields) {
            const value = values[field] ?? '';
            const isPasswordField = field === 'password' || field === 'password_confirmation' || field === 'current_password';

            if (mode === 'create') {
                if (value !== '' || field !== 'birth_date') result[field] = value as never;
            } else if (isPasswordField) {
                if (values.password) result[field] = value as never;
            } else if (value !== (initial[field] ?? '')) {
                result[field] = (field === 'birth_date' && value === '' ? null : value) as never;
            }
        }

        return result;
    };

    const handleSubmit = async (event: FormEvent) => {
        event.preventDefault();
        setError(null);

        if (values.password !== values.password_confirmation) {
            setError(new ApiError(422, 'VALIDATION_ERROR', 'Revise los campos.', { password: ['Las contraseñas no coinciden.'] }));

            return;
        }

        const data = payload();

        if (mode !== 'create' && Object.keys(data).length === 0) {
            setError(new ApiError(422, 'NO_CHANGES', 'No hay cambios para guardar.'));

            return;
        }

        setSubmitting(true);

        try {
            await onSubmit(data);
            setValues((current) => ({ ...current, password: '', password_confirmation: '', current_password: '' }));
        } catch (err) {
            setError(err instanceof ApiError ? err : new ApiError(0, 'UNKNOWN', 'Ocurrió un error inesperado.'));
        } finally {
            setSubmitting(false);
        }
    };

    const fieldError = (field: string) => error?.fieldError(field);
    const showGeneralError = error && Object.keys(error.fields).length === 0;

    return (
        <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
            {showGeneralError && <Alert tone="error">{error.message}</Alert>}
            {error && !showGeneralError && <Alert tone="error">Revise los campos marcados.</Alert>}

            <fieldset className="grid gap-4 sm:grid-cols-2">
                <legend className="mb-2 font-semibold">Datos personales</legend>
                <FormField label="Nombres" required value={values.names} onChange={set('names')} error={fieldError('names')} autoComplete="given-name" />
                <FormField label="Apellidos" required value={values.last_names} onChange={set('last_names')} error={fieldError('last_names')} autoComplete="family-name" />
                {has('identification') && (
                    <FormField label="Identificación" required inputMode="numeric" maxLength={10} value={values.identification} onChange={set('identification')} error={fieldError('identification')} hint="10 dígitos, sin cuatro iguales consecutivos." />
                )}
                <FormField label="Fecha de nacimiento" type="date" value={values.birth_date} onChange={set('birth_date')} error={fieldError('birth_date')} />
            </fieldset>

            {(has('username') || has('status')) && (
                <fieldset className="grid gap-4 sm:grid-cols-2">
                    <legend className="mb-2 font-semibold">Cuenta</legend>
                    {has('username') && (
                        <FormField label="Usuario" required value={values.username} onChange={set('username')} error={fieldError('username')} hint="8 a 20 caracteres alfanuméricos, una mayúscula y un número." autoComplete="off" />
                    )}
                    {has('status') && (
                        <SelectField label="Estado" value={values.status} onChange={set('status')} options={[{ value: 'ACTIVE', label: 'Activo' }, { value: 'INACTIVE', label: 'Inactivo' }]} />
                    )}
                    {mode === 'create' && <p className="text-sm text-slate-600 sm:col-span-2">El correo se genera automáticamente a partir de los nombres y apellidos.</p>}
                </fieldset>
            )}

            {has('password') && (
                <fieldset className="grid gap-4 sm:grid-cols-2">
                    <legend className="mb-2 font-semibold">{mode === 'self' ? 'Cambiar contraseña (opcional)' : 'Contraseña'}</legend>
                    {has('current_password') && (
                        <FormField label="Contraseña actual" type="password" value={values.current_password} onChange={set('current_password')} error={fieldError('current_password')} autoComplete="current-password" className="sm:col-span-2" />
                    )}
                    <FormField label="Nueva contraseña" type="password" required={mode === 'create'} value={values.password} onChange={set('password')} error={fieldError('password')} hint={PASSWORD_HINT} autoComplete="new-password" />
                    <FormField label="Confirmar contraseña" type="password" required={mode === 'create'} value={values.password_confirmation} onChange={set('password_confirmation')} autoComplete="new-password" />
                </fieldset>
            )}

            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                {onCancel && <Button variant="secondary" onClick={onCancel}>Cancelar</Button>}
                <Button type="submit" loading={submitting}>{submitLabel}</Button>
            </div>
        </form>
    );
}
