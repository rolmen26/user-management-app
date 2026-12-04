import { useId, type SelectHTMLAttributes } from 'react';

interface SelectFieldProps extends SelectHTMLAttributes<HTMLSelectElement> {
    label: string;
    options: { value: string; label: string }[];
}

/**
 * Lista desplegable con etiqueta.
 */
export function SelectField({ label, options, id, className = '', ...props }: SelectFieldProps) {
    const generatedId = useId();
    const selectId = id ?? generatedId;

    return (
        <div className={`flex flex-col gap-1 ${className}`}>
            <label htmlFor={selectId} className="text-sm font-medium text-slate-700">
                {label}
            </label>
            <select id={selectId} {...props} className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:outline-2 focus:outline-blue-700">
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </div>
    );
}
