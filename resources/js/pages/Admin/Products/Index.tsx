import {
    ActiveDot,
    ConfirmDelete,
    EmptyRow,
    IconButton,
    PageHeader,
    Pagination,
    Panel,
    Table,
} from '@/components/admin/ui';
import { ProductCover } from '@/components/store/product-cover';
import { ButtonLink } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/form';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import type { Paginated } from '@/types';
import { Head, router } from '@inertiajs/react';
import { Flame, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';

interface ProductRow {
    id: number;
    name: string;
    slug: string;
    publisher: string | null;
    image_url: string | null;
    accent_color: string | null;
    is_active: boolean;
    is_popular: boolean;
    denominations_count: number;
    category: { id: number; name: string } | null;
}

interface Props {
    products: Paginated<ProductRow>;
    categories: { id: number; name: string }[];
    filters: { q?: string | null; category?: number | null };
}

export default function ProductsIndex({ products, categories, filters }: Props) {
    const t = useT();
    const [query, setQuery] = useState(filters.q ?? '');

    const apply = (next: { q?: string; category?: string }) =>
        router.get(
            route('admin.products.index'),
            { q: next.q ?? query, category: next.category ?? filters.category ?? '' },
            { preserveState: true, replace: true },
        );

    const search = (event: FormEvent) => {
        event.preventDefault();
        apply({ q: query });
    };

    return (
        <>
            <Head title={t('Products')} />
            <PageHeader
                title={t('Products')}
                description={t('Games, pulsa, e-wallets and everything else you sell.')}
                actions={
                    <ButtonLink href={route('admin.products.create')}>
                        <Plus className="size-4" />
                        {t('New product')}
                    </ButtonLink>
                }
            />

            <Panel padded={false}>
                <form
                    onSubmit={search}
                    className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row dark:border-white/5"
                >
                    <div className="relative flex-1">
                        <Search className="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder={t('Search by name or publisher')}
                            className="pl-10"
                        />
                    </div>
                    <Select
                        value={filters.category ?? ''}
                        onChange={(event) => apply({ category: event.target.value })}
                        className="sm:w-56"
                    >
                        <option value="">{t('All categories')}</option>
                        {categories.map((category) => (
                            <option key={category.id} value={category.id}>
                                {category.name}
                            </option>
                        ))}
                    </Select>
                </form>

                <Table>
                    <thead>
                        <tr>
                            <th>{t('Product')}</th>
                            <th>{t('Category')}</th>
                            <th>{t('Items')}</th>
                            <th>{t('Status')}</th>
                            <th className="w-24" />
                        </tr>
                    </thead>
                    <tbody>
                        {products.data.map((product) => (
                            <tr key={product.id}>
                                <td>
                                    <div className="flex items-center gap-3">
                                        <div className="h-12 w-8 shrink-0 overflow-hidden rounded-md">
                                            <ProductCover product={product} compact />
                                        </div>
                                        <div className="min-w-0">
                                            <p className="flex items-center gap-1.5 font-semibold">
                                                {product.name}
                                                {product.is_popular && (
                                                    <Flame className="size-3.5 fill-accent-500 text-accent-500" />
                                                )}
                                            </p>
                                            <p className="text-xs text-slate-500">{product.publisher}</p>
                                        </div>
                                    </div>
                                </td>
                                <td className="text-slate-600 dark:text-slate-300">{product.category?.name}</td>
                                <td className="tabular-nums">{product.denominations_count}</td>
                                <td>
                                    <ActiveDot active={product.is_active} />
                                </td>
                                <td>
                                    <div className="flex justify-end gap-1">
                                        <IconButton
                                            label={t('Edit')}
                                            href={route('admin.products.edit', { product: product.id })}
                                        >
                                            <Pencil className="size-4" />
                                        </IconButton>
                                        <ConfirmDelete
                                            title={t('Delete :name?', { name: product.name })}
                                            description={t(
                                                'Its items are deleted too. Past orders keep their own copy of the name and price.',
                                            )}
                                            onConfirm={() =>
                                                router.delete(
                                                    route('admin.products.destroy', { product: product.id }),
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
                        {products.data.length === 0 && <EmptyRow colSpan={5}>{t('No products found.')}</EmptyRow>}
                    </tbody>
                </Table>
                <Pagination page={products} />
            </Panel>
        </>
    );
}

ProductsIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
