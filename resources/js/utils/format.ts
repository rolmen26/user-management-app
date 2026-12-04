const dateTime = new Intl.DateTimeFormat('es-EC', { dateStyle: 'medium', timeStyle: 'short' });
const date = new Intl.DateTimeFormat('es-EC', { dateStyle: 'medium', timeZone: 'UTC' });

/**
 * Formatea fecha y hora.
 */
export function formatDateTime(value: string | null | undefined): string {
    return value ? dateTime.format(new Date(value)) : '—';
}

/**
 * Formatea una fecha.
 */
export function formatDate(value: string | null | undefined): string {
    return value ? date.format(new Date(`${value}T00:00:00Z`)) : '—';
}

/**
 * Une nombres y apellidos.
 */
export function fullName(person: { names: string; last_names: string }): string {
    return `${person.names} ${person.last_names}`;
}
