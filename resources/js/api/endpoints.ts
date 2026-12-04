import { request } from './client';
import type {
    DashboardMetrics,
    ImportReport,
    LoginResult,
    MenuOption,
    Paginated,
    Profile,
    User,
    UserFormValues,
    UserListParams,
} from './types';

type Data<T> = { data: T };

const unwrap = <T,>(promise: Promise<Data<T>>) => promise.then((response) => response.data);

function query(params: object): string {
    const search = new URLSearchParams();

    Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
            search.set(key, String(value));
        }
    });

    const result = search.toString();

    return result ? `?${result}` : '';
}

/**
 * Endpoints de autenticación.
 */
export const authApi = {
    login: (identifier: string, password: string) =>
        unwrap(request<Data<LoginResult>>('POST', '/auth/login', { identifier, password })),
    logout: () => request<void>('POST', '/auth/logout'),
    forgotPassword: (email: string) =>
        unwrap(request<Data<{ message: string }>>('POST', '/auth/password/forgot', { email })),
    resetPassword: (token: string, password: string, password_confirmation: string) =>
        unwrap(request<Data<{ message: string }>>('POST', '/auth/password/reset', { token, password, password_confirmation })),
};

/**
 * Endpoints del usuario autenticado.
 */
export const meApi = {
    profile: () => unwrap(request<Data<Profile>>('GET', '/me')),
    update: (values: Partial<UserFormValues>) => unwrap(request<Data<Profile>>('PATCH', '/me', values)),
    menu: () => unwrap(request<Data<MenuOption[]>>('GET', '/me/menu')),
};

/**
 * Endpoints de gestión de usuarios.
 */
export const usersApi = {
    list: (params: UserListParams) => request<Paginated<User>>('GET', `/users${query(params)}`),
    get: (id: number) => unwrap(request<Data<User>>('GET', `/users/${id}`)),
    create: (values: UserFormValues) => unwrap(request<Data<User>>('POST', '/users', values)),
    update: (id: number, values: Partial<UserFormValues>) => unwrap(request<Data<User>>('PATCH', `/users/${id}`, values)),
    remove: (id: number) => request<void>('DELETE', `/users/${id}`),
    unblock: (id: number) => unwrap(request<Data<{ message: string }>>('POST', `/users/${id}/unblock`)),
    revokeSessions: (id: number) => unwrap(request<Data<{ revoked_sessions: number }>>('POST', `/users/${id}/sessions/revoke`)),
    import: (file: File) => {
        const form = new FormData();
        form.append('file', file);

        return unwrap(request<Data<ImportReport>>('POST', '/users/import', form));
    },
};

/**
 * Endpoint de indicadores del dashboard.
 */
export const dashboardApi = {
    metrics: () => unwrap(request<Data<DashboardMetrics>>('GET', '/dashboard/metrics')),
};
