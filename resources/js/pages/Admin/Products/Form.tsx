import { ActiveDot, ConfirmDelete, IconButton, ImageInput, PageHeader, Panel, Table } from '@/components/admin/ui';
import { Button, ButtonLink } from '@/components/ui/button';
import { Field, Input, Select, Switch, Textarea } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { rupiah } from '@/lib/utils';
import type { Option } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Pencil, Plus, Trash2, Zap } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';

interface DenominationRow {
    id: number;
    name: string;
    group_name: string | null;
    sku: string | null;
    price: number;
    original_price: number | null;
    cost_price: number | null;
    flash_price: number | null;
    flash_starts_at: string | null;
    flash_ends_at: string | null;
    flash_stock: number | null;
    flash_sold: number;
    is_active: boolean;
    sort_order: number;
}

interface ProductData {
    id: number;
    category_id: number;
    name: string;
    slug: string;
    publisher: string | null;
    description: string | null;
    image_url: string | null;
    accent_color: string | null;
    account_fields: string;
    provider: string | null;
    is_popular: boolean;
    is_active: boolean;
    sort_order: number;
    denominations: DenominationRow[];
}

interface Props {
    product?: ProductData;
    categories: { id: number; name: string }[];
    fieldSets: Option[];
    providers: Option[];
    defaultProvider: string;
}

export default function ProductForm({ product, categories, fieldSets, providers, defaultProvider }: Props) {
    const t = useT();
    const form = useForm({
        category_id: product?.category_id ?? categories[0]?.id ?? '',
        name: product?.name ?? '',
        slug: product?.slug ?? '',
        publisher: product?.publisher ?? '',
        description: product?.description ?? '',
        image: null as File | null,
        remove_image: false,
        accent_color: product?.accent_color ?? '#2563eb',
        account_fields: product?.account_fields ?? fieldSets[0]?.value ?? '',
        provider: product?.provider ?? '',
        is_popular: product?.is_popular ?? false,
        is_active: product?.is_active ?? true,
        sort_order: product?.sort_order ?? 0,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (product) {
            // Files only travel in multipart POST, Laravel reads _method as PUT.
            form.transform((data) => ({ ...data, _method: 'put' }));
            form.post(route('admin.products.update', { product: product.id }), {
                forceFormData: true,
                preserveScroll: true,
            });
        } else {
            form.post(route('admin.products.store'), { forceFormData: true });
        }
    };

    return (
        <>
            <Head title={product ? product.name : t('New product')} />
            <PageHeader
                title={product ? product.name : t('New product')}
                description={
                    product
                        ? t('Edit details and the items buyers can pick.')
                        : t('Save the product first, then add its items.')
                }
                actions={
                    <ButtonLink href={route('admin.products.index')} variant="secondary">
                        <ArrowLeft className="size-4" />
                        {t('Products')}
                    </ButtonLink>
                }
            />

            <form onSubmit={submit} className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                <Panel title={t('Details')}>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label={t('Name')} error={form.errors.name}>
                            <Input
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                invalid={!!form.errors.name}
                            />
                        </Field>
                        <Field
                            label={t('URL slug')}
                            error={form.errors.slug}
                            hint={t('Leave empty to build it from the name.')}
                        >
                            <Input
                                value={form.data.slug}
                                onChange={(e) => form.setData('slug', e.target.value)}
                                placeholder="mobile-legends"
                            />
                        </Field>
                        <Field label={t('Category')} error={form.errors.category_id}>
                            <Select
                                value={form.data.category_id}
                                onChange={(e) => form.setData('category_id', Number(e.target.value))}
                            >
                                {categories.map((category) => (
                                    <option key={category.id} value={category.id}>
                                        {category.name}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field label={t('Publisher')} error={form.errors.publisher}>
                            <Input
                                value={form.data.publisher}
                                onChange={(e) => form.setData('publisher', e.target.value)}
                                placeholder="Moonton"
                            />
                        </Field>
                        <Field
                            label={t('Buyer enters')}
                            error={form.errors.account_fields}
                            hint={t('Decides the fields and their validation on the product page.')}
                        >
                            <Select
                                value={form.data.account_fields}
                                onChange={(e) => form.setData('account_fields', e.target.value)}
                            >
                                {fieldSets.map((set) => (
                                    <option key={set.value} value={set.value}>
                                        {t(set.label)}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field label={t('Fulfillment provider')} error={form.errors.provider}>
                            <Select
                                value={form.data.provider}
                                onChange={(e) => form.setData('provider', e.target.value)}
                            >
                                <option value="">
                                    {t('Store default (:provider)', { provider: defaultProvider })}
                                </option>
                                {providers.map((provider) => (
                                    <option key={provider.value} value={provider.value}>
                                        {t(provider.label)}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field
                            label={t('Help text')}
                            error={form.errors.description}
                            hint={t('Shown under the account fields, for example where to find the user ID.')}
                            className="sm:col-span-2"
                        >
                            <Textarea
                                value={form.data.description}
                                onChange={(e) => form.setData('description', e.target.value)}
                                maxLength={2000}
                            />
                        </Field>
                    </div>
                </Panel>

                <div className="space-y-6">
                    <Panel title={t('Appearance')}>
                        <div className="space-y-5">
                            <ImageInput
                                label={t('Cover image (2:3)')}
                                currentUrl={product?.image_url ?? null}
                                error={form.errors.image}
                                onChange={(file) => form.setData('image', file)}
                                onRemove={() => form.setData('remove_image', true)}
                            />
                            <Field
                                label={t('Accent color')}
                                error={form.errors.accent_color}
                                hint={t('Used for the generated cover when there is no image.')}
                            >
                                <div className="flex gap-2">
                                    <input
                                        type="color"
                                        value={form.data.accent_color}
                                        onChange={(e) => form.setData('accent_color', e.target.value)}
                                        className="h-11 w-14 cursor-pointer rounded-xl border-0 bg-transparent"
                                    />
                                    <Input
                                        value={form.data.accent_color}
                                        onChange={(e) => form.setData('accent_color', e.target.value)}
                                        className="font-mono"
                                    />
                                </div>
                            </Field>
                        </div>
                    </Panel>
                    <Panel title={t('Visibility')}>
                        <div className="space-y-4">
                            <Switch
                                checked={form.data.is_active}
                                onChange={(value) => form.setData('is_active', value)}
                                label={t('Active')}
                                description={t('Hidden products cannot be bought.')}
                            />
                            <Switch
                                checked={form.data.is_popular}
                                onChange={(value) => form.setData('is_popular', value)}
                                label={t('Popular')}
                                description={t('Listed under Popular right now.')}
                            />
                            <Field label={t('Sort order')} error={form.errors.sort_order}>
                                <Input
                                    type="number"
                                    min={0}
                                    value={form.data.sort_order}
                                    onChange={(e) => form.setData('sort_order', Number(e.target.value))}
                                />
                            </Field>
                        </div>
                    </Panel>
                    <Button type="submit" size="lg" className="w-full" loading={form.processing}>
                        {product ? t('Save product') : t('Create product')}
                    </Button>
                </div>
            </form>

            {product && <Denominations product={product} />}
        </>
    );
}

ProductForm.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function Denominations({ product }: { product: ProductData }) {
    const [editing, setEditing] = useState<DenominationRow | 'new' | null>(null);
    const t = useT();

    return (
        <Panel
            title={t('Items (:count)', { count: product.denominations.length })}
            className="mt-6"
            padded={false}
            actions={
                <Button size="sm" onClick={() => setEditing('new')}>
                    <Plus className="size-4" />
                    {t('Add item')}
                </Button>
            }
        >
            <Table>
                <thead>
                    <tr>
                        <th>{t('Item')}</th>
                        <th>{t('Group')}</th>
                        <th>SKU</th>
                        <th>{t('Price')}</th>
                        <th>{t('Cost')}</th>
                        <th>{t('Status')}</th>
                        <th className="w-24" />
                    </tr>
                </thead>
                <tbody>
                    {product.denominations.map((item) => (
                        <tr key={item.id}>
                            <td className="font-medium">{item.name}</td>
                            <td className="text-slate-500">{item.group_name}</td>
                            <td className="font-mono text-xs text-slate-500">{item.sku}</td>
                            <td className="tabular-nums">
                                {item.flash_price !== null && (
                                    <span className="mr-2 inline-flex items-center gap-1 rounded-full bg-accent-100 px-2 py-0.5 text-[11px] font-bold text-accent-600 dark:bg-accent-500/15 dark:text-accent-400">
                                        <Zap className="size-3 fill-current" />
                                        {rupiah(item.flash_price)}
                                    </span>
                                )}
                                <span className="font-semibold">{rupiah(item.price)}</span>
                                {item.original_price && (
                                    <span className="ml-2 text-xs text-slate-400 line-through">
                                        {rupiah(item.original_price)}
                                    </span>
                                )}
                            </td>
                            <td className="text-slate-500 tabular-nums">
                                {item.cost_price ? rupiah(item.cost_price) : ''}
                            </td>
                            <td>
                                <ActiveDot active={item.is_active} />
                            </td>
                            <td>
                                <div className="flex justify-end gap-1">
                                    <IconButton label={t('Edit')} onClick={() => setEditing(item)}>
                                        <Pencil className="size-4" />
                                    </IconButton>
                                    <ConfirmDelete
                                        title={t('Delete :name?', { name: item.name })}
                                        description={t(
                                            'Buyers will not see it any more. Past orders are not affected.',
                                        )}
                                        onConfirm={() =>
                                            router.delete(
                                                route('admin.denominations.destroy', { denomination: item.id }),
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

            <DenominationModal
                key={editing === 'new' ? 'new' : (editing?.id ?? 'closed')}
                productId={product.id}
                item={editing === 'new' ? null : editing}
                open={editing !== null}
                onClose={() => setEditing(null)}
            />
        </Panel>
    );
}

function DenominationModal({
    productId,
    item,
    open,
    onClose,
}: {
    productId: number;
    item: DenominationRow | null;
    open: boolean;
    onClose: () => void;
}) {
    const t = useT();
    const form = useForm({
        name: item?.name ?? '',
        group_name: item?.group_name ?? '',
        sku: item?.sku ?? '',
        price: item?.price ?? '',
        original_price: item?.original_price ?? '',
        cost_price: item?.cost_price ?? '',
        flash_price: item?.flash_price ?? '',
        flash_starts_at: item?.flash_starts_at ?? '',
        flash_ends_at: item?.flash_ends_at ?? '',
        flash_stock: item?.flash_stock ?? '',
        is_active: item?.is_active ?? true,
        sort_order: item?.sort_order ?? 0,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };
        // Empty flash sale inputs mean "no flash sale", the server wants null.
        form.transform((data) =>
            Object.fromEntries(Object.entries(data).map(([key, value]) => [key, value === '' ? null : value])),
        );

        if (item) {
            form.put(route('admin.denominations.update', { denomination: item.id }), options);
        } else {
            form.post(route('admin.denominations.store', { product: productId }), options);
        }
    };

    return (
        <Modal open={open} onClose={onClose} title={item ? t('Edit item') : t('New item')} size="lg">
            <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
                <Field label={t('Name')} error={form.errors.name} className="sm:col-span-2">
                    <Input
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        placeholder="86 Diamonds"
                        autoFocus
                    />
                </Field>
                <Field
                    label={t('Group')}
                    error={form.errors.group_name}
                    hint={t('Items with the same group are shown together.')}
                >
                    <Input
                        value={form.data.group_name}
                        onChange={(e) => form.setData('group_name', e.target.value)}
                        placeholder="Diamonds"
                    />
                </Field>
                <Field label={t('Supplier SKU')} error={form.errors.sku} hint={t('Product code at your provider.')}>
                    <Input
                        value={form.data.sku}
                        onChange={(e) => form.setData('sku', e.target.value)}
                        className="font-mono"
                    />
                </Field>
                <Field label={t('Selling price (Rp)')} error={form.errors.price}>
                    <Input
                        type="number"
                        min={1}
                        value={form.data.price}
                        onChange={(e) => form.setData('price', e.target.value === '' ? '' : Number(e.target.value))}
                    />
                </Field>
                <Field
                    label={t('Strike through price (Rp)')}
                    error={form.errors.original_price}
                    hint={t('Optional, must be higher than the price.')}
                >
                    <Input
                        type="number"
                        min={0}
                        value={form.data.original_price}
                        onChange={(e) =>
                            form.setData('original_price', e.target.value === '' ? '' : Number(e.target.value))
                        }
                    />
                </Field>
                <Field label={t('Cost price (Rp)')} error={form.errors.cost_price} hint={t('Never shown to buyers.')}>
                    <Input
                        type="number"
                        min={0}
                        value={form.data.cost_price}
                        onChange={(e) =>
                            form.setData('cost_price', e.target.value === '' ? '' : Number(e.target.value))
                        }
                    />
                </Field>
                <Field label={t('Sort order')} error={form.errors.sort_order}>
                    <Input
                        type="number"
                        min={0}
                        value={form.data.sort_order}
                        onChange={(e) => form.setData('sort_order', Number(e.target.value))}
                    />
                </Field>
                <fieldset className="grid gap-4 rounded-2xl bg-accent-100/40 p-4 ring-1 ring-accent-300/40 sm:col-span-2 sm:grid-cols-2 dark:bg-accent-500/5 dark:ring-accent-500/20">
                    <legend className="flex items-center gap-1.5 px-1 text-sm font-bold text-accent-600 dark:text-accent-400">
                        <Zap className="size-4 fill-current" />
                        {t('Flash sale')}
                    </legend>
                    <Field
                        label={t('Flash price (Rp)')}
                        error={form.errors.flash_price}
                        hint={t('Empty means no flash sale. Must be lower than the price.')}
                    >
                        <Input
                            type="number"
                            min={1}
                            value={form.data.flash_price}
                            onChange={(e) =>
                                form.setData('flash_price', e.target.value === '' ? '' : Number(e.target.value))
                            }
                        />
                    </Field>
                    <Field
                        label={t('Stock')}
                        error={form.errors.flash_stock}
                        hint={
                            item && item.flash_price !== null
                                ? t(':sold sold so far. Empty means unlimited.', { sold: item.flash_sold })
                                : t('Empty means unlimited.')
                        }
                    >
                        <Input
                            type="number"
                            min={1}
                            value={form.data.flash_stock}
                            onChange={(e) =>
                                form.setData('flash_stock', e.target.value === '' ? '' : Number(e.target.value))
                            }
                        />
                    </Field>
                    <Field label={t('Starts')} error={form.errors.flash_starts_at}>
                        <Input
                            type="datetime-local"
                            value={form.data.flash_starts_at}
                            onChange={(e) => form.setData('flash_starts_at', e.target.value)}
                        />
                    </Field>
                    <Field label={t('Ends')} error={form.errors.flash_ends_at}>
                        <Input
                            type="datetime-local"
                            value={form.data.flash_ends_at}
                            onChange={(e) => form.setData('flash_ends_at', e.target.value)}
                        />
                    </Field>
                </fieldset>
                <div className="sm:col-span-2">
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
                        {t('Save item')}
                    </Button>
                </div>
            </form>
        </Modal>
    );
}
