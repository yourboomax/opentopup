import { cn } from '@/lib/utils';
import { AnimatePresence, motion } from 'framer-motion';
import type { InputHTMLAttributes, ReactNode, SelectHTMLAttributes, TextareaHTMLAttributes } from 'react';

const control =
    'w-full rounded-xl border-0 bg-white px-3.5 text-sm text-slate-900 ring-1 ring-slate-200 transition placeholder:text-slate-400 focus:ring-2 focus:ring-brand-500 focus:outline-none disabled:opacity-60 dark:bg-white/5 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:ring-brand-400';

const invalidControl = 'ring-rose-400 dark:ring-rose-500/70';

interface FieldProps {
    label?: ReactNode;
    htmlFor?: string;
    error?: string;
    hint?: ReactNode;
    className?: string;
    children: ReactNode;
}

export function Field({ label, htmlFor, error, hint, className, children }: FieldProps) {
    return (
        <div className={cn('space-y-1.5', className)}>
            {label && (
                <label htmlFor={htmlFor} className="block text-sm font-medium text-slate-700 dark:text-slate-300">
                    {label}
                </label>
            )}
            {children}
            <AnimatePresence initial={false}>
                {error && (
                    <motion.p
                        initial={{ opacity: 0, y: -4 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0 }}
                        className="text-xs font-medium text-rose-600 dark:text-rose-400"
                        role="alert"
                    >
                        {error}
                    </motion.p>
                )}
            </AnimatePresence>
            {hint && !error && <p className="text-xs text-slate-500 dark:text-slate-400">{hint}</p>}
        </div>
    );
}

interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
    invalid?: boolean;
}

export function Input({ className, invalid, ...props }: InputProps) {
    return <input className={cn(control, 'h-11', invalid && invalidControl, className)} {...props} />;
}

interface TextareaProps extends TextareaHTMLAttributes<HTMLTextAreaElement> {
    invalid?: boolean;
}

export function Textarea({ className, invalid, ...props }: TextareaProps) {
    return <textarea className={cn(control, 'min-h-24 py-2.5', invalid && invalidControl, className)} {...props} />;
}

interface SelectProps extends SelectHTMLAttributes<HTMLSelectElement> {
    invalid?: boolean;
}

export function Select({ className, invalid, children, ...props }: SelectProps) {
    return (
        <select className={cn(control, 'h-11 pr-9', invalid && invalidControl, className)} {...props}>
            {children}
        </select>
    );
}

interface SwitchProps {
    checked: boolean;
    onChange: (checked: boolean) => void;
    label: ReactNode;
    description?: ReactNode;
}

export function Switch({ checked, onChange, label, description }: SwitchProps) {
    return (
        <label className="flex cursor-pointer items-start justify-between gap-4">
            <span>
                <span className="block text-sm font-medium text-slate-800 dark:text-slate-200">{label}</span>
                {description && <span className="block text-xs text-slate-500 dark:text-slate-400">{description}</span>}
            </span>
            <button
                type="button"
                role="switch"
                aria-checked={checked}
                onClick={() => onChange(!checked)}
                className={cn(
                    'relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition',
                    checked ? 'bg-brand-500' : 'bg-slate-300 dark:bg-white/15',
                )}
            >
                <motion.span
                    layout
                    transition={{ type: 'spring', stiffness: 600, damping: 32 }}
                    className={cn('size-5 rounded-full bg-white shadow', checked ? 'ml-5.5' : 'ml-0.5')}
                />
            </button>
        </label>
    );
}
