import { useAsync } from '../hooks/useAsync';
import { meApi } from '../api/endpoints';
import { Alert } from '../components/Alert';
import { PageHeader } from '../components/PageHeader';
import { Spinner } from '../components/Spinner';
import { StatusBadge } from '../components/StatusBadge';
import { formatDate, formatDateTime, fullName } from '../utils/format';

const END_REASONS: Record<string, string> = {
    LOGOUT: 'Cierre de sesión',
    EXPIRED: 'Expirada',
    REVOKED: 'Revocada',
    PASSWORD_RESET: 'Cambio de contraseña',
};

/**
 * Datos del usuario, última sesión e intentos fallidos.
 */
export function WelcomePage() {
    const { data: profile, error, loading } = useAsync(() => meApi.profile(), []);

    if (loading) return <Spinner />;
    if (error || !profile) return <Alert tone="error">{error?.message ?? 'No se pudo cargar su información.'}</Alert>;

    const { last_session: lastSession, failed_attempts: failed } = profile.activity;

    return (
        <>
            <PageHeader title={`Bienvenido, ${profile.person.names}`} description="Resumen de su cuenta y actividad reciente." />

            <div className="grid gap-4 lg:grid-cols-3">
                <section aria-labelledby="account-title" className="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
                    <h2 id="account-title" className="mb-4 font-semibold">Mis datos</h2>
                    <dl className="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                        <Item label="Nombre completo" value={fullName(profile.person)} />
                        <Item label="Identificación" value={profile.person.identification} />
                        <Item label="Usuario" value={profile.username} />
                        <Item label="Correo" value={profile.email} />
                        <Item label="Fecha de nacimiento" value={formatDate(profile.person.birth_date)} />
                        <div>
                            <dt className="text-slate-500">Estado</dt>
                            <dd className="mt-1"><StatusBadge status={profile.status} /></dd>
                        </div>
                    </dl>
                </section>

                <section aria-labelledby="session-title" className="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 id="session-title" className="mb-4 font-semibold">Última sesión</h2>
                    {lastSession ? (
                        <dl className="grid gap-3 text-sm">
                            <Item label="Inicio" value={formatDateTime(lastSession.started_at)} />
                            <Item label="Fin" value={formatDateTime(lastSession.ended_at)} />
                            <Item label="Motivo de cierre" value={lastSession.end_reason ? END_REASONS[lastSession.end_reason] ?? lastSession.end_reason : '—'} />
                            <Item label="IP" value={lastSession.ip_address ?? '—'} />
                        </dl>
                    ) : (
                        <p className="text-sm text-slate-600">Esta es su primera sesión.</p>
                    )}
                </section>

                <section aria-labelledby="failed-title" className="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-3">
                    <h2 id="failed-title" className="mb-4 font-semibold">Intentos fallidos de inicio de sesión</h2>
                    <div className="mb-4 flex flex-wrap gap-6 text-sm">
                        <p><span className="text-2xl font-semibold">{failed.since_last_session}</span> desde su última sesión</p>
                        <p><span className="text-2xl font-semibold">{failed.total}</span> en total</p>
                    </div>
                    {failed.recent.length > 0 ? (
                        <ul className="divide-y divide-slate-100 text-sm">
                            {failed.recent.map((attempt) => (
                                <li key={attempt.occurred_at} className="flex justify-between py-2">
                                    <span>{formatDateTime(attempt.occurred_at)}</span>
                                    <span className="text-slate-500">{attempt.ip_address ?? '—'}</span>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="text-sm text-slate-600">No hay intentos fallidos registrados.</p>
                    )}
                </section>
            </div>
        </>
    );
}

function Item({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-slate-500">{label}</dt>
            <dd className="mt-1 font-medium break-words">{value}</dd>
        </div>
    );
}
