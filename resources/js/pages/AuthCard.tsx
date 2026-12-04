import type { ReactNode } from 'react';

/**
 * Tarjeta de las pantallas de autenticación.
 */
export function AuthCard({ title, children }: { title: string; children: ReactNode }) {
    return (
        <main className="flex min-h-screen items-center justify-center px-4 py-10">
            <section className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" aria-labelledby="auth-title">
                <p className="text-sm font-semibold text-blue-800">Gestión de usuarios</p>
                <h1 id="auth-title" className="mt-1 mb-6 text-2xl font-semibold">
                    {title}
                </h1>
                {children}
            </section>
        </main>
    );
}
