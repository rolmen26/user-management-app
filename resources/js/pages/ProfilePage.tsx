import { useState } from 'react';
import { meApi } from '../api/endpoints';
import type { UserFormValues } from '../api/types';
import { useAuth } from '../auth/AuthContext';
import { Alert } from '../components/Alert';
import { PageHeader } from '../components/PageHeader';
import { Spinner } from '../components/Spinner';
import { UserForm } from '../features/UserForm';

/**
 * Edición de los datos del usuario autenticado.
 */
export function ProfilePage() {
    const { profile, refreshProfile } = useAuth();
    const [saved, setSaved] = useState(false);

    if (!profile) return <Spinner />;

    const handleSubmit = async (values: Partial<UserFormValues>) => {
        setSaved(false);
        await meApi.update(values);
        await refreshProfile();
        setSaved(true);
    };

    return (
        <>
            <PageHeader title="Mi perfil" description={`${profile.username} · ${profile.email}`} />
            {saved && <div className="mb-4"><Alert tone="success">Sus datos fueron actualizados.</Alert></div>}
            <UserForm key={profile.person.names + profile.person.last_names} mode="self" user={profile} submitLabel="Guardar cambios" onSubmit={handleSubmit} />
        </>
    );
}
