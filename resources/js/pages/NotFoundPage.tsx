import { Link } from 'react-router-dom';
import { EmptyState } from '../components/EmptyState';

/**
 * Página no encontrada.
 */
export function NotFoundPage() {
    return (
        <EmptyState title="Página no encontrada">
            <Link to="/welcome" className="text-blue-700 hover:underline">Ir al inicio</Link>
        </EmptyState>
    );
}
