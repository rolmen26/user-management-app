import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { useNavigate } from 'react-router-dom';
import { session } from '../api/client';
import { authApi, meApi } from '../api/endpoints';
import type { MenuOption, Profile } from '../api/types';

// El token se guarda en sessionStorage: se borra al cerrar la pestaña.
const STORAGE_KEY = 'um.token';

type Status = 'loading' | 'authenticated' | 'anonymous';

/**
 * Motivo por el que terminó la sesión.
 */
export type SessionEndReason = 'expired' | 'revoked';

interface AuthContextValue {
    status: Status;
    profile: Profile | null;
    menu: MenuOption[];
    isAdmin: boolean;
    /** Motivo por el que terminó la sesión. */
    sessionEndReason: SessionEndReason | null;
    login: (identifier: string, password: string) => Promise<void>;
    logout: () => Promise<void>;
    refreshProfile: () => Promise<void>;
}

const AuthContext = createContext<AuthContextValue | null>(null);

/**
 * Provee el estado de autenticación a la aplicación.
 */
export function AuthProvider({ children }: { children: ReactNode }) {
    const navigate = useNavigate();
    const [status, setStatus] = useState<Status>('loading');
    const [profile, setProfile] = useState<Profile | null>(null);
    const [menu, setMenu] = useState<MenuOption[]>([]);
    const [sessionEndReason, setSessionEndReason] = useState<SessionEndReason | null>(null);

    const clear = useCallback(() => {
        session.setToken(null);
        sessionStorage.removeItem(STORAGE_KEY);
        setProfile(null);
        setMenu([]);
        setStatus('anonymous');
    }, []);

    const loadSession = useCallback(async () => {
        const [me, options] = await Promise.all([meApi.profile(), meApi.menu()]);
        setProfile(me);
        setMenu(options);
        setStatus('authenticated');
    }, []);

    // Limpia el estado cuando el servidor da por terminada la sesión.
    useEffect(() => {
        session.onEnded((code) => {
            setSessionEndReason(code === 'SESSION_EXPIRED' ? 'expired' : 'revoked');
            clear();
        });

        return () => session.onEnded(null);
    }, [clear]);

    // Restaura la sesión al recargar la página.
    useEffect(() => {
        const stored = sessionStorage.getItem(STORAGE_KEY);

        if (!stored) {
            setStatus('anonymous');

            return;
        }

        session.setToken(stored);
        loadSession().catch(clear);
    }, [clear, loadSession]);

    const login = useCallback(
        async (identifier: string, password: string) => {
            const result = await authApi.login(identifier, password);
            setSessionEndReason(null);
            session.setToken(result.token);
            sessionStorage.setItem(STORAGE_KEY, result.token);
            await loadSession();
        },
        [loadSession],
    );

    const logout = useCallback(async () => {
        try {
            await authApi.logout();
        } finally {
            clear();
            navigate('/login', { replace: true });
        }
    }, [clear, navigate]);

    const refreshProfile = useCallback(async () => {
        setProfile(await meApi.profile());
    }, []);

    const value = useMemo<AuthContextValue>(
        () => ({
            status,
            profile,
            menu,
            isAdmin: profile?.roles.includes('ADMIN') ?? false,
            sessionEndReason,
            login,
            logout,
            refreshProfile,
        }),
        [status, profile, menu, sessionEndReason, login, logout, refreshProfile],
    );

    return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

/**
 * Devuelve el estado y las acciones de autenticación.
 */
export function useAuth(): AuthContextValue {
    const context = useContext(AuthContext);

    if (!context) {
        throw new Error('useAuth debe usarse dentro de AuthProvider');
    }

    return context;
}
