import { ActiveDot, ConfirmDelete, IconButton, PageHeader, Panel, Table } from '@/components/admin/ui';
import { CategoryIcon } from '@/components/store/icons';
import { Button } from '@/components/ui/button';
import { Field, Input, Switch } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { cn } from '@/lib/utils';
import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';

interface CategoryRow {
    id: number;
    name: string;
    slug: string;
    icon: string;
    description: string | null;
    sort_order: number;
    is_active: boolean;
    products_count: number;
}

export default function CategoriesIndex({ categories, icons }: { categories: CategoryRow[]; icons: string[] }) {
    const [editing, setEditing] = useState<CategoryRow | 'new' | null>(null);
    const t = useT();

    return (
        <>
            <Head title={t('Categories')} />
            <PageHeader
                title={t('Categories')}
                description={t('Tabs on the home page. Order them with the sort number.')}
                actions={
                    <Button onClick={() => setEditing('new')}>
                        <Plus className="size-4" />
                        {t('New category')}
                    </Button>
                }
            />

            <Panel padded={false}>
                <Table>
                    <thead>
                        <tr>
                            <th>{t('Category')}</th>
                            <th>Slug</th>
                            <th>{t('Products')}</th>
                            <th>{t('Sort')}</th>
                            <th>{t('Status')}</th>
                            <th className="w-24" />
                        </tr>
                    </thead>
                    <tbody>
                        {categories.map((category) => (
                            <tr key={category.id}>
                                <td>
                                    <div className="flex items-center gap-3">
                                        <span className="grid size-9 place-items-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                                            <CategoryIcon name={category.icon} className="size-4" />
                                        </span>
                                        <div>
                                            <p className="font-semibold">{category.name}</p>
                                            <p className="text-xs text-slate-500">{category.description}</p>
                                        </div>
                                    </div>
                                </td>
                                <td className="font-mono text-xs text-slate-500">{category.slug}</td>
                                <td className="tabular-nums">{category.products_count}</td>
                                <td className="tabular-nums">{category.sort_order}</td>
                                <td>
                                    <ActiveDot active={category.is_active} />
                                </td>
                                <td>
                                    <div className="flex justify-end gap-1">
                                        <IconButton label={t('Edit')} onClick={() => setEditing(category)}>
                                            <Pencil className="size-4" />
                                        </IconButton>
                                        <ConfirmDelete
                                            title={t('Delete :name?', { name: category.name })}
                                            description={t('Only empty categories can be deleted.')}
                                            onConfirm={() =>
                                                router.delete(
                                                    route('admin.categories.destroy', { category: category.id }),
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            {(open) => (
                                                <IconButton label={t('Delete')} onClick={open} danger>
                                                    <Trash2 className="size-4" />
                                                </IconButton>
                                            )}
                                        </ConfirmDelete>
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </Table>
            </Panel>

            <CategoryModal
                key={editing === 'new' ? 'new' : (editing?.id ?? 'closed')}
                category={editing === 'new' ? null : editing}
                icons={icons}
                open={editing !== null}
                onClose={() => setEditing(null)}
            />
        </>
    );
}

CategoriesIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function CategoryModal({
    category,
    icons,
    open,
    onClose,
}: {
    category: CategoryRow | null;
    icons: string[];
    open: boolean;
    onClose: () => void;
}) {
    const t = useT();
    const form = useForm({
        name: category?.name ?? '',
        slug: category?.slug ?? '',
        icon: category?.icon ?? icons[0],
        description: category?.description ?? '',
        sort_order: category?.sort_order ?? 0,
        is_active: category?.is_active ?? true,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (category) {
            form.put(route('admin.categories.update', { category: category.id }), options);
        } else {
            form.post(route('admin.categories.store'), options);
        }
    };

    return (
        <Modal open={open} onClose={onClose} title={category ? t('Edit category') : t('New category')}>
            <form onSubmit={submit} className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label={t('Name')} error={form.errors.name}>
                        <Input
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            autoFocus
                        />
                    </Field>
                    <Field label="Slug" error={form.errors.slug}>
                        <Input
                            value={form.data.slug}
                            onChange={(e) => form.setData('slug', e.target.value)}
                            placeholder={t('from the name')}
                        />
                    </Field>
                </div>
                <Field label={t('Icon')} error={form.errors.icon}>
                    <div className="grid grid-cols-7 gap-2">
                        {icons.map((icon) => (
                            <button
                                key={icon}
                                type="button"
                                onClick={() => form.setData('icon', icon)}
                                className={cn(
                                    'grid aspect-square place-items-center rounded-xl ring-1 transition',
                                    form.data.icon === icon
                                        ? 'bg-brand-50 text-brand-600 ring-2 ring-brand-500 dark:bg-brand-500/15'
                                        : 'ring-slate-200 hover:ring-brand-300 dark:ring-white/10',
                                )}
                                aria-label={icon}
                            >
                                <CategoryIcon name={icon} className="size-5" />
                            </button>
                        ))}
                    </div>
                </Field>
                <Field label={t('Description')} error={form.errors.description}>
                    <Input
                        value={form.data.description}
                        onChange={(e) => form.setData('description', e.target.value)}
                        maxLength={255}
                    />
                </Field>
                <div className="grid items-end gap-4 sm:grid-cols-2">
                    <Field label={t('Sort order')} error={form.errors.sort_order}>
                        <Input
                            type="number"
                            min={0}
                            value={form.data.sort_order}
                            onChange={(e) => form.setData('sort_order', Number(e.target.value))}
                        />
                    </Field>
                    <div className="pb-2.5">
                        <Switch
                            checked={form.data.is_active}
                            onChange={(value) => form.setData('is_active', value)}
                            label={t('Active')}
                        />
                    </div>
                </div>
                <div className="flex justify-end gap-3 pt-2">
                    <Button type="button" variant="secondary" onClick={onClose}>
                        {t('Cancel')}
                    </Button>
                    <Button type="submit" loading={form.processing}>
                        {t('Save')}
                    </Button>
                </div>
            </form>
        </Modal>
    );
}
