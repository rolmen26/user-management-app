/**
 * Tipos de las solicitudes y respuestas de la API.
 */

export type UserStatus = 'ACTIVE' | 'INACTIVE' | 'BLOCKED';
export type RoleName = 'ADMIN' | 'USER';

export interface Person {
    id: number;
    names: string;
    last_names: string;
    identification: string;
    birth_date: string | null;
}

export interface User {
    id: number;
    username: string;
    email: string;
    status: UserStatus;
    roles: RoleName[];
    failed_attempts: number;
    has_active_session: boolean;
    last_login_at: string | null;
    created_at: string;
    person: Person;
}

export interface Activity {
    last_session: {
        started_at: string;
        ended_at: string | null;
        end_reason: string | null;
        ip_address: string | null;
    } | null;
    failed_attempts: {
        since_last_session: number;
        total: number;
        recent: { occurred_at: string; ip_address: string | null }[];
    };
}

export interface Profile extends User {
    activity: Activity;
}

export interface MenuOption {
    name: string;
    path: string;
    icon: string | null;
}

export interface PageMeta {
    total: number;
    page: number;
    per_page: number;
    last_page: number;
}

export interface Paginated<T> {
    data: T[];
    meta: PageMeta;
}

export interface LoginResult {
    token: string;
    token_type: 'Bearer';
    expires_at: string;
}

export interface DashboardMetrics {
    accounts: { total: number; active: number; inactive: number; blocked: number };
    sessions: { active: number; logins_today: number };
    failed_attempts: { today: number; last_7_days: number; accounts_locked_last_7_days: number };
    daily_logins: { day: string; successful: number; failed: number }[];
}

export interface ImportRowResult {
    line: number;
    identification: string | null;
    status: 'created' | 'skipped_duplicate' | 'error';
    user_id?: number;
    message?: string;
    errors?: Record<string, string[]>;
}

export interface ImportReport {
    summary: { total: number; created: number; skipped_duplicate: number; errors: number };
    rows: ImportRowResult[];
}

export interface UserListParams {
    search?: string;
    status?: UserStatus | '';
    role?: RoleName | '';
    sort?: string;
    direction?: 'asc' | 'desc';
    page?: number;
    per_page?: number;
}

export type UserFormValues = {
    names: string;
    last_names: string;
    identification: string;
    birth_date: string;
    username: string;
    status?: 'ACTIVE' | 'INACTIVE';
    password?: string;
    password_confirmation?: string;
    current_password?: string;
};
