import { cn } from '@/lib/utils';
import { AnimatePresence, motion } from 'framer-motion';
import { X } from 'lucide-react';
import { useEffect, type ReactNode } from 'react';
import { createPortal } from 'react-dom';
import { useT } from '@/lib/i18n';

interface ModalProps {
    open: boolean;
    onClose: () => void;
    title?: ReactNode;
    description?: ReactNode;
    children: ReactNode;
    size?: 'sm' | 'md' | 'lg';
    position?: 'center' | 'top';
}

export function Modal({ open, onClose, title, description, children, size = 'md', position = 'center' }: ModalProps) {
    const t = useT();
    useEffect(() => {
        if (!open) {
            return;
        }

        const onKey = (event: KeyboardEvent) => event.key === 'Escape' && onClose();
        document.addEventListener('keydown', onKey);
        document.body.style.overflow = 'hidden';

        return () => {
            document.removeEventListener('keydown', onKey);
            document.body.style.overflow = '';
        };
    }, [open, onClose]);

    return createPortal(
        <AnimatePresence>
            {open && (
                <div
                    className={cn(
                        'fixed inset-0 z-50 flex justify-center overflow-y-auto p-4',
                        position === 'center' ? 'items-end sm:items-center' : 'items-start pt-[10vh]',
                    )}
                >
                    <motion.div
                        className="fixed inset-0 bg-slate-950/50 backdrop-blur-sm"
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0 }}
                        onClick={onClose}
                    />
                    <motion.div
                        role="dialog"
                        aria-modal="true"
                        initial={{ opacity: 0, y: 24, scale: 0.97 }}
                        animate={{ opacity: 1, y: 0, scale: 1 }}
                        exit={{ opacity: 0, y: 16, scale: 0.98 }}
                        transition={{ type: 'spring', stiffness: 420, damping: 34 }}
                        className={cn(
                            'relative w-full rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-slate-200 dark:bg-ink-900 dark:ring-white/10',
                            size === 'sm' && 'max-w-md',
                            size === 'md' && 'max-w-lg',
                            size === 'lg' && 'max-w-2xl',
                        )}
                    >
                        <button
                            type="button"
                            onClick={onClose}
                            className="absolute top-4 right-4 rounded-full p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10 dark:hover:text-white"
                            aria-label={t('Close')}
                        >
                            <X className="size-5" />
                        </button>
                        {title && <h2 className="pr-8 text-lg font-bold tracking-tight">{title}</h2>}
                        {description && (
                            <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{description}</p>
                        )}
                        <div className={title ? 'mt-5' : undefined}>{children}</div>
                    </motion.div>
                </div>
            )}
        </AnimatePresence>,
        document.body,
    );
}
