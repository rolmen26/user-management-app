import { useNavigate, useParams } from 'react-router-dom';
import { usersApi } from '../api/endpoints';
import type { UserFormValues } from '../api/types';
import { Alert } from '../components/Alert';
import { PageHeader } from '../components/PageHeader';
import { Spinner } from '../components/Spinner';
import { UserForm } from '../features/UserForm';
import { useAsync } from '../hooks/useAsync';

/**
 * Alta de un usuario.
 */
export function UserCreatePage() {
    const navigate = useNavigate();

    const handleSubmit = async (values: Partial<UserFormValues>) => {
        const user = await usersApi.create(values as UserFormValues);
        navigate('/users', { replace: true, state: { notice: `Usuario ${user.username} creado con el correo ${user.email}.` } });
    };

    return (
        <>
            <PageHeader title="Nuevo usuario" description="Crea la persona y su cuenta de usuario común." />
            <UserForm mode="create" submitLabel="Crear usuario" onSubmit={handleSubmit} onCancel={() => navigate('/users')} />
        </>
    );
}

/**
 * Edición de un usuario.
 */
export function UserEditPage() {
    const navigate = useNavigate();
    const id = Number(useParams().id);
    const { data: user, error, loading } = useAsync(() => usersApi.get(id), [id]);

    const handleSubmit = async (values: Partial<UserFormValues>) => {
        const user = await usersApi.update(id, values);
        navigate('/users', { replace: true, state: { notice: `Los datos de ${user.username} fueron actualizados.` } });
    };

    if (loading) return <Spinner />;
    if (error || !user) return <Alert tone="error">{error?.message ?? 'El usuario no existe.'}</Alert>;

    return (
        <>
            <PageHeader title="Editar usuario" description={`${user.username} · ${user.email}`} />
            {user.roles.includes('ADMIN') ? (
                <Alert tone="warning">No se puede modificar a otro administrador.</Alert>
            ) : (
                <UserForm mode="admin" user={user} submitLabel="Guardar cambios" onSubmit={handleSubmit} onCancel={() => navigate('/users')} />
            )}
        </>
    );
}
