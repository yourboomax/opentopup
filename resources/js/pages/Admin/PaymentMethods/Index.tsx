import { ActiveDot, ConfirmDelete, IconButton, PageHeader, Panel, Table } from '@/components/admin/ui';
import { PaymentGroupIcon } from '@/components/store/icons';
import { ButtonLink } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { rupiah } from '@/lib/utils';
import type { PaymentGroup } from '@/types';
import { Head, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';

interface MethodRow {
    id: number;
    name: string;
    code: string;
    group: PaymentGroup;
    gateway: string;
    gateway_code: string | null;
    fee_flat: number;
    fee_percent: number;
    is_active: boolean;
}

export default function PaymentMethodsIndex({
    methods,
    gateways,
}: {
    methods: MethodRow[];
    gateways: Record<string, string>;
}) {
    const t = useT();

    return (
        <>
            <Head title={t('Payment methods')} />
            <PageHeader
                title={t('Payment methods')}
                description={t(
                    'Each method uses a gateway driver. Gateway methods need credentials in .env before you switch them on.',
                )}
                actions={
                    <ButtonLink href={route('admin.payment-methods.create')}>
                        <Plus className="size-4" />
                        {t('New method')}
                    </ButtonLink>
                }
            />

            <Panel padded={false}>
                <Table>
                    <thead>
                        <tr>
                            <th>{t('Method')}</th>
                            <th>{t('Gateway')}</th>
                            <th>{t('Fee')}</th>
                            <th>{t('Status')}</th>
                            <th className="w-24" />
                        </tr>
                    </thead>
                    <tbody>
                        {methods.map((method) => (
                            <tr key={method.id}>
                                <td>
                                    <div className="flex items-center gap-3">
                                        <span className="grid size-9 place-items-center rounded-xl bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-slate-300">
                                            <PaymentGroupIcon group={method.group} className="size-4" />
                                        </span>
                                        <div>
                                            <p className="font-semibold">{method.name}</p>
                                            <p className="font-mono text-xs text-slate-500">{method.code}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span className="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold dark:bg-white/5">
                                        {t(gateways[method.gateway] ?? method.gateway)}
                                    </span>
                                    {method.gateway_code && (
                                        <span className="ml-2 font-mono text-xs text-slate-500">
                                            {method.gateway_code}
                                        </span>
                                    )}
                                </td>
                                <td className="text-slate-600 tabular-nums dark:text-slate-300">
                                    {[
                                        method.fee_flat > 0 && rupiah(method.fee_flat),
                                        method.fee_percent > 0 && `${method.fee_percent}%`,
                                    ]
                                        .filter(Boolean)
                                        .join(' + ') || t('Free')}
                                </td>
                                <td>
                                    <ActiveDot active={method.is_active} />
                                </td>
                                <td>
                                    <div className="flex justify-end gap-1">
                                        <IconButton
                                            label={t('Edit')}
                                            href={route('admin.payment-methods.edit', { payment_method: method.id })}
                                        >
                                            <Pencil className="size-4" />
                                        </IconButton>
                                        <ConfirmDelete
                                            title={t('Delete :name?', { name: method.name })}
                                            description={t(
                                                'Past orders keep the method name. Switching it off is usually enough.',
                                            )}
                                            onConfirm={() =>
                                                router.delete(
                                                    route('admin.payment-methods.destroy', {
                                                        payment_method: method.id,
                                                    }),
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
        </>
    );
}

PaymentMethodsIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
