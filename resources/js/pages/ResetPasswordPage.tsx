import { useMemo, useState, type FormEvent } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { ApiError } from '../api/client';
import { authApi } from '../api/endpoints';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { FormField } from '../components/FormField';
import { AuthCard } from './AuthCard';

/**
 * Texto de ayuda con la política de contraseñas.
 */
export const PASSWORD_HINT = 'Mínimo 8 caracteres, una mayúscula y un signo, sin espacios.';

/**
 * Formulario para restablecer la contraseña con el token del correo.
 */
export function ResetPasswordPage() {
    const navigate = useNavigate();
    // Lee el token del fragmento de la URL (#token=...).
    const token = useMemo(() => new URLSearchParams(window.location.hash.slice(1)).get('token') ?? '', []);
    const [password, setPassword] = useState('');
    const [confirmation, setConfirmation] = useState('');
    const [error, setError] = useState<ApiError | null>(null);
    const [submitting, setSubmitting] = useState(false);

    const handleSubmit = async (event: FormEvent) => {
        event.preventDefault();
        setError(null);

        if (password !== confirmation) {
            setError(new ApiError(422, 'VALIDATION_ERROR', 'Revise los campos.', { password: ['Las contraseñas no coinciden.'] }));

            return;
        }

        setSubmitting(true);

        try {
            await authApi.resetPassword(token, password, confirmation);
            window.history.replaceState(null, '', window.location.pathname);
            navigate('/login?reason=reset', { replace: true });
        } catch (err) {
            setError(err instanceof ApiError ? err : null);
        } finally {
            setSubmitting(false);
        }
    };

    if (!token) {
        return (
            <AuthCard title="Restablecer contraseña">
                <Alert tone="error">El enlace de recuperación no es válido.</Alert>
                <Link to="/forgot-password" className="mt-4 block text-center text-sm text-blue-700 hover:underline">
                    Solicitar un nuevo enlace
                </Link>
            </AuthCard>
        );
    }

    const tokenError = error?.fieldError('token');

    return (
        <AuthCard title="Restablecer contraseña">
            <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-4">
                {tokenError && (
                    <Alert tone="error">
                        {tokenError}{' '}
                        <Link to="/forgot-password" className="font-medium underline">
                            Solicitar otro enlace
                        </Link>
                    </Alert>
                )}
                {error && !tokenError && !error.fieldError('password') && <Alert tone="error">{error.message}</Alert>}
                <FormField
                    label="Nueva contraseña"
                    type="password"
                    autoComplete="new-password"
                    required
                    hint={PASSWORD_HINT}
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    error={error?.fieldError('password')}
                />
                <FormField
                    label="Confirmar contraseña"
                    type="password"
                    autoComplete="new-password"
                    required
                    value={confirmation}
                    onChange={(e) => setConfirmation(e.target.value)}
                />
                <Button type="submit" loading={submitting}>
                    Guardar contraseña
                </Button>
            </form>
        </AuthCard>
    );
}
