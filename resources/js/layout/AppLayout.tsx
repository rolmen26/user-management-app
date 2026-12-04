import { useState } from 'react';
import { NavLink, Outlet } from 'react-router-dom';
import { useAuth } from '../auth/AuthContext';
import { Button } from '../components/Button';
import { fullName } from '../utils/format';

/**
 * Estructura de las páginas autenticadas, con el menú cargado desde la API.
 */
export function AppLayout() {
    const { profile, menu, logout } = useAuth();
    const [menuOpen, setMenuOpen] = useState(false);
    const [loggingOut, setLoggingOut] = useState(false);

    const handleLogout = async () => {
        setLoggingOut(true);
        await logout();
    };

    return (
        <div className="min-h-screen md:grid md:grid-cols-[16rem_1fr]">
            <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">
                Saltar al contenido
            </a>

            <header className="flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 md:hidden">
                <span className="font-semibold text-blue-800">Gestión de usuarios</span>
                <Button variant="secondary" onClick={() => setMenuOpen((open) => !open)} aria-expanded={menuOpen} aria-controls="main-nav">
                    Menú
                </Button>
            </header>

            <aside
                id="main-nav"
                className={`${menuOpen ? 'block' : 'hidden'} border-b border-slate-200 bg-white md:sticky md:top-0 md:block md:h-screen md:border-b-0 md:border-r`}
            >
                <div className="hidden px-6 py-5 md:block">
                    <span className="text-lg font-semibold text-blue-800">Gestión de usuarios</span>
                </div>
                <nav aria-label="Menú principal" className="px-3 py-2">
                    <ul className="flex flex-col gap-1">
                        {menu.map((option) => (
                            <li key={option.path}>
                                <NavLink
                                    to={option.path}
                                    end
                                    onClick={() => setMenuOpen(false)}
                                    className={({ isActive }) =>
                                        `block rounded-lg px-3 py-2 text-sm font-medium ${isActive ? 'bg-blue-50 text-blue-800' : 'text-slate-700 hover:bg-slate-100'}`
                                    }
                                >
                                    {option.name}
                                </NavLink>
                            </li>
                        ))}
                    </ul>
                </nav>
                {profile && (
                    <div className="border-t border-slate-200 px-6 py-4 text-sm md:absolute md:bottom-0 md:w-64">
                        <p className="font-medium">{fullName(profile.person)}</p>
                        <p className="truncate text-slate-500">{profile.email}</p>
                        <Button variant="secondary" className="mt-3 w-full" onClick={handleLogout} loading={loggingOut}>
                            Cerrar sesión
                        </Button>
                    </div>
                )}
            </aside>

            <main id="main" className="mx-auto w-full max-w-6xl px-4 py-6 md:px-8 md:py-8">
                <Outlet />
            </main>
        </div>
    );
}
