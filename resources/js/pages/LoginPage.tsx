import { useState, type FormEvent } from 'react';
import { Link, useLocation, useNavigate, useSearchParams } from 'react-router-dom';
import { ApiError } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { FormField } from '../components/FormField';
import { AuthCard } from './AuthCard';

const REASON_MESSAGES: Record<string, string> = {
    expired: 'Su sesión expiró por inactividad. Inicie sesión nuevamente.',
    revoked: 'Su sesión fue cerrada. Inicie sesión nuevamente.',
    reset: 'Su contraseña fue actualizada. Inicie sesión con la nueva contraseña.',
};

/**
 * Formulario de inicio de sesión.
 */
export function LoginPage() {
    const { login } = useAuth();
    const navigate = useNavigate();
    const location = useLocation();
    const [params] = useSearchParams();
    const [identifier, setIdentifier] = useState('');
    const [password, setPassword] = useState('');
    const [errors, setErrors] = useState<{ identifier?: string; password?: string }>({});
    const [error, setError] = useState<ApiError | null>(null);
    const [submitting, setSubmitting] = useState(false);

    const reason = params.get('reason');

    const validate = () => {
        const next: typeof errors = {};

        if (!identifier.trim()) next.identifier = 'Ingrese su correo o usuario.';
        if (!password) next.password = 'Ingrese su contraseña.';

        setErrors(next);

        return Object.keys(next).length === 0;
    };

    const handleSubmit = async (event: FormEvent) => {
        event.preventDefault();
        setError(null);

        if (!validate()) return;

        setSubmitting(true);

        try {
            await login(identifier.trim(), password);
            const from = (location.state as { from?: string } | null)?.from;
            navigate(from && from !== '/login' ? from : '/welcome', { replace: true });
        } catch (err) {
            setError(err instanceof ApiError ? err : new ApiError(0, 'UNKNOWN', 'Ocurrió un error inesperado.'));
            setPassword('');
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <AuthCard title="Iniciar sesión">
            <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-4">
                {reason && REASON_MESSAGES[reason] && !error && <Alert tone={reason === 'reset' ? 'success' : 'warning'}>{REASON_MESSAGES[reason]}</Alert>}
                {error && <Alert tone="error">{error.message}</Alert>}

                <FormField
                    label="Correo o usuario"
                    name="identifier"
                    autoComplete="username"
                    autoFocus
                    required
                    value={identifier}
                    onChange={(e) => setIdentifier(e.target.value)}
                    error={errors.identifier ?? error?.fieldError('identifier')}
                />
                <FormField
                    label="Contraseña"
                    name="password"
                    type="password"
                    autoComplete="current-password"
                    required
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    error={errors.password ?? error?.fieldError('password')}
                />

                <Button type="submit" loading={submitting} className="w-full">
                    Ingresar
                </Button>

                <Link to="/forgot-password" className="text-center text-sm text-blue-700 hover:underline">
                    ¿Olvidó su contraseña?
                </Link>
            </form>
        </AuthCard>
    );
}
