import { FlashSaleShelf, type FlashSaleItem } from '@/components/store/flash-sale';
import { HeroSlider } from '@/components/store/hero-slider';
import { CategoryIcon } from '@/components/store/icons';
import { ProductCard, ProductTile } from '@/components/store/product-card';
import { Showcase } from '@/components/store/showcase';
import { Button } from '@/components/ui/button';
import StoreLayout from '@/layouts/store-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { cn, useShared } from '@/lib/utils';
import type { Banner, Category, ProductCard as Product } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import {
    ArrowRight,
    BadgePercent,
    CreditCard,
    Flame,
    Headphones,
    LayoutGrid,
    MousePointerClick,
    PackageCheck,
    ReceiptText,
    ShieldCheck,
    UserRound,
    Zap,
} from 'lucide-react';
import { useMemo, useState, type ReactNode } from 'react';

const PAGE_SIZE = 30;

interface Props {
    banners: Banner[];
    categories: Category[];
    products: Product[];
    flashSale: FlashSaleItem[];
}

export default function Home({ banners, categories, products, flashSale }: Props) {
    const t = useT();
    const { store } = useShared();
    const [category, setCategory] = useState<number | null>(null);
    const [limit, setLimit] = useState(PAGE_SIZE);

    // Large supplier catalogs have hundreds of products, render them in
    // pages so the first paint stays quick.
    const pick = (id: number | null) => {
        setCategory(id);
        setLimit(PAGE_SIZE);
    };

    const popular = useMemo(() => products.filter((product) => product.is_popular).slice(0, 9), [products]);
    const visible = useMemo(
        () => (category === null ? products : products.filter((product) => product.category_id === category)),
        [products, category],
    );

    return (
        <>
            <Head title={store.tagline ?? ''} />

            <section className="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                <HeroSlider banners={banners} />
            </section>

            <section className="mx-auto mt-6 grid max-w-7xl grid-cols-2 gap-3 px-4 sm:px-6 lg:grid-cols-4 lg:px-8">
                <Perk
                    icon={<Zap className="size-5" />}
                    title={t('Instant delivery')}
                    text={t('Most orders arrive in seconds')}
                />
                <Perk
                    icon={<ShieldCheck className="size-5" />}
                    title={t('Secure payment')}
                    text={t('Verified automatically')}
                />
                <Perk icon={<BadgePercent className="size-5" />} title={t('Fair prices')} text={t('No hidden fees')} />
                <Perk
                    icon={<Headphones className="size-5" />}
                    title={t('Open 24/7')}
                    text={t('Support whenever you need it')}
                />
            </section>

            <FlashSaleShelf items={flashSale} />

            {popular.length > 0 && (
                <section className="mx-auto mt-14 max-w-7xl px-4 sm:px-6 lg:px-8">
                    <SectionHeading
                        icon={<Flame className="size-5 fill-accent-500 text-accent-500" />}
                        title={t('Popular right now')}
                        subtitle={t('What other players are buying today.')}
                    />
                    <motion.div
                        initial="hidden"
                        whileInView="show"
                        viewport={{ once: true, margin: '-60px' }}
                        variants={{ show: { transition: { staggerChildren: 0.05 } } }}
                        className="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        {popular.map((product, index) => (
                            <motion.div
                                key={product.id}
                                variants={{ hidden: { opacity: 0, y: 16 }, show: { opacity: 1, y: 0 } }}
                            >
                                <ProductTile product={product} rank={index + 1} />
                            </motion.div>
                        ))}
                    </motion.div>
                </section>
            )}

            <section id="catalog" className="mx-auto mt-16 max-w-7xl scroll-mt-24 px-4 sm:px-6 lg:px-8">
                <SectionHeading
                    icon={<LayoutGrid className="size-5 text-brand-500" />}
                    title={t('All products')}
                    subtitle={t('Games, pulsa, data, e-wallets and PLN tokens in one place.')}
                />

                <div className="-mx-4 mt-6 scrollbar-none flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
                    <CategoryPill active={category === null} onClick={() => pick(null)}>
                        <LayoutGrid className="size-4" />
                        {t('All')}
                    </CategoryPill>
                    {categories.map((item) => (
                        <CategoryPill key={item.id} active={category === item.id} onClick={() => pick(item.id)}>
                            <CategoryIcon name={item.icon} className="size-4" />
                            {item.name}
                        </CategoryPill>
                    ))}
                </div>

                <motion.div
                    layout
                    className="mt-6 grid grid-cols-3 gap-x-3 gap-y-6 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 lg:gap-x-5"
                >
                    <AnimatePresence mode="popLayout">
                        {visible.slice(0, limit).map((product) => (
                            <motion.div
                                key={product.id}
                                layout
                                initial={{ opacity: 0, scale: 0.92 }}
                                animate={{ opacity: 1, scale: 1 }}
                                exit={{ opacity: 0, scale: 0.92 }}
                                transition={{ duration: 0.25 }}
                            >
                                <ProductCard product={product} />
                            </motion.div>
                        ))}
                    </AnimatePresence>
                </motion.div>

                {visible.length > limit && (
                    <div className="mt-10 text-center">
                        <Button variant="secondary" onClick={() => setLimit((current) => current + PAGE_SIZE)}>
                            {t('Show more')}
                            <span className="text-slate-400">({visible.length - limit})</span>
                        </Button>
                    </div>
                )}
            </section>

            <Showcase />

            <HowItWorks />

            <section className="mx-auto mt-20 max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="relative overflow-hidden rounded-3xl bg-ink-900 px-6 py-10 text-white sm:px-12 dark:bg-white/[0.04] dark:ring-1 dark:ring-white/10">
                    <div className="absolute inset-0 bg-dots text-white opacity-10" />
                    <div className="absolute -right-20 -bottom-24 size-72 rounded-full bg-brand-500/40 blur-3xl" />
                    <div className="relative flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
                        <div>
                            <h2 className="text-2xl font-extrabold tracking-tight sm:text-3xl">
                                {t('Already ordered?')}
                            </h2>
                            <p className="mt-2 max-w-lg text-slate-300">
                                {t('Track payment and delivery with your invoice number, no account needed.')}
                            </p>
                        </div>
                        <Link
                            href={route('invoices.lookup')}
                            className="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-slate-900 transition hover:gap-3"
                        >
                            <ReceiptText className="size-4" />
                            {t('Check order')}
                            <ArrowRight className="size-4" />
                        </Link>
                    </div>
                </div>
            </section>
        </>
    );
}

Home.layout = (page: ReactNode) => <StoreLayout>{page}</StoreLayout>;

function Perk({ icon, title, text }: { icon: ReactNode; title: string; text: string }) {
    return (
        <div className="flex items-center gap-3 rounded-2xl bg-white/70 p-3.5 ring-1 ring-slate-200/70 backdrop-blur dark:bg-white/[0.04] dark:ring-white/10">
            <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                {icon}
            </span>
            <span className="min-w-0">
                <span className="block text-sm leading-tight font-bold">{title}</span>
                <span className="mt-0.5 line-clamp-2 block text-xs text-slate-500 dark:text-slate-400">{text}</span>
            </span>
        </div>
    );
}

function SectionHeading({ icon, title, subtitle }: { icon: ReactNode; title: string; subtitle: string }) {
    return (
        <div>
            <h2 className="flex items-center gap-2 text-xl font-extrabold tracking-tight sm:text-2xl">
                {icon}
                {title}
            </h2>
            <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{subtitle}</p>
        </div>
    );
}

function CategoryPill({ active, onClick, children }: { active: boolean; onClick: () => void; children: ReactNode }) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={cn(
                'relative inline-flex h-10 shrink-0 items-center gap-2 rounded-full px-4 text-sm font-semibold transition',
                active
                    ? 'text-white'
                    : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-slate-900 dark:bg-white/5 dark:text-slate-300 dark:ring-white/10 dark:hover:text-white',
            )}
        >
            {active && (
                <motion.span
                    layoutId="category-pill"
                    className="absolute inset-0 rounded-full bg-gradient-to-r from-brand-500 to-brand-600 shadow-lg shadow-brand-500/30"
                    transition={{ type: 'spring', stiffness: 500, damping: 36 }}
                />
            )}
            <span className="relative flex items-center gap-2">{children}</span>
        </button>
    );
}

function HowItWorks() {
    const t = useT();
    const steps = [
        {
            icon: MousePointerClick,
            title: t('Pick a product'),
            text: t('Choose a game or service and the amount you want.'),
        },
        { icon: UserRound, title: t('Enter your ID'), text: t('Type your user ID or phone number, double check it.') },
        {
            icon: CreditCard,
            title: t('Pay your way'),
            text: t('QRIS, e-wallet or bank transfer. Fees are shown upfront.'),
        },
        { icon: PackageCheck, title: t('Done'), text: t('Your order is delivered and the invoice updates live.') },
    ];

    return (
        <section className="mx-auto mt-20 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div className="text-center">
                <h2 className="text-2xl font-extrabold tracking-tight sm:text-3xl">{t('Top up in four steps')}</h2>
                <p className="mt-2 text-slate-500 dark:text-slate-400">{t('No sign up. No waiting in line.')}</p>
            </div>
            <div className="relative mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <div className="absolute top-7 right-[12%] left-[12%] hidden h-px bg-gradient-to-r from-transparent via-brand-300 to-transparent lg:block dark:via-brand-500/40" />
                {steps.map(({ icon: Icon, title, text }, index) => (
                    <motion.div
                        key={title}
                        initial={{ opacity: 0, y: 20 }}
                        whileInView={{ opacity: 1, y: 0 }}
                        viewport={{ once: true }}
                        transition={{ delay: index * 0.08 }}
                        className="relative text-center"
                    >
                        <div className="relative mx-auto grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-500/30">
                            <Icon className="size-6" />
                            <span className="absolute -top-2 -right-2 grid size-6 place-items-center rounded-full bg-accent-500 text-xs font-bold text-white ring-4 ring-slate-50 dark:ring-ink-950">
                                {index + 1}
                            </span>
                        </div>
                        <h3 className="mt-4 font-bold">{title}</h3>
                        <p className="mx-auto mt-1 max-w-xs text-sm text-slate-500 dark:text-slate-400">{text}</p>
                    </motion.div>
                ))}
            </div>
        </section>
    );
}
