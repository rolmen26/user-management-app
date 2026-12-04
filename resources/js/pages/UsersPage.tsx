import { useState, type FormEvent } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { ApiError } from '../api/client';
import { usersApi } from '../api/endpoints';
import type { User, UserListParams } from '../api/types';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { EmptyState } from '../components/EmptyState';
import { FormField } from '../components/FormField';
import { PageHeader } from '../components/PageHeader';
import { Pagination } from '../components/Pagination';
import { SelectField } from '../components/SelectField';
import { Spinner } from '../components/Spinner';
import { StatusBadge, statusOptions } from '../components/StatusBadge';
import { useAsync } from '../hooks/useAsync';
import { formatDateTime, fullName } from '../utils/format';

type Action = { type: 'delete' | 'unblock' | 'revoke'; user: User };

const ACTION_TEXT: Record<Action['type'], { title: string; message: (u: User) => string; confirm: string; tone: 'primary' | 'danger' }> = {
    delete: { title: 'Eliminar usuario', message: (u) => `Se eliminará la cuenta de ${u.username} y se cerrarán sus sesiones.`, confirm: 'Eliminar', tone: 'danger' },
    unblock: { title: 'Desbloquear cuenta', message: (u) => `La cuenta de ${u.username} podrá volver a iniciar sesión.`, confirm: 'Desbloquear', tone: 'primary' },
    revoke: { title: 'Cerrar sesiones', message: (u) => `Se cerrarán las sesiones activas de ${u.username}.`, confirm: 'Cerrar sesiones', tone: 'danger' },
};

const SORT_OPTIONS = [
    { value: 'created_at', label: 'Fecha de creación' },
    { value: 'last_names', label: 'Apellidos' },
    { value: 'username', label: 'Usuario' },
    { value: 'email', label: 'Correo' },
    { value: 'last_login_at', label: 'Último acceso' },
];

/**
 * Listado de usuarios con filtros, paginación y acciones.
 */
export function UsersPage() {
    const [params, setParams] = useState<UserListParams>({ page: 1, per_page: 10, sort: 'created_at', direction: 'desc', status: '', search: '' });
    const [search, setSearch] = useState('');
    const [action, setAction] = useState<Action | null>(null);
    const [running, setRunning] = useState(false);
    // Mensaje que deja el formulario al volver.
    const initialNotice = (useLocation().state as { notice?: string } | null)?.notice;
    const [notice, setNotice] = useState<{ tone: 'success' | 'error'; text: string } | null>(
        initialNotice ? { tone: 'success', text: initialNotice } : null,
    );

    const { data, error, loading, reload } = useAsync(() => usersApi.list(params), [JSON.stringify(params)]);

    const update = (changes: Partial<UserListParams>) => setParams((current) => ({ ...current, page: 1, ...changes }));

    const handleSearch = (event: FormEvent) => {
        event.preventDefault();
        update({ search: search.trim() });
    };

    const runAction = async () => {
        if (!action) return;

        setRunning(true);

        try {
            if (action.type === 'delete') await usersApi.remove(action.user.id);
            if (action.type === 'unblock') await usersApi.unblock(action.user.id);
            if (action.type === 'revoke') await usersApi.revokeSessions(action.user.id);
            setNotice({ tone: 'success', text: `${ACTION_TEXT[action.type].title}: operación realizada.` });
            reload();
        } catch (err) {
            setNotice({ tone: 'error', text: err instanceof ApiError ? err.message : 'No se pudo completar la acción.' });
        } finally {
            setRunning(false);
            setAction(null);
        }
    };

    return (
        <>
            <PageHeader
                title="Usuarios"
                description="Administración de usuarios comunes."
                actions={
                    <>
                        <Link to="/users/import" className="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">Carga masiva</Link>
                        <Link to="/users/new" className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">Nuevo usuario</Link>
                    </>
                }
            />

            <section aria-label="Filtros" className="mb-4 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 md:grid-cols-[2fr_1fr_1fr_1fr]">
                <form onSubmit={handleSearch} className="flex items-end gap-2" role="search">
                    <FormField label="Buscar" placeholder="Nombre, usuario, correo o identificación" value={search} onChange={(e) => setSearch(e.target.value)} className="flex-1" />
                    <Button type="submit" variant="secondary">Buscar</Button>
                </form>
                <SelectField label="Estado" value={params.status} onChange={(e) => update({ status: e.target.value as UserListParams['status'] })} options={[{ value: '', label: 'Todos' }, ...statusOptions]} />
                <SelectField label="Ordenar por" value={params.sort} onChange={(e) => update({ sort: e.target.value })} options={SORT_OPTIONS} />
                <SelectField label="Dirección" value={params.direction} onChange={(e) => update({ direction: e.target.value as 'asc' | 'desc' })} options={[{ value: 'desc', label: 'Descendente' }, { value: 'asc', label: 'Ascendente' }]} />
            </section>

            {notice && <div className="mb-4"><Alert tone={notice.tone}>{notice.text}</Alert></div>}
            {error && <Alert tone="error">{error.message}</Alert>}
            {loading && !data && <Spinner />}

            {data && data.data.length === 0 && <EmptyState title="No se encontraron usuarios">Pruebe con otros filtros o cree un usuario nuevo.</EmptyState>}

            {data && data.data.length > 0 && (
                <div className="flex flex-col gap-4" aria-busy={loading}>
                    <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                        <table className="w-full min-w-[56rem] text-left text-sm">
                            <caption className="sr-only">Listado de usuarios</caption>
                            <thead className="bg-slate-50 text-slate-500">
                                <tr>
                                    <th scope="col" className="px-4 py-3">Nombre</th>
                                    <th scope="col" className="px-4 py-3">Usuario / correo</th>
                                    <th scope="col" className="px-4 py-3">Identificación</th>
                                    <th scope="col" className="px-4 py-3">Estado</th>
                                    <th scope="col" className="px-4 py-3">Último acceso</th>
                                    <th scope="col" className="px-4 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {data.data.map((user) => {
                                    const isAdmin = user.roles.includes('ADMIN');

                                    return (
                                        <tr key={user.id}>
                                            <td className="px-4 py-3 font-medium">
                                                {fullName(user.person)}
                                                {isAdmin && <span className="ml-2 rounded bg-blue-100 px-1.5 py-0.5 text-xs text-blue-800">Admin</span>}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div>{user.username}</div>
                                                <div className="text-slate-500">{user.email}</div>
                                            </td>
                                            <td className="px-4 py-3">{user.person.identification}</td>
                                            <td className="px-4 py-3"><StatusBadge status={user.status} /></td>
                                            <td className="px-4 py-3">{formatDateTime(user.last_login_at)}</td>
                                            <td className="px-4 py-3">
                                                {/* Los administradores no se pueden modificar. */}
                                                {isAdmin ? (
                                                    <span className="block text-right text-xs text-slate-400">Sin acciones</span>
                                                ) : (
                                                    <div className="flex justify-end gap-1">
                                                        <Link to={`/users/${user.id}/edit`} className="rounded-lg px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">Editar</Link>
                                                        {user.status === 'BLOCKED' && <Button variant="ghost" onClick={() => setAction({ type: 'unblock', user })}>Desbloquear</Button>}
                                                        {user.has_active_session && <Button variant="ghost" onClick={() => setAction({ type: 'revoke', user })}>Cerrar sesión</Button>}
                                                        <Button variant="ghost" className="text-red-700 hover:bg-red-50" onClick={() => setAction({ type: 'delete', user })}>Eliminar</Button>
                                                    </div>
                                                )}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                    <Pagination meta={data.meta} onPageChange={(page) => setParams((current) => ({ ...current, page }))} />
                </div>
            )}

            <ConfirmDialog
                open={action !== null}
                title={action ? ACTION_TEXT[action.type].title : ''}
                message={action ? ACTION_TEXT[action.type].message(action.user) : ''}
                confirmLabel={action ? ACTION_TEXT[action.type].confirm : ''}
                tone={action ? ACTION_TEXT[action.type].tone : 'primary'}
                loading={running}
                onConfirm={runAction}
                onCancel={() => setAction(null)}
            />
        </>
    );
}
