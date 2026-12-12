import { PaymentGroupIcon } from '@/components/store/icons';
import { ProductCover } from '@/components/store/product-cover';
import { StatusBadge } from '@/components/store/status-badge';
import { Button, ButtonLink, buttonClass } from '@/components/ui/button';
import { CopyButton } from '@/components/ui/copy-button';
import StoreLayout from '@/layouts/store-layout';
import { useT, type Translate } from '@/lib/i18n';
import { route } from '@/lib/route';
import { cn, formatDateTime, rupiah, useShared } from '@/lib/utils';
import type { Invoice as InvoiceData, OrderStatus, PaymentInstruction } from '@/types';
import { Head, router, usePoll } from '@inertiajs/react';
import { motion } from 'framer-motion';
import {
    CircleCheckBig,
    CircleX,
    Clock3,
    ExternalLink,
    FlaskConical,
    Hourglass,
    LoaderCircle,
    PackageCheck,
    RotateCcw,
    Search,
    Undo2,
} from 'lucide-react';
import { QRCodeSVG } from 'qrcode.react';
import { useEffect, useState, type ReactNode } from 'react';

interface Props {
    order: InvoiceData;
    canSimulate: boolean;
}

const LIVE_STATUSES: OrderStatus[] = ['pending', 'paid', 'processing'];

export default function Invoice({ order, canSimulate }: Props) {
    const t = useT();
    const { locale } = useShared();
    const [simulating, setSimulating] = useState(false);
    const live = LIVE_STATUSES.includes(order.status);

    // Refresh only the order while something can still change.
    const { start, stop } = usePoll(4000, { only: ['order'] }, { autoStart: false });

    useEffect(() => {
        if (live) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [live, start, stop]);

    const simulate = () =>
        router.post(
            route('invoices.simulate', { order: order.invoice }),
            {},
            {
                preserveScroll: true,
                onStart: () => setSimulating(true),
                onFinish: () => setSimulating(false),
            },
        );

    return (
        <>
            <Head title={`${t('Invoice')} ${order.invoice}`} />

            <div className="mx-auto max-w-6xl px-4 pt-8 sm:px-6 lg:px-8">
                <StatusHero order={order} locale={locale} />

                <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <div className="space-y-6">
                        {order.status === 'pending' && order.payment && (
                            <Card
                                title={t('How to pay')}
                                icon={<PaymentGroupIcon group={order.payment_group} className="size-5" />}
                            >
                                <PaymentDetails payment={order.payment} order={order} t={t} />

                                {canSimulate && (
                                    <div className="mt-6 rounded-2xl border border-dashed border-amber-300 bg-amber-50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10">
                                        <div className="flex items-start gap-3">
                                            <FlaskConical className="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400" />
                                            <div className="flex-1">
                                                <p className="text-sm font-bold text-amber-900 dark:text-amber-200">
                                                    {t('Demo mode')}
                                                </p>
                                                <p className="mt-0.5 text-xs text-amber-800/80 dark:text-amber-200/70">
                                                    {t(
                                                        'No real money moves here. Simulate a successful payment to watch the order get delivered.',
                                                    )}
                                                </p>
                                                <Button
                                                    onClick={simulate}
                                                    loading={simulating}
                                                    size="sm"
                                                    className="mt-3"
                                                >
                                                    {t('Simulate payment')}
                                                </Button>
                                            </div>
                                        </div>
                                    </div>
                                )}
                            </Card>
                        )}

                        {order.status === 'completed' && order.serial_number && (
                            <Card title={t('Delivered')} icon={<PackageCheck className="size-5" />}>
                                <p className="text-sm text-slate-500 dark:text-slate-400">
                                    {t('Serial number or token')}
                                </p>
                                <div className="mt-2 flex items-center justify-between gap-3 rounded-2xl bg-emerald-50 p-4 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:ring-emerald-500/30">
                                    <span className="font-mono text-lg font-bold tracking-wide break-all text-emerald-800 dark:text-emerald-200">
                                        {order.serial_number}
                                    </span>
                                    <CopyButton value={order.serial_number} />
                                </div>
                            </Card>
                        )}

                        <Card title={t('Order timeline')} icon={<Clock3 className="size-5" />}>
                            <ol className="relative space-y-5 border-l-2 border-slate-100 pl-6 dark:border-white/10">
                                {order.timeline.map((event, index) => (
                                    <motion.li
                                        key={event.id}
                                        initial={{ opacity: 0, x: -8 }}
                                        animate={{ opacity: 1, x: 0 }}
                                        transition={{ delay: index * 0.05 }}
                                        className="relative"
                                    >
                                        <span
                                            className={cn(
                                                'absolute top-1 -left-[31px] size-3.5 rounded-full ring-4 ring-white dark:ring-ink-950',
                                                index === 0 ? 'bg-brand-500' : 'bg-slate-300 dark:bg-slate-600',
                                            )}
                                        />
                                        <p className="text-sm font-semibold">{event.label}</p>
                                        <p className="text-xs text-slate-500 dark:text-slate-400">
                                            {formatDateTime(event.at, locale)}
                                        </p>
                                    </motion.li>
                                ))}
                            </ol>
                        </Card>
                    </div>

                    <aside className="space-y-4">
                        <Card>
                            <div className="flex items-center gap-3">
                                <div className="h-16 w-11 shrink-0 overflow-hidden rounded-lg">
                                    <ProductCover product={order.product} compact />
                                </div>
                                <div className="min-w-0">
                                    <p className="truncate font-bold">{order.product.name}</p>
                                    <p className="truncate text-sm text-slate-500 dark:text-slate-400">{order.item}</p>
                                </div>
                            </div>
                            <dl className="mt-5 space-y-2.5 text-sm">
                                {order.account.map((field) => (
                                    <Row key={field.label} label={field.label} value={field.value} mono />
                                ))}
                                {order.contact_email && <Row label={t('Email')} value={order.contact_email} />}
                                {order.contact_phone && <Row label="WhatsApp" value={order.contact_phone} mono />}
                                <Row label={t('Payment')} value={order.payment_method} />
                            </dl>
                            <dl className="mt-4 space-y-2.5 border-t border-dashed border-slate-200 pt-4 text-sm dark:border-white/10">
                                <Row
                                    label={order.flash_sale ? t('Flash sale price') : t('Price')}
                                    value={rupiah(order.price)}
                                />
                                {order.discount > 0 && (
                                    <Row
                                        label={t('Discount (:code)', { code: order.promo_code ?? '' })}
                                        value={`-${rupiah(order.discount)}`}
                                    />
                                )}
                                <Row label={t('Fee')} value={rupiah(order.fee)} />
                                {order.unique_code > 0 && (
                                    <Row label={t('Unique code')} value={rupiah(order.unique_code)} />
                                )}
                                <div className="flex items-end justify-between pt-1">
                                    <dt className="text-slate-500 dark:text-slate-400">{t('Total')}</dt>
                                    <dd className="font-display text-xl font-extrabold text-brand-600 dark:text-brand-400">
                                        {rupiah(order.total)}
                                    </dd>
                                </div>
                            </dl>
                        </Card>

                        <div className="grid grid-cols-2 gap-3">
                            {order.product.slug && (
                                <ButtonLink
                                    href={route('products.show', { slug: order.product.slug })}
                                    variant="secondary"
                                >
                                    <RotateCcw className="size-4" />
                                    {t('Buy again')}
                                </ButtonLink>
                            )}
                            <ButtonLink href={route('invoices.lookup')} variant="secondary">
                                <Search className="size-4" />
                                {t('Other order')}
                            </ButtonLink>
                        </div>
                    </aside>
                </div>
            </div>
        </>
    );
}

Invoice.layout = (page: ReactNode) => <StoreLayout>{page}</StoreLayout>;

function statusVisual(status: OrderStatus, t: Translate): { icon: ReactNode; tone: string; text: string } {
    switch (status) {
        case 'pending':
            return {
                icon: <Hourglass className="size-8" />,
                tone: 'from-amber-400 to-orange-500',
                text: t('Complete the payment before the timer runs out.'),
            };
        case 'paid':
        case 'processing':
            return {
                icon: <LoaderCircle className="size-8 animate-spin" />,
                tone: 'from-sky-400 to-brand-600',
                text: t('Payment received. We are delivering your order.'),
            };
        case 'completed':
            return {
                icon: <CircleCheckBig className="size-8" />,
                tone: 'from-emerald-400 to-teal-600',
                text: t('All done. Your order has been delivered.'),
            };
        case 'refunded':
            return {
                icon: <Undo2 className="size-8" />,
                tone: 'from-slate-400 to-slate-600',
                text: t('This order was refunded.'),
            };
        case 'failed':
            return {
                icon: <CircleX className="size-8" />,
                tone: 'from-rose-500 to-red-600',
                text: t('Delivery failed. Our team will retry or refund you.'),
            };
        default:
            return {
                icon: <CircleX className="size-8" />,
                tone: 'from-slate-400 to-slate-600',
                text: t('This order is closed. You can place a new one any time.'),
            };
    }
}

function StatusHero({ order, locale }: { order: InvoiceData; locale: string }) {
    const t = useT();
    const visual = statusVisual(order.status, t);

    return (
        <motion.div
            initial={{ opacity: 0, y: 12 }}
            animate={{ opacity: 1, y: 0 }}
            className="relative overflow-hidden rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200/80 sm:p-8 dark:bg-white/[0.03] dark:ring-white/10"
        >
            <div
                className={cn(
                    'absolute -top-24 -right-16 size-64 rounded-full bg-gradient-to-br opacity-20 blur-3xl',
                    visual.tone,
                )}
            />
            <div className="relative flex flex-col gap-6 sm:flex-row sm:items-center">
                <motion.div
                    key={order.status}
                    initial={{ scale: 0.5, rotate: -20 }}
                    animate={{ scale: 1, rotate: 0 }}
                    transition={{ type: 'spring', stiffness: 260, damping: 14 }}
                    className={cn(
                        'grid size-16 shrink-0 place-items-center rounded-2xl bg-gradient-to-br text-white shadow-lg',
                        visual.tone,
                    )}
                >
                    {visual.icon}
                </motion.div>
                <div className="flex-1">
                    <StatusBadge status={order.status} label={order.status_label} />
                    <h1 className="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">{order.status_label}</h1>
                    <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{visual.text}</p>
                </div>
                <div className="rounded-2xl bg-slate-50 p-4 sm:min-w-64 dark:bg-white/5">
                    <p className="text-xs text-slate-500 dark:text-slate-400">{t('Invoice number')}</p>
                    <div className="mt-1 flex items-center justify-between gap-2">
                        <span className="font-mono font-bold">{order.invoice}</span>
                        <CopyButton value={order.invoice} />
                    </div>
                    <p className="mt-2 text-xs text-slate-500 dark:text-slate-400">
                        {formatDateTime(order.created_at, locale)}
                    </p>
                    {order.status === 'pending' && order.expires_at && <Countdown until={order.expires_at} />}
                </div>
            </div>
        </motion.div>
    );
}

function Countdown({ until }: { until: string }) {
    const t = useT();
    const [left, setLeft] = useState(() => new Date(until).getTime() - Date.now());

    useEffect(() => {
        const timer = window.setInterval(() => setLeft(new Date(until).getTime() - Date.now()), 1000);

        return () => window.clearInterval(timer);
    }, [until]);

    const seconds = Math.max(0, Math.floor(left / 1000));
    const pad = (value: number) => String(value).padStart(2, '0');

    return (
        <p className="mt-3 flex items-center gap-2 text-sm font-semibold text-amber-600 dark:text-amber-400">
            <Clock3 className="size-4" />
            {t('Pay within')}
            <span className="font-mono">
                {pad(Math.floor(seconds / 3600))}:{pad(Math.floor((seconds % 3600) / 60))}:{pad(seconds % 60)}
            </span>
        </p>
    );
}

function PaymentDetails({ payment, order, t }: { payment: PaymentInstruction; order: InvoiceData; t: Translate }) {
    return (
        <div>
            <div className="grid gap-3 sm:grid-cols-2">
                {payment.type === 'qris' && payment.qr_string && (
                    <div className="sm:col-span-2">
                        <div className="mx-auto w-fit rounded-3xl bg-white p-4 shadow-lg ring-1 ring-slate-200">
                            <QRCodeSVG value={payment.qr_string} size={220} level="M" marginSize={0} />
                        </div>
                        {payment.qr_string.startsWith('DEMO-') && (
                            <p className="mt-3 text-center text-xs text-slate-500">
                                {t('This is a sample QR code for the demo store.')}
                            </p>
                        )}
                    </div>
                )}

                {(payment.type === 'transfer' || payment.type === 'virtual_account') && payment.pay_code && (
                    <CopyBox
                        label={payment.type === 'virtual_account' ? t('Virtual account number') : t('Account number')}
                        value={payment.pay_code}
                        hint={
                            payment.account_name
                                ? t('Account name: :name', { name: payment.account_name })
                                : order.payment_method
                        }
                    />
                )}

                <CopyBox
                    label={t('Amount to pay')}
                    value={String(order.total)}
                    display={rupiah(order.total)}
                    hint={t('Transfer the exact amount')}
                />
            </div>

            {payment.type === 'redirect' && payment.checkout_url && (
                <a href={payment.checkout_url} className={buttonClass('primary', 'lg', 'mt-4')}>
                    {t('Pay now')}
                    <ExternalLink className="size-4" />
                </a>
            )}

            {payment.steps.length > 0 && (
                <ol className="mt-5 space-y-2.5">
                    {payment.steps.map((step, index) => (
                        <li key={step} className="flex gap-3 text-sm text-slate-600 dark:text-slate-300">
                            <span className="grid size-6 shrink-0 place-items-center rounded-full bg-brand-50 text-xs font-bold text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                                {index + 1}
                            </span>
                            {step}
                        </li>
                    ))}
                </ol>
            )}
        </div>
    );
}

function CopyBox({ label, value, display, hint }: { label: string; value: string; display?: string; hint?: string }) {
    return (
        <div className="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200/70 dark:bg-white/5 dark:ring-white/10">
            <p className="text-xs text-slate-500 dark:text-slate-400">{label}</p>
            <div className="mt-1 flex items-center justify-between gap-2">
                <span className="font-mono text-lg font-bold tracking-wide">{display ?? value}</span>
                <CopyButton value={value} />
            </div>
            {hint && <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">{hint}</p>}
        </div>
    );
}

function Card({ title, icon, children }: { title?: string; icon?: ReactNode; children: ReactNode }) {
    return (
        <section className="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200/80 sm:p-6 dark:bg-white/[0.03] dark:ring-white/10">
            {title && (
                <h2 className="mb-5 flex items-center gap-2.5 font-bold">
                    <span className="text-brand-500">{icon}</span>
                    {title}
                </h2>
            )}
            {children}
        </section>
    );
}

function Row({ label, value, mono }: { label: string; value: string; mono?: boolean }) {
    return (
        <div className="flex justify-between gap-4">
            <dt className="shrink-0 text-slate-500 dark:text-slate-400">{label}</dt>
            <dd className={cn('truncate text-right font-medium', mono && 'font-mono')}>{value}</dd>
        </div>
    );
}
