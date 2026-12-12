import { ActiveDot, ConfirmDelete, IconButton, ImageInput, PageHeader, Panel } from '@/components/admin/ui';
import { Button } from '@/components/ui/button';
import { Field, Input, Select, Switch } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import type { Option } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { ImageOff, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';

interface BannerRow {
    id: number;
    title: string;
    subtitle: string | null;
    cta_label: string | null;
    link_url: string | null;
    image_url: string | null;
    theme: string;
    is_active: boolean;
    sort_order: number;
}

export default function BannersIndex({ banners, themes }: { banners: BannerRow[]; themes: Option[] }) {
    const [editing, setEditing] = useState<BannerRow | 'new' | null>(null);
    const t = useT();
    const themeLabels = Object.fromEntries(themes.map((theme) => [theme.value, theme.label]));

    return (
        <>
            <Head title={t('Banners')} />
            <PageHeader
                title={t('Banners')}
                description={t('Slides in the hero slider on the home page.')}
                actions={
                    <Button onClick={() => setEditing('new')}>
                        <Plus className="size-4" />
                        {t('New banner')}
                    </Button>
                }
            />

            <div className="grid gap-4 md:grid-cols-2">
                {banners.map((banner) => (
                    <Panel key={banner.id}>
                        <div className="flex gap-4">
                            <div className="grid h-24 w-16 shrink-0 place-items-center overflow-hidden rounded-lg bg-slate-100 dark:bg-white/5">
                                {banner.image_url ? (
                                    <img src={banner.image_url} alt="" className="size-full object-cover" />
                                ) : (
                                    <ImageOff className="size-5 text-slate-400" />
                                )}
                            </div>
                            <div className="min-w-0 flex-1">
                                <p className="font-semibold">{banner.title}</p>
                                <p className="mt-0.5 line-clamp-2 text-sm text-slate-500">{banner.subtitle}</p>
                                <div className="mt-2 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                    <ActiveDot active={banner.is_active} />
                                    <span className="capitalize">{t(themeLabels[banner.theme] ?? banner.theme)}</span>
                                    {banner.link_url && <span className="font-mono">{banner.link_url}</span>}
                                </div>
                            </div>
                            <div className="flex flex-col gap-1">
                                <IconButton label={t('Edit')} onClick={() => setEditing(banner)}>
                                    <Pencil className="size-4" />
                                </IconButton>
                                <ConfirmDelete
                                    title={t('Delete this banner?')}
                                    description={banner.title}
                                    onConfirm={() =>
                                        router.delete(route('admin.banners.destroy', { banner: banner.id }), {
                                            preserveScroll: true,
                                        })
                                    }
                                >
                                    {(open) => (
                                        <IconButton label={t('Delete')} onClick={open} danger>
                                            <Trash2 className="size-4" />
                                        </IconButton>
                                    )}
                                </ConfirmDelete>
                            </div>
                        </div>
                    </Panel>
                ))}
            </div>

            <BannerModal
                key={editing === 'new' ? 'new' : (editing?.id ?? 'closed')}
                banner={editing === 'new' ? null : editing}
                themes={themes}
                open={editing !== null}
                onClose={() => setEditing(null)}
            />
        </>
    );
}

BannersIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function BannerModal({
    banner,
    themes,
    open,
    onClose,
}: {
    banner: BannerRow | null;
    themes: Option[];
    open: boolean;
    onClose: () => void;
}) {
    const t = useT();
    const form = useForm({
        title: banner?.title ?? '',
        subtitle: banner?.subtitle ?? '',
        cta_label: banner?.cta_label ?? '',
        link_url: banner?.link_url ?? '',
        image: null as File | null,
        remove_image: false,
        theme: banner?.theme ?? themes[0].value,
        is_active: banner?.is_active ?? true,
        sort_order: banner?.sort_order ?? 0,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, forceFormData: true, onSuccess: onClose };

        if (banner) {
            form.transform((data) => ({ ...data, _method: 'put' }));
            form.post(route('admin.banners.update', { banner: banner.id }), options);
        } else {
            form.post(route('admin.banners.store'), options);
        }
    };

    return (
        <Modal open={open} onClose={onClose} title={banner ? t('Edit banner') : t('New banner')} size="lg">
            <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
                <Field label={t('Title')} error={form.errors.title} className="sm:col-span-2">
                    <Input value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} autoFocus />
                </Field>
                <Field label={t('Subtitle')} error={form.errors.subtitle} className="sm:col-span-2">
                    <Input value={form.data.subtitle} onChange={(e) => form.setData('subtitle', e.target.value)} />
                </Field>
                <Field label={t('Button label')} error={form.errors.cta_label}>
                    <Input
                        value={form.data.cta_label}
                        onChange={(e) => form.setData('cta_label', e.target.value)}
                        placeholder={t('Top up now')}
                    />
                </Field>
                <Field
                    label={t('Link')}
                    error={form.errors.link_url}
                    hint={t('A store path like topup/valorant or a full https link.')}
                >
                    <Input
                        value={form.data.link_url}
                        onChange={(e) => form.setData('link_url', e.target.value)}
                        className="font-mono"
                    />
                </Field>
                <Field label={t('Color theme')} error={form.errors.theme}>
                    <Select value={form.data.theme} onChange={(e) => form.setData('theme', e.target.value)}>
                        {themes.map((theme) => (
                            <option key={theme.value} value={theme.value}>
                                {t(theme.label)}
                            </option>
                        ))}
                    </Select>
                </Field>
                <Field label={t('Sort order')} error={form.errors.sort_order}>
                    <Input
                        type="number"
                        min={0}
                        value={form.data.sort_order}
                        onChange={(e) => form.setData('sort_order', Number(e.target.value))}
                    />
                </Field>
                <ImageInput
                    label={t('Artwork')}
                    currentUrl={banner?.image_url ?? null}
                    error={form.errors.image}
                    onChange={(file) => form.setData('image', file)}
                    onRemove={() => form.setData('remove_image', true)}
                />
                <div className="self-end pb-2">
                    <Switch
                        checked={form.data.is_active}
                        onChange={(value) => form.setData('is_active', value)}
                        label={t('Active')}
                    />
                </div>
                <div className="flex justify-end gap-3 sm:col-span-2">
                    <Button type="button" variant="secondary" onClick={onClose}>
                        {t('Cancel')}
                    </Button>
                    <Button type="submit" loading={form.processing}>
                        {t('Save banner')}
                    </Button>
                </div>
            </form>
        </Modal>
    );
}
