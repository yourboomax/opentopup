import { useT } from '@/lib/i18n';
import { useShared } from '@/lib/utils';
import { AnimatePresence, motion } from 'framer-motion';
import { CircleAlert, CircleCheck, X } from 'lucide-react';
import { useEffect, useState } from 'react';

interface Toast {
    id: number;
    kind: 'success' | 'error';
    message: string;
}

/**
 * Shows session flash messages (->with('success', ...)) as toasts. Admin
 * controllers flash plain English, so messages go through t() here; ones
 * already passed through __() on the server have no key and show as is.
 */
export function FlashToast() {
    const { flash } = useShared();
    const t = useT();
    const [toasts, setToasts] = useState<Toast[]>([]);

    useEffect(() => {
        const incoming: Toast[] = [];

        if (flash?.success) {
            incoming.push({ id: Date.now(), kind: 'success', message: flash.success });
        }

        if (flash?.error) {
            incoming.push({ id: Date.now() + 1, kind: 'error', message: flash.error });
        }

        if (incoming.length === 0) {
            return;
        }

        setToasts((current) => [...current, ...incoming]);

        // Not cleared on the next flash, every toast leaves on its own clock.
        window.setTimeout(() => setToasts((current) => current.filter((toast) => !incoming.includes(toast))), 4500);
    }, [flash]);

    return (
        <div className="pointer-events-none fixed inset-x-0 bottom-4 z-[60] flex flex-col items-center gap-2 px-4 sm:top-20 sm:bottom-auto sm:items-end sm:pr-6">
            <AnimatePresence>
                {toasts.map((toast) => (
                    <motion.div
                        key={toast.id}
                        layout
                        initial={{ opacity: 0, y: 20, scale: 0.95 }}
                        animate={{ opacity: 1, y: 0, scale: 1 }}
                        exit={{ opacity: 0, x: 40 }}
                        className="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl bg-white p-4 shadow-2xl ring-1 ring-slate-200 dark:bg-ink-800 dark:ring-white/10"
                        role="status"
                    >
                        {toast.kind === 'success' ? (
                            <CircleCheck className="size-5 shrink-0 text-emerald-500" />
                        ) : (
                            <CircleAlert className="size-5 shrink-0 text-rose-500" />
                        )}
                        <p className="flex-1 text-sm font-medium">{t(toast.message)}</p>
                        <button
                            type="button"
                            aria-label={t('Dismiss')}
                            onClick={() => setToasts((current) => current.filter((item) => item.id !== toast.id))}
                            className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                        >
                            <X className="size-4" />
                        </button>
                    </motion.div>
                ))}
            </AnimatePresence>
        </div>
    );
}
