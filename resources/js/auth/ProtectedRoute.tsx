import { Navigate, Outlet, useLocation } from 'react-router-dom';
import { Spinner } from '../components/Spinner';
import { useAuth } from './AuthContext';

/**
 * Permite el acceso solo a usuarios autenticados (y, si se indica, administradores).
 */
export function ProtectedRoute({ adminOnly = false }: { adminOnly?: boolean }) {
    const { status, isAdmin, sessionEndReason } = useAuth();
    const location = useLocation();

    if (status === 'loading') {
        return <Spinner label="Cargando sesión..." fullPage />;
    }

    if (status === 'anonymous') {
        const query = sessionEndReason ? `?reason=${sessionEndReason}` : '';

        return <Navigate to={`/login${query}`} replace state={{ from: location.pathname }} />;
    }

    if (adminOnly && !isAdmin) {
        return <Navigate to="/welcome" replace />;
    }

    return <Outlet />;
}

/**
 * Permite el acceso solo a usuarios sin sesión.
 */
export function GuestRoute() {
    const { status } = useAuth();

    if (status === 'loading') {
        return <Spinner label="Cargando..." fullPage />;
    }

    return status === 'authenticated' ? <Navigate to="/welcome" replace /> : <Outlet />;
}
