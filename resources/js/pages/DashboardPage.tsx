import { dashboardApi } from '../api/endpoints';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { EmptyState } from '../components/EmptyState';
import { PageHeader } from '../components/PageHeader';
import { Spinner } from '../components/Spinner';
import { useAsync } from '../hooks/useAsync';
import { formatDate } from '../utils/format';

/**
 * Indicadores para el administrador.
 */
export function DashboardPage() {
    const { data, error, loading, reload } = useAsync(() => dashboardApi.metrics(), []);

    return (
        <>
            <PageHeader
                title="Dashboard"
                description="Indicadores calculados en el servidor."
                actions={<Button variant="secondary" onClick={reload} loading={loading}>Actualizar</Button>}
            />

            {loading && !data && <Spinner />}
            {error && <Alert tone="error">{error.message}</Alert>}

            {data && (
                <div className="flex flex-col gap-6">
                    <section aria-labelledby="accounts-title">
                        <h2 id="accounts-title" className="mb-3 font-semibold">Cuentas</h2>
                        <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                            <Metric label="Total" value={data.accounts.total} />
                            <Metric label="Activas" value={data.accounts.active} tone="text-green-700" />
                            <Metric label="Inactivas" value={data.accounts.inactive} tone="text-slate-600" />
                            <Metric label="Bloqueadas" value={data.accounts.blocked} tone="text-red-700" />
                        </div>
                    </section>

                    <section aria-labelledby="sessions-title">
                        <h2 id="sessions-title" className="mb-3 font-semibold">Sesiones e intentos</h2>
                        <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                            <Metric label="Sesiones activas" value={data.sessions.active} />
                            <Metric label="Inicios hoy" value={data.sessions.logins_today} />
                            <Metric label="Intentos fallidos hoy" value={data.failed_attempts.today} tone="text-amber-700" />
                            <Metric label="Bloqueos (7 días)" value={data.failed_attempts.accounts_locked_last_7_days} tone="text-red-700" />
                        </div>
                    </section>

                    <section aria-labelledby="daily-title" className="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 id="daily-title" className="mb-3 font-semibold">Inicios de sesión de los últimos 7 días</h2>
                        {data.daily_logins.length === 0 ? (
                            <EmptyState title="Sin actividad en los últimos 7 días" />
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <caption className="sr-only">Inicios exitosos y fallidos por día</caption>
                                    <thead className="text-slate-500">
                                        <tr>
                                            <th scope="col" className="py-2">Día</th>
                                            <th scope="col" className="py-2 text-right">Exitosos</th>
                                            <th scope="col" className="py-2 text-right">Fallidos</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {data.daily_logins.map((row) => (
                                            <tr key={row.day}>
                                                <td className="py-2">{formatDate(row.day)}</td>
                                                <td className="py-2 text-right">{row.successful}</td>
                                                <td className="py-2 text-right">{row.failed}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>
                </div>
            )}
        </>
    );
}

function Metric({ label, value, tone = 'text-slate-900' }: { label: string; value: number; tone?: string }) {
    return (
        <div className="rounded-xl border border-slate-200 bg-white p-4">
            <p className="text-sm text-slate-500">{label}</p>
            <p className={`mt-1 text-3xl font-semibold ${tone}`}>{value}</p>
        </div>
    );
}
