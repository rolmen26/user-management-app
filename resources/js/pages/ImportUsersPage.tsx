import { useState, type FormEvent } from 'react';
import { ApiError } from '../api/client';
import { usersApi } from '../api/endpoints';
import type { ImportReport } from '../api/types';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { PageHeader } from '../components/PageHeader';

const STATUS_LABEL = { created: 'Creado', skipped_duplicate: 'Duplicado (omitido)', error: 'Error' } as const;
const FIELD_LABELS: Record<string, string> = {
    names: 'Nombres',
    last_names: 'Apellidos',
    identification: 'Identificación',
    birth_date: 'Fecha de nacimiento',
    username: 'Usuario',
    row: 'Fila',
};
const STATUS_STYLE = { created: 'text-green-700', skipped_duplicate: 'text-amber-700', error: 'text-red-700' } as const;

/**
 * Carga masiva de usuarios desde un CSV.
 */
export function ImportUsersPage() {
    const [file, setFile] = useState<File | null>(null);
    const [report, setReport] = useState<ImportReport | null>(null);
    const [error, setError] = useState<ApiError | null>(null);
    const [submitting, setSubmitting] = useState(false);

    const handleSubmit = async (event: FormEvent) => {
        event.preventDefault();

        if (!file) {
            setError(new ApiError(422, 'VALIDATION_ERROR', 'Seleccione un archivo CSV.'));

            return;
        }

        setError(null);
        setReport(null);
        setSubmitting(true);

        try {
            setReport(await usersApi.import(file));
        } catch (err) {
            setError(err instanceof ApiError ? err : null);
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <>
            <PageHeader title="Carga masiva" description="Importe usuarios comunes desde un archivo CSV." />

            <section className="mb-6 rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-700">
                <h2 className="mb-2 font-semibold text-slate-900">Formato del archivo</h2>
                <p>Columnas (separadas por coma o punto y coma, con encabezado):</p>
                <code className="mt-2 block overflow-x-auto rounded bg-slate-100 p-2">names,last_names,identification,birth_date,username</code>
                <ul className="mt-3 list-disc pl-5">
                    <li>Máximo 1000 filas y 2 MB. <code>birth_date</code> es opcional (AAAA-MM-DD).</li>
                    <li>Las filas con una identificación que ya tiene cuenta se omiten: reprocesar el archivo no duplica usuarios.</li>
                    <li>No incluya contraseñas: cada usuario la define con “¿Olvidó su contraseña?”.</li>
                </ul>
            </section>

            <form onSubmit={handleSubmit} className="mb-6 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-end">
                <div className="flex flex-1 flex-col gap-1">
                    <label htmlFor="csv-file" className="text-sm font-medium text-slate-700">Archivo CSV</label>
                    <input id="csv-file" type="file" accept=".csv,text/csv" onChange={(e) => setFile(e.target.files?.[0] ?? null)} className="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2" />
                </div>
                <Button type="submit" loading={submitting}>Importar</Button>
            </form>

            {error && <div className="mb-4"><Alert tone="error">{error.fieldError('file') ?? error.message}</Alert></div>}

            {report && (
                <section aria-labelledby="report-title" className="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 id="report-title" className="mb-3 font-semibold">Resultado</h2>
                    <p className="mb-4 text-sm">
                        {report.summary.total} filas · <span className="text-green-700">{report.summary.created} creadas</span> ·{' '}
                        <span className="text-amber-700">{report.summary.skipped_duplicate} duplicadas</span> ·{' '}
                        <span className="text-red-700">{report.summary.errors} con error</span>
                    </p>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <caption className="sr-only">Resultado por fila</caption>
                            <thead className="text-slate-500">
                                <tr>
                                    <th scope="col" className="py-2">Línea</th>
                                    <th scope="col" className="py-2">Identificación</th>
                                    <th scope="col" className="py-2">Resultado</th>
                                    <th scope="col" className="py-2">Detalle</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {report.rows.map((row) => (
                                    <tr key={row.line}>
                                        <td className="py-2">{row.line}</td>
                                        <td className="py-2">{row.identification ?? '—'}</td>
                                        <td className={`py-2 font-medium ${STATUS_STYLE[row.status]}`}>{STATUS_LABEL[row.status]}</td>
                                        <td className="py-2">
                                            {row.errors
                                                ? Object.entries(row.errors).map(([field, messages]) => <div key={field}><strong>{FIELD_LABELS[field] ?? field}:</strong> {messages.join(' ')}</div>)
                                                : row.message ?? '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            )}
        </>
    );
}
