import StoreLayout from '@/layouts/store-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { cn, formatDateTime, useShared } from '@/lib/utils';
import { Head, Link } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import {
    ChevronDown,
    CircleHelp,
    MessageCircle,
    RotateCcw,
    ScrollText,
    ShieldCheck,
    type LucideIcon,
} from 'lucide-react';
import { useState, type ReactNode } from 'react';

type Slug = 'terms' | 'privacy' | 'refund-policy' | 'faq';

interface PageProps {
    page: {
        slug: Slug;
        title: string;
        html: string | null;
        faq: { intro: string; items: { question: string; answer: string }[] } | null;
        updated_at: string | null;
    };
}

const pages: { slug: Slug; label: string; icon: LucideIcon }[] = [
    { slug: 'faq', label: 'FAQ', icon: CircleHelp },
    { slug: 'terms', label: 'Terms and conditions', icon: ScrollText },
    { slug: 'privacy', label: 'Privacy policy', icon: ShieldCheck },
    { slug: 'refund-policy', label: 'Refund policy', icon: RotateCcw },
];

/*
 * The HTML comes from StorePages::html(), which renders Markdown with raw
 * HTML stripped and unsafe links refused, so it is safe to inject.
 */
const prose =
    'prose prose-slate max-w-none dark:prose-invert prose-headings:font-display prose-headings:tracking-tight prose-a:font-semibold prose-a:text-brand-600 prose-a:no-underline hover:prose-a:underline dark:prose-a:text-brand-400';

export default function Page({ page }: PageProps) {
    const t = useT();
    const { store, locale } = useShared();
    const current = pages.find((item) => item.slug === page.slug) ?? pages[0];

    return (
        <>
            <Head title={page.title} />

            <div className="mx-auto grid max-w-6xl gap-8 px-4 pt-10 sm:px-6 lg:grid-cols-[240px_minmax(0,1fr)] lg:pt-14">
                <aside className="lg:sticky lg:top-24 lg:self-start">
                    <nav className="flex gap-2 overflow-x-auto pb-1 lg:flex-col lg:overflow-visible lg:pb-0">
                        {pages.map((item) => (
                            <Link
                                key={item.slug}
                                href={route('pages.show', { page: item.slug })}
                                className={cn(
                                    'flex shrink-0 items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition',
                                    item.slug === page.slug
                                        ? 'bg-brand-50 text-brand-700 ring-1 ring-brand-200 dark:bg-brand-500/15 dark:text-brand-300 dark:ring-brand-500/30'
                                        : 'text-slate-600 hover:bg-white hover:text-slate-900 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white',
                                )}
                            >
                                <item.icon className="size-4" />
                                {t(item.label)}
                            </Link>
                        ))}
                    </nav>
                </aside>

                <motion.article
                    key={page.slug}
                    initial={{ opacity: 0, y: 12 }}
                    animate={{ opacity: 1, y: 0 }}
                    className="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-200/80 sm:p-10 dark:bg-white/[0.03] dark:ring-white/10"
                >
                    <div className="grid size-12 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-500/30">
                        <current.icon className="size-6" />
                    </div>
                    <h1 className="mt-5 text-3xl font-extrabold tracking-tight sm:text-4xl">{page.title}</h1>
                    {page.updated_at && (
                        <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">
                            {t('Last updated :date', { date: formatDateTime(page.updated_at, locale) })}
                        </p>
                    )}

                    {page.faq ? (
                        <>
                            <div className={cn(prose, 'mt-4')} dangerouslySetInnerHTML={{ __html: page.faq.intro }} />
                            <div className="mt-8 space-y-3">
                                {page.faq.items.map((item, index) => (
                                    <FaqItem key={item.question} question={item.question} defaultOpen={index === 0}>
                                        <div className={prose} dangerouslySetInnerHTML={{ __html: item.answer }} />
                                    </FaqItem>
                                ))}
                            </div>
                        </>
                    ) : (
                        <div className={cn(prose, 'mt-6')} dangerouslySetInnerHTML={{ __html: page.html ?? '' }} />
                    )}

                    {store.support_whatsapp && (
                        <div className="mt-10 flex flex-col gap-4 rounded-2xl bg-slate-50 p-5 sm:flex-row sm:items-center sm:justify-between dark:bg-white/5">
                            <div>
                                <p className="font-display font-bold">{t('Still need help?')}</p>
                                <p className="text-sm text-slate-500 dark:text-slate-400">
                                    {t('Our team answers on WhatsApp.')}
                                </p>
                            </div>
                            <a
                                href={`https://wa.me/${store.support_whatsapp}`}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-emerald-500/25 transition hover:bg-emerald-600"
                            >
                                <MessageCircle className="size-4" />
                                {t('Chat on WhatsApp')}
                            </a>
                        </div>
                    )}
                </motion.article>
            </div>
        </>
    );
}

function FaqItem({ question, defaultOpen, children }: { question: string; defaultOpen: boolean; children: ReactNode }) {
    const [open, setOpen] = useState(defaultOpen);

    return (
        <div
            className={cn(
                'rounded-2xl ring-1 transition',
                open
                    ? 'bg-brand-50/50 ring-brand-200 dark:bg-brand-500/5 dark:ring-brand-500/30'
                    : 'ring-slate-200 dark:ring-white/10',
            )}
        >
            <button
                type="button"
                onClick={() => setOpen(!open)}
                aria-expanded={open}
                className="flex w-full items-center justify-between gap-4 px-5 py-4 text-left font-display font-bold"
            >
                {question}
                <ChevronDown
                    className={cn('size-5 shrink-0 text-slate-400 transition', open && 'rotate-180 text-brand-500')}
                />
            </button>
            <AnimatePresence initial={false}>
                {open && (
                    <motion.div
                        initial={{ height: 0, opacity: 0 }}
                        animate={{ height: 'auto', opacity: 1 }}
                        exit={{ height: 0, opacity: 0 }}
                        transition={{ duration: 0.2 }}
                        className="overflow-hidden"
                    >
                        <div className="px-5 pb-5">{children}</div>
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
}

Page.layout = (page: ReactNode) => <StoreLayout>{page}</StoreLayout>;
