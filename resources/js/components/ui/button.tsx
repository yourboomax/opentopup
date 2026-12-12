import { cn } from '@/lib/utils';
import { Link, type InertiaLinkProps } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import type { ButtonHTMLAttributes } from 'react';

type Variant = 'primary' | 'secondary' | 'ghost' | 'danger';
type Size = 'sm' | 'md' | 'lg';

export function buttonClass(variant: Variant = 'primary', size: Size = 'md', className?: string): string {
    return cn(
        'inline-flex items-center justify-center gap-2 rounded-xl font-semibold whitespace-nowrap transition duration-200 focus-visible:ring-2 focus-visible:ring-brand-400 focus-visible:ring-offset-2 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50 dark:focus-visible:ring-offset-ink-950',
        size === 'sm' && 'h-9 px-3 text-sm',
        size === 'md' && 'h-11 px-4 text-sm',
        size === 'lg' && 'h-13 px-6 text-base',
        variant === 'primary' &&
            'bg-gradient-to-r from-brand-500 to-brand-600 text-white shadow-lg shadow-brand-500/25 hover:from-brand-600 hover:to-brand-700 hover:shadow-brand-500/35 active:scale-[0.98]',
        variant === 'secondary' &&
            'bg-white text-slate-800 ring-1 ring-slate-200 hover:bg-slate-50 hover:ring-slate-300 dark:bg-white/5 dark:text-slate-100 dark:ring-white/10 dark:hover:bg-white/10',
        variant === 'ghost' &&
            'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white',
        variant === 'danger' && 'bg-rose-600 text-white shadow-lg shadow-rose-600/20 hover:bg-rose-700',
        className,
    );
}

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    variant?: Variant;
    size?: Size;
    loading?: boolean;
}

export function Button({ variant, size, loading, className, children, disabled, ...props }: ButtonProps) {
    return (
        <button className={buttonClass(variant, size, className)} disabled={disabled || loading} {...props}>
            {loading && <LoaderCircle className="size-4 animate-spin" />}
            {children}
        </button>
    );
}

interface ButtonLinkProps extends Omit<InertiaLinkProps, 'size'> {
    variant?: Variant;
    size?: Size;
}

export function ButtonLink({ variant, size, className, ...props }: ButtonLinkProps) {
    return <Link className={buttonClass(variant, size, className as string)} {...props} />;
}
