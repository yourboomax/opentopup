import { ButtonLink } from '@/components/ui/button';
import { Modal } from '@/components/ui/modal';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';
import { Link } from '@inertiajs/react';
import { ImagePlus, Trash2 } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';

export function PageHeader({
    title,
    description,
    actions,
}: {
    title: string;
    description?: string;
    actions?: ReactNode;
}) {
    return (
        <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 className="text-2xl font-extrabold tracking-tight">{title}</h1>
                {description && <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{description}</p>}
            </div>
            {actions && <div className="flex gap-2">{actions}</div>}
        </div>
    );
}

export function Panel({
    title,
    actions,
    children,
    className,
    padded = true,
}: {
    title?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
    className?: string;
    padded?: boolean;
}) {
    return (
        <section
            className={cn(
                'rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/80 dark:bg-white/[0.03] dark:ring-white/10',
                className,
            )}
        >
            {(title || actions) && (
                <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/5">
                    <h2 className="font-bold">{title}</h2>
                    {actions}
                </div>
            )}
            <div className={cn(padded && 'p-5')}>{children}</div>
        </section>
    );
}

export function Table({ children }: { children: ReactNode }) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-left text-sm [&_tbody_tr]:border-t [&_tbody_tr]:border-slate-100 dark:[&_tbody_tr]:border-white/5 [&_tbody_tr:hover]:bg-slate-50/70 dark:[&_tbody_tr:hover]:bg-white/[0.02] [&_td]:px-5 [&_td]:py-3.5 [&_th]:px-5 [&_th]:py-3 [&_th]:text-xs [&_th]:font-semibold [&_th]:tracking-wide [&_th]:text-slate-500 [&_th]:uppercase dark:[&_th]:text-slate-400">
                {children}
            </table>
        </div>
    );
}

export function EmptyRow({ colSpan, children }: { colSpan: number; children: ReactNode }) {
    return (
        <tr>
            <td colSpan={colSpan} className="py-14! text-center text-sm text-slate-500">
                {children}
            </td>
        </tr>
    );
}

export function Pagination<T>({ page }: { page: Paginated<T> }) {
    const t = useT();

    if (page.last_page <= 1) {
        return null;
    }

    return (
        <div className="flex items-center justify-between gap-4 border-t border-slate-100 px-5 py-3 text-sm dark:border-white/5">
            <span className="text-slate-500">
                {t(':first to :last of :total', { first: page.from ?? 0, last: page.to ?? 0, total: page.total })}
            </span>
            <div className="flex gap-1">
                {page.links.map((link, index) =>
                    link.url ? (
                        <Link
                            key={index}
                            href={link.url}
                            preserveScroll
                            className={cn(
                                'grid h-8 min-w-8 place-items-center rounded-lg px-2 text-xs font-semibold transition',
                                link.active
                                    ? 'bg-brand-500 text-white'
                                    : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10',
                            )}
                        >
                            {link.label.replace('&laquo;', '‹').replace('&raquo;', '›')}
                        </Link>
                    ) : null,
                )}
            </div>
        </div>
    );
}

export function ActiveDot({ active }: { active: boolean }) {
    const t = useT();

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 text-xs font-semibold',
                active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400',
            )}
        >
            <span
                className={cn('size-1.5 rounded-full', active ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600')}
            />
            {active ? t('Active') : t('Hidden')}
        </span>
    );
}

export function CreateButton({ href, children }: { href: string; children: ReactNode }) {
    return (
        <ButtonLink href={href} size="md">
            {children}
        </ButtonLink>
    );
}

/**
 * Picks an image file and previews it before upload. SVG is not offered,
 * the server refuses it anyway.
 */
export function ImageInput({
    label,
    currentUrl,
    onChange,
    onRemove,
    error,
    aspect = 'aspect-[2/3] w-28',
}: {
    label: string;
    currentUrl: string | null;
    onChange: (file: File | null) => void;
    onRemove?: () => void;
    error?: string;
    aspect?: string;
}) {
    const [preview, setPreview] = useState<string | null>(currentUrl);
    const t = useT();

    useEffect(() => setPreview(currentUrl), [currentUrl]);

    return (
        <div>
            <p className="mb-1.5 text-sm font-medium text-slate-700 dark:text-slate-300">{label}</p>
            <div className="flex items-end gap-4">
                <label
                    className={cn(
                        'relative grid cursor-pointer place-items-center overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200 transition hover:ring-brand-400 dark:bg-white/5 dark:ring-white/10',
                        aspect,
                    )}
                >
                    {preview ? (
                        <img src={preview} alt="" className="size-full object-cover" />
                    ) : (
                        <ImagePlus className="size-6 text-slate-400" />
                    )}
                    <input
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        className="sr-only"
                        onChange={(event) => {
                            const file = event.target.files?.[0] ?? null;
                            onChange(file);
                            setPreview(file ? URL.createObjectURL(file) : currentUrl);
                        }}
                    />
                </label>
                <div className="space-y-2 text-xs text-slate-500">
                    <p>{t('PNG, JPG or WebP.')}</p>
                    {preview && onRemove && (
                        <button
                            type="button"
                            onClick={() => {
                                setPreview(null);
                                onChange(null);
                                onRemove();
                            }}
                            className="inline-flex items-center gap-1 font-semibold text-rose-600 hover:underline"
                        >
                            <Trash2 className="size-3.5" />
                            {t('Remove')}
                        </button>
                    )}
                </div>
            </div>
            {error && <p className="mt-1.5 text-xs font-medium text-rose-600">{error}</p>}
        </div>
    );
}

export function ConfirmDelete({
    title,
    description,
    onConfirm,
    children,
}: {
    title: string;
    description: string;
    onConfirm: () => void;
    children: (open: () => void) => ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const t = useT();

    return (
        <>
            {children(() => setOpen(true))}
            <Modal open={open} onClose={() => setOpen(false)} title={title} description={description} size="sm">
                <div className="grid grid-cols-2 gap-3">
                    <Button variant="secondary" onClick={() => setOpen(false)}>
                        {t('Cancel')}
                    </Button>
                    <Button
                        variant="danger"
                        onClick={() => {
                            setOpen(false);
                            onConfirm();
                        }}
                    >
                        {t('Delete')}
                    </Button>
                </div>
            </Modal>
        </>
    );
}

export function IconButton({
    label,
    onClick,
    href,
    danger,
    children,
}: {
    label: string;
    onClick?: () => void;
    href?: string;
    danger?: boolean;
    children: ReactNode;
}) {
    const className = cn(
        'grid size-8 place-items-center rounded-lg text-slate-500 transition',
        danger
            ? 'hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10'
            : 'hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-white/10 dark:hover:text-white',
    );

    if (href) {
        return (
            <Link href={href} className={className} aria-label={label} title={label}>
                {children}
            </Link>
        );
    }

    return (
        <button type="button" onClick={onClick} className={className} aria-label={label} title={label}>
            {children}
        </button>
    );
}
