import { useId, type InputHTMLAttributes } from 'react';

interface FormFieldProps extends InputHTMLAttributes<HTMLInputElement> {
    label: string;
    error?: string;
    hint?: string;
}

/**
 * Campo de formulario con etiqueta, ayuda y error.
 */
export function FormField({ label, error, hint, id, className = '', ...props }: FormFieldProps) {
    const generatedId = useId();
    const inputId = id ?? generatedId;
    const describedBy = [hint && `${inputId}-hint`, error && `${inputId}-error`].filter(Boolean).join(' ') || undefined;

    return (
        <div className={`flex flex-col gap-1 ${className}`}>
            <label htmlFor={inputId} className="text-sm font-medium text-slate-700">
                {label}
                {props.required && <span className="text-red-600" aria-hidden="true"> *</span>}
            </label>
            <input
                id={inputId}
                {...props}
                aria-invalid={error ? true : undefined}
                aria-describedby={describedBy}
                className={`rounded-lg border px-3 py-2 text-sm shadow-sm focus:outline-2 focus:outline-blue-700 ${error ? 'border-red-500' : 'border-slate-300'}`}
            />
            {hint && !error && (
                <p id={`${inputId}-hint`} className="text-xs text-slate-500">
                    {hint}
                </p>
            )}
            {error && (
                <p id={`${inputId}-error`} className="text-xs text-red-700">
                    {error}
                </p>
            )}
        </div>
    );
}
