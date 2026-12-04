import { useState, type FormEvent } from 'react';
import { Link } from 'react-router-dom';
import { ApiError } from '../api/client';
import { authApi } from '../api/endpoints';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { FormField } from '../components/FormField';
import { AuthCard } from './AuthCard';

/**
 * Formulario para solicitar la recuperación de contraseña.
 */
export function ForgotPasswordPage() {
    const [email, setEmail] = useState('');
    const [message, setMessage] = useState<string | null>(null);
    const [error, setError] = useState<ApiError | null>(null);
    const [submitting, setSubmitting] = useState(false);

    const handleSubmit = async (event: FormEvent) => {
        event.preventDefault();
        setError(null);

        if (!email.trim()) {
            setError(new ApiError(422, 'VALIDATION_ERROR', 'Ingrese su correo.', { email: ['Ingrese su correo.'] }));

            return;
        }

        setSubmitting(true);

        try {
            // La respuesta es la misma exista o no la cuenta.
            setMessage((await authApi.forgotPassword(email.trim())).message);
        } catch (err) {
            setError(err instanceof ApiError ? err : null);
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <AuthCard title="Recuperar contraseña">
            {message ? (
                <div className="flex flex-col gap-4">
                    <Alert tone="success">{message}</Alert>
                    <Link to="/login" className="text-center text-sm text-blue-700 hover:underline">
                        Volver a iniciar sesión
                    </Link>
                </div>
            ) : (
                <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-4">
                    <p className="text-sm text-slate-600">Ingrese el correo de su cuenta y le enviaremos un enlace para restablecer la contraseña.</p>
                    {error && !error.fieldError('email') && <Alert tone="error">{error.message}</Alert>}
                    <FormField
                        label="Correo"
                        type="email"
                        name="email"
                        autoComplete="email"
                        required
                        value={email}
                        onChange={(e) => setEmail(e.target.value)}
                        error={error?.fieldError('email')}
                    />
                    <Button type="submit" loading={submitting}>
                        Enviar enlace
                    </Button>
                    <Link to="/login" className="text-center text-sm text-blue-700 hover:underline">
                        Volver a iniciar sesión
                    </Link>
                </form>
            )}
        </AuthCard>
    );
}
