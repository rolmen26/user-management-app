import { useEffect, useRef } from 'react';
import { Button } from './Button';

interface ConfirmDialogProps {
    open: boolean;
    title: string;
    message: string;
    confirmLabel?: string;
    tone?: 'primary' | 'danger';
    loading?: boolean;
    onConfirm: () => void;
    onCancel: () => void;
}

/**
 * Diálogo modal de confirmación.
 */
export function ConfirmDialog({ open, title, message, confirmLabel = 'Confirmar', tone = 'primary', loading = false, onConfirm, onCancel }: ConfirmDialogProps) {
    const ref = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const dialog = ref.current;

        if (open && dialog && !dialog.open) {
            dialog.showModal();
        } else if (!open && dialog?.open) {
            dialog.close();
        }
    }, [open]);

    return (
        <dialog ref={ref} onCancel={onCancel} aria-labelledby="confirm-title" className="m-auto w-full max-w-md rounded-xl p-6 shadow-xl backdrop:bg-slate-900/40">
            <h2 id="confirm-title" className="text-lg font-semibold">
                {title}
            </h2>
            <p className="mt-2 text-sm text-slate-600">{message}</p>
            <div className="mt-6 flex justify-end gap-2">
                <Button variant="secondary" onClick={onCancel} disabled={loading}>
                    Cancelar
                </Button>
                <Button variant={tone} onClick={onConfirm} loading={loading}>
                    {confirmLabel}
                </Button>
            </div>
        </dialog>
    );
}
