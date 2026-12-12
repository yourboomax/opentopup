import { CopyButton } from '@/components/ui/copy-button';
import { useT } from '@/lib/i18n';
import { useShared } from '@/lib/utils';
import { motion } from 'framer-motion';
import {
    ArrowUpRight,
    CreditCard,
    GitFork,
    Network,
    QrCode,
    Scale,
    ShieldCheck,
    Terminal,
    Webhook,
} from 'lucide-react';
import type { ReactNode } from 'react';

/**
 * Only rendered when STORE_SHOWCASE=true, for the public demo: how to get
 * the source code, and the partner that supplies the demo catalog.
 */
export function Showcase() {
    const { showcase } = useShared();

    if (!showcase) {
        return null;
    }

    return (
        <>
            {showcase.repository_url && <CloneRepo url={showcase.repository_url} />}
            <Partner />
        </>
    );
}

function CloneRepo({ url }: { url: string }) {
    const t = useT();
    const command = `git clone ${url}.git`;

    return (
        <section className="mx-auto mt-20 max-w-7xl px-4 sm:px-6 lg:px-8">
            <motion.div
                initial={{ opacity: 0, y: 24 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true }}
                className="relative overflow-hidden rounded-3xl bg-ink-950 p-6 text-white ring-1 ring-white/10 sm:p-10"
            >
                <div className="absolute inset-0 bg-dots text-white opacity-[0.07]" />
                <div className="absolute -top-32 -left-20 size-96 rounded-full bg-brand-500/30 blur-3xl" />
                <div className="absolute -right-24 -bottom-32 size-96 rounded-full bg-accent-500/20 blur-3xl" />

                <div className="relative grid items-center gap-10 lg:grid-cols-2">
                    <div>
                        <span className="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold ring-1 ring-white/15">
                            <Scale className="size-3.5" />
                            {t('Open source, MIT license')}
                        </span>
                        <h2 className="mt-4 text-3xl font-extrabold tracking-tight text-balance sm:text-4xl">
                            {t('Like this store? Clone it and make it yours.')}
                        </h2>
                        <p className="mt-3 max-w-lg text-slate-300">
                            {t(
                                'Laravel 12, React, Inertia and Tailwind. Checkout, invoices, admin panel, payment gateways and H2H providers are all included.',
                            )}
                        </p>
                        <div className="mt-6 flex flex-wrap gap-3">
                            <a
                                href={url}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-slate-900 transition hover:gap-3"
                            >
                                <GitFork className="size-4" />
                                {t('View on GitHub')}
                                <ArrowUpRight className="size-4" />
                            </a>
                        </div>
                    </div>

                    <div className="rounded-2xl bg-black/50 ring-1 ring-white/10 backdrop-blur">
                        <div className="flex items-center gap-1.5 border-b border-white/10 px-4 py-3">
                            <span className="size-2.5 rounded-full bg-rose-400/80" />
                            <span className="size-2.5 rounded-full bg-amber-400/80" />
                            <span className="size-2.5 rounded-full bg-emerald-400/80" />
                            <Terminal className="ml-auto size-4 text-slate-500" />
                        </div>
                        <div className="space-y-2 p-5 font-mono text-[13px] leading-relaxed">
                            <div className="flex items-start justify-between gap-3">
                                <p className="break-all">
                                    <span className="text-emerald-400">$</span> {command}
                                </p>
                                <span className="-mt-1 text-slate-400">
                                    <CopyButton value={command} />
                                </span>
                            </div>
                            <p className="text-slate-400">
                                <span className="text-emerald-400">$</span> composer run setup
                            </p>
                            <p className="text-slate-400">
                                <span className="text-emerald-400">$</span> php artisan serve
                            </p>
                            <p className="pt-2 text-slate-500"># {t('Store ready at http://127.0.0.1:8000')}</p>
                        </div>
                    </div>
                </div>
            </motion.div>
        </section>
    );
}

function Partner() {
    const t = useT();
    const { showcase } = useShared();
    const partner = showcase!.partner;

    return (
        <section className="mx-auto mt-16 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div className="text-center">
                <p className="text-xs font-bold tracking-[0.2em] text-brand-600 uppercase dark:text-brand-400">
                    {t('Powered by :name', { name: partner.name })}
                </p>
                <h2 className="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">
                    {t('Stock and payments for your own top up store')}
                </h2>
                <p className="mx-auto mt-2 max-w-2xl text-slate-500 dark:text-slate-400">
                    {t(
                        'Every product in this demo comes live from the :name catalog. Plug the same API into your store.',
                        { name: partner.name },
                    )}
                </p>
            </div>

            <div className="mt-8 grid gap-5 md:grid-cols-2">
                <PartnerCard
                    icon={<Network className="size-6" />}
                    title={t('H2H supplier API')}
                    text={t(
                        'Games, pulsa, PLN tokens and premium apps at reseller prices. Orders go through one API, the result comes back by webhook.',
                    )}
                    points={[
                        {
                            icon: <ShieldCheck className="size-4" />,
                            label: t('Free Development mode with test balance'),
                        },
                        { icon: <Webhook className="size-4" />, label: t('Signed webhooks and nickname check') },
                    ]}
                    primary={{ label: t('See the H2H API'), href: partner.api_url }}
                    secondary={{ label: t('API docs'), href: partner.docs_url }}
                />
                <PartnerCard
                    icon={<CreditCard className="size-6" />}
                    title={t('Ready to use payment gateway')}
                    text={t(
                        'Accept QRIS, virtual accounts, convenience stores and e-wallets without registering your own merchant account.',
                    )}
                    points={[
                        { icon: <QrCode className="size-4" />, label: t('Payments are checked automatically') },
                        { icon: <ShieldCheck className="size-4" />, label: t('No merchant paperwork to wait for') },
                    ]}
                    primary={{ label: t('Ask about the payment gateway'), href: partner.payment_url }}
                    secondary={{ label: partner.name, href: partner.url }}
                />
            </div>
        </section>
    );
}

function PartnerCard({
    icon,
    title,
    text,
    points,
    primary,
    secondary,
}: {
    icon: ReactNode;
    title: string;
    text: string;
    points: { icon: ReactNode; label: string }[];
    primary: { label: string; href: string };
    secondary: { label: string; href: string };
}) {
    return (
        <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true }}
            whileHover={{ y: -4 }}
            className="group relative overflow-hidden rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200/80 transition-shadow hover:shadow-xl hover:shadow-brand-500/10 sm:p-8 dark:bg-white/[0.03] dark:ring-white/10"
        >
            <div className="absolute -top-16 -right-16 size-48 rounded-full bg-brand-500/10 blur-2xl transition group-hover:bg-brand-500/20" />
            <span className="relative grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-500/30">
                {icon}
            </span>
            <h3 className="relative mt-5 text-xl font-bold">{title}</h3>
            <p className="relative mt-2 text-sm leading-relaxed text-slate-500 dark:text-slate-400">{text}</p>
            <ul className="relative mt-4 space-y-2">
                {points.map((point) => (
                    <li
                        key={point.label}
                        className="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300"
                    >
                        <span className="text-emerald-500">{point.icon}</span>
                        {point.label}
                    </li>
                ))}
            </ul>
            <div className="relative mt-6 flex flex-wrap gap-3">
                <a
                    href={primary.href}
                    target="_blank"
                    rel="noreferrer"
                    className="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-brand-500 to-brand-600 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-brand-500/25 transition hover:gap-2.5"
                >
                    {primary.label}
                    <ArrowUpRight className="size-4" />
                </a>
                <a
                    href={secondary.href}
                    target="_blank"
                    rel="noreferrer"
                    className="inline-flex items-center gap-1.5 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 ring-1 ring-slate-200 transition hover:bg-slate-50 dark:text-slate-300 dark:ring-white/10 dark:hover:bg-white/5"
                >
                    {secondary.label}
                </a>
            </div>
        </motion.div>
    );
}
