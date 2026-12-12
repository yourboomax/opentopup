import { ActiveDot, ConfirmDelete, EmptyRow, IconButton, PageHeader, Panel, Table } from '@/components/admin/ui';
import { ButtonLink } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { formatDateTime, useShared } from '@/lib/utils';
import { Head, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';

interface PromoRow {
    id: number;
    code: string;
    description: string | null;
    label: string;
    product: string | null;
    quota: number | null;
    used_count: number;
    starts_at: string | null;
    ends_at: string | null;
    is_active: boolean;
}

export default function PromoCodesIndex({ promos }: { promos: PromoRow[] }) {
    const t = useT();
    const { locale } = useShared();

    return (
        <>
            <Head title={t('Promo codes')} />
            <PageHeader
                title={t('Promo codes')}
                description={t(
                    'Discounts buyers type at checkout. Unpaid orders hold a use until they expire, so a quota is never oversold.',
                )}
                actions={
                    <ButtonLink href={route('admin.promo-codes.create')}>
                        <Plus className="size-4" />
                        {t('New promo code')}
                    </ButtonLink>
                }
            />

            <Panel padded={false}>
                <Table>
                    <thead>
                        <tr>
                            <th>{t('Code')}</th>
                            <th>{t('Discount')}</th>
                            <th>{t('Used')}</th>
                            <th>{t('Period')}</th>
                            <th>{t('Status')}</th>
                            <th className="w-24" />
                        </tr>
                    </thead>
                    <tbody>
                        {promos.length === 0 && <EmptyRow colSpan={6}>{t('No promo codes yet.')}</EmptyRow>}
                        {promos.map((promo) => (
                            <tr key={promo.id}>
                                <td>
                                    <p className="font-mono font-bold">{promo.code}</p>
                                    <p className="text-xs text-slate-500">
                                        {promo.product ?? t('All products')}
                                        {promo.description && ` · ${promo.description}`}
                                    </p>
                                </td>
                                <td className="font-semibold">{promo.label}</td>
                                <td className="tabular-nums">
                                    {promo.quota === null ? promo.used_count : `${promo.used_count} / ${promo.quota}`}
                                </td>
                                <td className="text-xs text-slate-500">
                                    {promo.starts_at || promo.ends_at ? (
                                        <>
                                            {promo.starts_at ? formatDateTime(promo.starts_at, locale) : t('Now')}
                                            {' → '}
                                            {promo.ends_at ? formatDateTime(promo.ends_at, locale) : t('No end')}
                                        </>
                                    ) : (
                                        t('Always')
                                    )}
                                </td>
                                <td>
                                    <ActiveDot active={promo.is_active} />
                                </td>
                                <td>
                                    <div className="flex justify-end gap-1">
                                        <IconButton
                                            label={t('Edit')}
                                            href={route('admin.promo-codes.edit', { promo_code: promo.id })}
                                        >
                                            <Pencil className="size-4" />
                                        </IconButton>
                                        <ConfirmDelete
                                            title={t('Delete :code?', { code: promo.code })}
                                            description={t(
                                                'Orders that used it keep their discount. Buyers can no longer enter the code.',
                                            )}
                                            onConfirm={() =>
                                                router.delete(
                                                    route('admin.promo-codes.destroy', { promo_code: promo.id }),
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
        </>
    );
}

PromoCodesIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
