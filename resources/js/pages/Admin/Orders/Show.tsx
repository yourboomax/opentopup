import { PageHeader, Panel } from '@/components/admin/ui';
import { ProductCover } from '@/components/store/product-cover';
import { StatusBadge } from '@/components/store/status-badge';
import { Button, ButtonLink } from '@/components/ui/button';
import { CopyButton } from '@/components/ui/copy-button';
import { Field, Select, Textarea } from '@/components/ui/form';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { cn, formatDateTime, rupiah, useShared } from '@/lib/utils';
import type { Option, OrderStatus } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ExternalLink, RefreshCw, Send, ShieldAlert, ShieldCheck } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

interface Props {
    order: {
        id: number;
        invoice: string;
        status: OrderStatus;
        status_label: string;
        product_name: string;
        denomination_name: string;
        payment_method_name: string;
        account_data: Record<string, string>;
        contact_phone: string | null;
        contact_email: string | null;
        customer_id: number | null;
        price: number;
        discount: number;
        promo_code: string | null;
        flash_sale: boolean;
        fee: number;
        unique_code: number;
        total: number;
        gateway: string;
        payment_reference: string | null;
        provider: string;
        provider_reference: string | null;
        serial_number: string | null;
        fulfillment_message: string | null;
        ip_address: string | null;
        created_at: string;
        paid_at: string | null;
        completed_at: string | null;
        expires_at: string | null;
        product: { id: number; name: string; slug: string; image_url: string | null } | null;
        events: { id: number; status: OrderStatus | null; message: string; actor: string; created_at: string }[];
        webhook_calls: {
            id: number;
            type: string;
            driver: string;
            signature_valid: boolean;
            processed: boolean;
            error: string | null;
            created_at: string;
        }[];
    };
    transitions: Option[];
    canRetry: boolean;
    canCheck: boolean;
}

// Keys stored in account_data, mapped to the labels the storefront form uses.
const accountLabels: Record<string, string> = {
    user_id: 'User ID',
    zone_id: 'Zone ID',
    server: 'Server',
    username: 'Username',
    phone: 'Phone number',
    meter: 'Meter number',
    email: 'Email address',
    customer_no: 'Customer number',
    nickname: 'Nickname',
};

export default function OrderShow({ order, transitions, canRetry, canCheck }: Props) {
    const t = useT();
    const { locale } = useShared();
    const form = useForm({ status: transitions[0]?.value ?? '', note: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.patch(route('admin.orders.status', { order: order.invoice }), {
            preserveScroll: true,
            onSuccess: () => form.reset('note'),
        });
    };

    return (
        <>
            <Head title={order.invoice} />
            <PageHeader
                title={order.invoice}
                description={t('Created :date', { date: formatDateTime(order.created_at, locale) })}
                actions={
                    <>
                        <ButtonLink href={route('admin.orders.index')} variant="secondary">
                            <ArrowLeft className="size-4" />
                            {t('Orders')}
                        </ButtonLink>
                        <a
                            href={route('invoices.show', { order: order.invoice })}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex h-11 items-center gap-2 rounded-xl px-4 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 hover:bg-white dark:text-slate-300 dark:ring-white/10"
                        >
                            {t('Public invoice')}
                            <ExternalLink className="size-4" />
                        </a>
                    </>
                }
            />

            <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                <div className="space-y-6">
                    <Panel>
                        <div className="flex flex-wrap items-center gap-4">
                            <div className="h-20 w-14 shrink-0 overflow-hidden rounded-xl">
                                <ProductCover
                                    product={{
                                        name: order.product_name,
                                        image_url: order.product?.image_url ?? null,
                                        accent_color: null,
                                    }}
                                    compact
                                />
                            </div>
                            <div className="min-w-0 flex-1">
                                <p className="text-lg font-bold">{order.product_name}</p>
                                <p className="text-sm text-slate-500">{order.denomination_name}</p>
                            </div>
                            <StatusBadge status={order.status} label={order.status_label} className="text-sm" />
                        </div>

                        <dl className="mt-6 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                            {Object.entries(order.account_data).map(([key, value]) => (
                                <Detail
                                    key={key}
                                    label={accountLabels[key] ? t(accountLabels[key]) : key.replace('_', ' ')}
                                    mono
                                    copy={value}
                                >
                                    {value}
                                </Detail>
                            ))}
                            <Detail label={t('Email')} copy={order.contact_email ?? undefined}>
                                {order.contact_email ?? t('Not given')}
                                {order.customer_id && (
                                    <Link
                                        href={route('admin.customers.show', { customer: order.customer_id })}
                                        className="ml-2 text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400"
                                    >
                                        {t('Member')}
                                    </Link>
                                )}
                            </Detail>
                            <Detail label={t('WhatsApp')} mono copy={order.contact_phone ?? undefined}>
                                {order.contact_phone ?? t('Not given')}
                            </Detail>
                            <Detail label={t('Payment')}>
                                {order.payment_method_name}{' '}
                                <span className="text-slate-400">{t('via :gateway', { gateway: order.gateway })}</span>
                            </Detail>
                            <Detail label={t('Payment reference')} mono>
                                {order.payment_reference ?? t('None')}
                            </Detail>
                            <Detail label={t('Provider')}>{order.provider}</Detail>
                            <Detail label={t('Provider reference')} mono>
                                {order.provider_reference ?? t('None')}
                            </Detail>
                            <Detail label={t('Serial number')} mono copy={order.serial_number ?? undefined}>
                                {order.serial_number ?? t('Not delivered yet')}
                            </Detail>
                            <Detail label={t('Buyer IP')} mono>
                                {order.ip_address ?? t('Unknown')}
                            </Detail>
                        </dl>
                        {order.fulfillment_message && (
                            <p className="mt-4 rounded-xl bg-slate-50 p-3 text-sm text-slate-600 dark:bg-white/5 dark:text-slate-300">
                                {t('Provider says: :message', { message: order.fulfillment_message })}
                            </p>
                        )}

                        <dl
                            className={cn(
                                'mt-6 grid gap-3 border-t border-slate-100 pt-5 text-sm dark:border-white/5',
                                order.discount > 0 || order.unique_code > 0
                                    ? 'grid-cols-2 sm:grid-cols-4'
                                    : 'grid-cols-3',
                            )}
                        >
                            <Amount label={order.flash_sale ? t('Flash sale price') : t('Price')} value={order.price} />
                            {order.discount > 0 && (
                                <Amount
                                    label={t('Discount (:code)', { code: order.promo_code ?? '' })}
                                    value={-order.discount}
                                />
                            )}
                            <Amount label={t('Fee')} value={order.fee} />
                            {order.unique_code > 0 && <Amount label={t('Unique code')} value={order.unique_code} />}
                            <Amount label={t('Total')} value={order.total} strong />
                        </dl>
                    </Panel>

                    <Panel title={t('Timeline')}>
                        <ol className="space-y-4">
                            {order.events.map((event) => (
                                <li key={event.id} className="flex gap-3">
                                    <span
                                        className={cn(
                                            'mt-1.5 size-2 shrink-0 rounded-full',
                                            event.status ? 'bg-brand-500' : 'bg-slate-300 dark:bg-slate-600',
                                        )}
                                    />
                                    <div>
                                        {/* Most messages are stored already translated; t() catches the few logged in English. */}
                                        <p className="text-sm font-medium">{t(event.message)}</p>
                                        <p className="text-xs text-slate-500">
                                            {t(':date by :actor', {
                                                date: formatDateTime(event.created_at, locale),
                                                actor: t(event.actor),
                                            })}
                                        </p>
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </Panel>

                    {order.webhook_calls.length > 0 && (
                        <Panel title={t('Webhooks')}>
                            <ul className="space-y-3 text-sm">
                                {order.webhook_calls.map((call) => (
                                    <li key={call.id} className="flex items-center gap-3">
                                        {call.signature_valid ? (
                                            <ShieldCheck className="size-4 text-emerald-500" />
                                        ) : (
                                            <ShieldAlert className="size-4 text-rose-500" />
                                        )}
                                        <span className="font-medium">
                                            {t(':type from :driver', { type: t(call.type), driver: call.driver })}
                                        </span>
                                        <span className="text-slate-500">
                                            {call.error ?? (call.processed ? t('processed') : t('received'))}
                                        </span>
                                        <span className="ml-auto text-xs text-slate-400">
                                            {formatDateTime(call.created_at, locale)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </Panel>
                    )}
                </div>

                <div className="space-y-6">
                    <Panel title={t('Update status')}>
                        {transitions.length === 0 ? (
                            <p className="text-sm text-slate-500">
                                {t('This order is final. Nothing left to change.')}
                            </p>
                        ) : (
                            <form onSubmit={submit} className="space-y-4">
                                <Field label={t('New status')} error={form.errors.status}>
                                    <Select
                                        value={form.data.status}
                                        onChange={(event) => form.setData('status', event.target.value)}
                                    >
                                        {transitions.map((option) => (
                                            <option key={option.value} value={option.value}>
                                                {option.label}
                                            </option>
                                        ))}
                                    </Select>
                                </Field>
                                <Field
                                    label={t('Internal note')}
                                    error={form.errors.note}
                                    hint={t('Only admins see this.')}
                                >
                                    <Textarea
                                        value={form.data.note}
                                        onChange={(event) => form.setData('note', event.target.value)}
                                        maxLength={250}
                                    />
                                </Field>
                                {form.data.status === 'paid' && (
                                    <p className="rounded-xl bg-sky-50 p-3 text-xs text-sky-800 dark:bg-sky-500/10 dark:text-sky-200">
                                        {t('Marking as paid sends the order to :provider right away.', {
                                            provider: order.provider,
                                        })}
                                    </p>
                                )}
                                <Button type="submit" className="w-full" loading={form.processing}>
                                    {t('Save status')}
                                </Button>
                            </form>
                        )}
                    </Panel>

                    {(canRetry || canCheck) && (
                        <Panel title={t('Delivery')}>
                            <div className="space-y-3">
                                {canRetry && (
                                    <Button
                                        variant="secondary"
                                        className="w-full"
                                        onClick={() =>
                                            router.post(
                                                route('admin.orders.retry', { order: order.invoice }),
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        <Send className="size-4" />
                                        {t('Send to provider again')}
                                    </Button>
                                )}
                                {canCheck && (
                                    <Button
                                        variant="secondary"
                                        className="w-full"
                                        onClick={() =>
                                            router.post(
                                                route('admin.orders.check', { order: order.invoice }),
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        <RefreshCw className="size-4" />
                                        {t('Ask provider for status')}
                                    </Button>
                                )}
                                <p className="text-xs text-slate-500">
                                    {t(
                                        'Check the supplier dashboard before resending a failed order, so it is not bought twice.',
                                    )}
                                </p>
                            </div>
                        </Panel>
                    )}
                </div>
            </div>
        </>
    );
}

OrderShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function Detail({
    label,
    children,
    mono,
    copy,
}: {
    label: string;
    children: ReactNode;
    mono?: boolean;
    copy?: string;
}) {
    return (
        <div className="flex items-center justify-between gap-3 border-b border-slate-100 pb-2 dark:border-white/5">
            <dt className="text-slate-500 capitalize">{label}</dt>
            <dd className={cn('flex items-center gap-1 truncate text-right font-medium', mono && 'font-mono text-xs')}>
                {children}
                {copy && <CopyButton value={copy} />}
            </dd>
        </div>
    );
}

function Amount({ label, value, strong }: { label: string; value: number; strong?: boolean }) {
    return (
        <div>
            <dt className="text-xs text-slate-500">{label}</dt>
            <dd
                className={cn(
                    'mt-0.5 tabular-nums',
                    strong ? 'font-display text-lg font-extrabold text-brand-600 dark:text-brand-400' : 'font-semibold',
                )}
            >
                {value < 0 ? `-${rupiah(-value)}` : rupiah(value)}
            </dd>
        </div>
    );
}
