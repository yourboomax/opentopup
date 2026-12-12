import { ActiveDot, ConfirmDelete, IconButton, ImageInput, PageHeader, Panel, Table } from '@/components/admin/ui';
import { Button, ButtonLink } from '@/components/ui/button';
import { Field, Input, Select, Switch, Textarea } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import AdminLayout from '@/layouts/admin-layout';
import { route } from '@/lib/route';
import { rupiah } from '@/lib/utils';
import type { Option } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';

interface DenominationRow {
    id: number;
    name: string;
    group_name: string | null;
    sku: string | null;
    price: number;
    original_price: number | null;
    cost_price: number | null;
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
            <Head title={product ? product.name : 'New product'} />
            <PageHeader
                title={product ? product.name : 'New product'}
                description={
                    product
                        ? 'Edit details and the items buyers can pick.'
                        : 'Save the product first, then add its items.'
                }
                actions={
                    <ButtonLink href={route('admin.products.index')} variant="secondary">
                        <ArrowLeft className="size-4" />
                        Products
                    </ButtonLink>
                }
            />

            <form onSubmit={submit} className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                <Panel title="Details">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Name" error={form.errors.name}>
                            <Input
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                invalid={!!form.errors.name}
                            />
                        </Field>
                        <Field label="URL slug" error={form.errors.slug} hint="Leave empty to build it from the name.">
                            <Input
                                value={form.data.slug}
                                onChange={(e) => form.setData('slug', e.target.value)}
                                placeholder="mobile-legends"
                            />
                        </Field>
                        <Field label="Category" error={form.errors.category_id}>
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
                        <Field label="Publisher" error={form.errors.publisher}>
                            <Input
                                value={form.data.publisher}
                                onChange={(e) => form.setData('publisher', e.target.value)}
                                placeholder="Moonton"
                            />
                        </Field>
                        <Field
                            label="Buyer enters"
                            error={form.errors.account_fields}
                            hint="Decides the fields and their validation on the product page."
                        >
                            <Select
                                value={form.data.account_fields}
                                onChange={(e) => form.setData('account_fields', e.target.value)}
                            >
                                {fieldSets.map((set) => (
                                    <option key={set.value} value={set.value}>
                                        {set.label}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field label="Fulfillment provider" error={form.errors.provider}>
                            <Select
                                value={form.data.provider}
                                onChange={(e) => form.setData('provider', e.target.value)}
                            >
                                <option value="">Store default ({defaultProvider})</option>
                                {providers.map((provider) => (
                                    <option key={provider.value} value={provider.value}>
                                        {provider.label}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                        <Field
                            label="Help text"
                            error={form.errors.description}
                            hint="Shown under the account fields, for example where to find the user ID."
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
                    <Panel title="Appearance">
                        <div className="space-y-5">
                            <ImageInput
                                label="Cover image (2:3)"
                                currentUrl={product?.image_url ?? null}
                                error={form.errors.image}
                                onChange={(file) => form.setData('image', file)}
                                onRemove={() => form.setData('remove_image', true)}
                            />
                            <Field
                                label="Accent color"
                                error={form.errors.accent_color}
                                hint="Used for the generated cover when there is no image."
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
                    <Panel title="Visibility">
                        <div className="space-y-4">
                            <Switch
                                checked={form.data.is_active}
                                onChange={(value) => form.setData('is_active', value)}
                                label="Active"
                                description="Hidden products cannot be bought."
                            />
                            <Switch
                                checked={form.data.is_popular}
                                onChange={(value) => form.setData('is_popular', value)}
                                label="Popular"
                                description="Listed under Popular right now."
                            />
                            <Field label="Sort order" error={form.errors.sort_order}>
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
                        {product ? 'Save product' : 'Create product'}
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

    return (
        <Panel
            title={`Items (${product.denominations.length})`}
            className="mt-6"
            padded={false}
            actions={
                <Button size="sm" onClick={() => setEditing('new')}>
                    <Plus className="size-4" />
                    Add item
                </Button>
            }
        >
            <Table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Group</th>
                        <th>SKU</th>
                        <th>Price</th>
                        <th>Cost</th>
                        <th>Status</th>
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
                                    <IconButton label="Edit" onClick={() => setEditing(item)}>
                                        <Pencil className="size-4" />
                                    </IconButton>
                                    <ConfirmDelete
                                        title={`Delete ${item.name}?`}
                                        description="Buyers will not see it any more. Past orders are not affected."
                                        onConfirm={() =>
                                            router.delete(
                                                route('admin.denominations.destroy', { denomination: item.id }),
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        {(open) => (
                                            <IconButton label="Delete" onClick={open} danger>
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
    const form = useForm({
        name: item?.name ?? '',
        group_name: item?.group_name ?? '',
        sku: item?.sku ?? '',
        price: item?.price ?? '',
        original_price: item?.original_price ?? '',
        cost_price: item?.cost_price ?? '',
        is_active: item?.is_active ?? true,
        sort_order: item?.sort_order ?? 0,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (item) {
            form.put(route('admin.denominations.update', { denomination: item.id }), options);
        } else {
            form.post(route('admin.denominations.store', { product: productId }), options);
        }
    };

    return (
        <Modal open={open} onClose={onClose} title={item ? 'Edit item' : 'New item'} size="lg">
            <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
                <Field label="Name" error={form.errors.name} className="sm:col-span-2">
                    <Input
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        placeholder="86 Diamonds"
                        autoFocus
                    />
                </Field>
                <Field
                    label="Group"
                    error={form.errors.group_name}
                    hint="Items with the same group are shown together."
                >
                    <Input
                        value={form.data.group_name}
                        onChange={(e) => form.setData('group_name', e.target.value)}
                        placeholder="Diamonds"
                    />
                </Field>
                <Field label="Supplier SKU" error={form.errors.sku} hint="Product code at your provider.">
                    <Input
                        value={form.data.sku}
                        onChange={(e) => form.setData('sku', e.target.value)}
                        className="font-mono"
                    />
                </Field>
                <Field label="Selling price (Rp)" error={form.errors.price}>
                    <Input
                        type="number"
                        min={1}
                        value={form.data.price}
                        onChange={(e) => form.setData('price', e.target.value === '' ? '' : Number(e.target.value))}
                    />
                </Field>
                <Field
                    label="Strike through price (Rp)"
                    error={form.errors.original_price}
                    hint="Optional, must be higher than the price."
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
                <Field label="Cost price (Rp)" error={form.errors.cost_price} hint="Never shown to buyers.">
                    <Input
                        type="number"
                        min={0}
                        value={form.data.cost_price}
                        onChange={(e) =>
                            form.setData('cost_price', e.target.value === '' ? '' : Number(e.target.value))
                        }
                    />
                </Field>
                <Field label="Sort order" error={form.errors.sort_order}>
                    <Input
                        type="number"
                        min={0}
                        value={form.data.sort_order}
                        onChange={(e) => form.setData('sort_order', Number(e.target.value))}
                    />
                </Field>
                <div className="sm:col-span-2">
                    <Switch
                        checked={form.data.is_active}
                        onChange={(value) => form.setData('is_active', value)}
                        label="Active"
                    />
                </div>
                <div className="flex justify-end gap-3 sm:col-span-2">
                    <Button type="button" variant="secondary" onClick={onClose}>
                        Cancel
                    </Button>
                    <Button type="submit" loading={form.processing}>
                        Save item
                    </Button>
                </div>
            </form>
        </Modal>
    );
}
