import { LocaleSwitch, ThemeToggle } from '@/components/store/header';
import { Logo } from '@/components/store/logo';
import { FlashToast } from '@/components/ui/flash-toast';
import { useT } from '@/lib/i18n';
import { isCurrent, route } from '@/lib/route';
import { cn, useShared } from '@/lib/utils';
import { Link, router } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import {
    CreditCard,
    ExternalLink,
    FileText,
    FolderTree,
    GalleryHorizontalEnd,
    LayoutDashboard,
    LogOut,
    Menu,
    Package,
    ReceiptText,
    Settings,
    TicketPercent,
    UsersRound,
    X,
    type LucideIcon,
} from 'lucide-react';
import { useState, type ReactNode } from 'react';

const navigation: { label: string; route: string; match: string; icon: LucideIcon }[] = [
    { label: 'Dashboard', route: 'admin.dashboard', match: 'admin.dashboard', icon: LayoutDashboard },
    { label: 'Orders', route: 'admin.orders.index', match: 'admin.orders.*', icon: ReceiptText },
    { label: 'Members', route: 'admin.customers.index', match: 'admin.customers.*', icon: UsersRound },
    { label: 'Products', route: 'admin.products.index', match: 'admin.products.*', icon: Package },
    { label: 'Categories', route: 'admin.categories.index', match: 'admin.categories.*', icon: FolderTree },
    {
        label: 'Payment methods',
        route: 'admin.payment-methods.index',
        match: 'admin.payment-methods.*',
        icon: CreditCard,
    },
    { label: 'Banners', route: 'admin.banners.index', match: 'admin.banners.*', icon: GalleryHorizontalEnd },
    { label: 'Promo codes', route: 'admin.promo-codes.index', match: 'admin.promo-codes.*', icon: TicketPercent },
    { label: 'Pages', route: 'admin.pages.index', match: 'admin.pages.*', icon: FileText },
    { label: 'Settings', route: 'admin.settings.edit', match: 'admin.settings.*', icon: Settings },
];

export default function AdminLayout({ children }: { children: ReactNode }) {
    const [open, setOpen] = useState(false);
    const t = useT();

    return (
        <div className="min-h-screen bg-slate-100/70 dark:bg-ink-950">
            <aside className="fixed inset-y-0 left-0 z-40 hidden w-64 lg:block">
                <Sidebar />
            </aside>

            <AnimatePresence>
                {open && (
                    <div className="fixed inset-0 z-50 lg:hidden">
                        <motion.div
                            className="absolute inset-0 bg-slate-950/50 backdrop-blur-sm"
                            initial={{ opacity: 0 }}
                            animate={{ opacity: 1 }}
                            exit={{ opacity: 0 }}
                            onClick={() => setOpen(false)}
                        />
                        <motion.div
                            className="absolute inset-y-0 left-0 w-72"
                            initial={{ x: '-100%' }}
                            animate={{ x: 0 }}
                            exit={{ x: '-100%' }}
                            transition={{ type: 'spring', stiffness: 380, damping: 36 }}
                        >
                            <Sidebar onNavigate={() => setOpen(false)} />
                            <button
                                type="button"
                                onClick={() => setOpen(false)}
                                className="absolute top-5 -right-12 grid size-9 place-items-center rounded-full bg-white text-slate-700"
                                aria-label={t('Close menu')}
                            >
                                <X className="size-5" />
                            </button>
                        </motion.div>
                    </div>
                )}
            </AnimatePresence>

            <div className="lg:pl-64">
                <header className="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200/70 bg-white/80 px-4 backdrop-blur-xl lg:hidden dark:border-white/5 dark:bg-ink-950/80">
                    <button
                        type="button"
                        onClick={() => setOpen(true)}
                        className="grid size-10 place-items-center rounded-xl hover:bg-slate-100 dark:hover:bg-white/10"
                        aria-label={t('Open menu')}
                    >
                        <Menu className="size-5" />
                    </button>
                    <span className="font-bold">Admin</span>
                    <LocaleSwitch className="ml-auto" />
                    <ThemeToggle />
                </header>
                <main className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">{children}</main>
            </div>

            <FlashToast />
        </div>
    );
}

function Sidebar({ onNavigate }: { onNavigate?: () => void }) {
    const { store, auth } = useShared();
    const t = useT();

    return (
        <div className="flex h-full flex-col border-r border-slate-200/70 bg-white dark:border-white/5 dark:bg-ink-900">
            <div className="flex h-16 items-center justify-between gap-2 px-5">
                <Link href={route('admin.dashboard')} onClick={onNavigate}>
                    <Logo store={store} />
                </Link>
                <span className="rounded-md bg-brand-50 px-1.5 py-0.5 text-[10px] font-bold tracking-wider text-brand-700 uppercase dark:bg-brand-500/15 dark:text-brand-300">
                    Admin
                </span>
            </div>

            <nav className="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                {navigation.map((item) => {
                    const active = isCurrent(item.match);

                    return (
                        <Link
                            key={item.route}
                            href={route(item.route)}
                            onClick={onNavigate}
                            className={cn(
                                'relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition',
                                active
                                    ? 'text-brand-700 dark:text-white'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white',
                            )}
                        >
                            {active && (
                                <motion.span
                                    layoutId="admin-nav"
                                    className="absolute inset-0 rounded-xl bg-brand-50 ring-1 ring-brand-100 dark:bg-brand-500/15 dark:ring-brand-500/20"
                                    transition={{ type: 'spring', stiffness: 500, damping: 40 }}
                                />
                            )}
                            <item.icon className="relative size-4.5" />
                            <span className="relative">{t(item.label)}</span>
                        </Link>
                    );
                })}
            </nav>

            <div className="space-y-1 border-t border-slate-200/70 p-3 dark:border-white/5">
                {/* Toggles live here, the user row below is too narrow for two more buttons. */}
                <div className="flex items-center gap-1">
                    <a
                        href={route('home')}
                        target="_blank"
                        rel="noreferrer"
                        className="flex flex-1 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-white/5"
                    >
                        <ExternalLink className="size-4.5" />
                        {t('View store')}
                    </a>
                    <LocaleSwitch className="hidden lg:grid" />
                    <ThemeToggle className="hidden lg:grid" />
                </div>
                <div className="flex items-center gap-3 rounded-xl px-3 py-2">
                    <span className="grid size-8 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-accent-500 text-xs font-bold text-white">
                        {auth.user?.name.slice(0, 1)}
                    </span>
                    <span className="min-w-0 flex-1">
                        <span className="block truncate text-sm font-semibold">{auth.user?.name}</span>
                        <span className="block truncate text-xs text-slate-500">{auth.user?.email}</span>
                    </span>
                    <button
                        type="button"
                        onClick={() => router.post(route('admin.logout'))}
                        className="grid size-8 place-items-center rounded-lg text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10"
                        aria-label={t('Sign out')}
                        title={t('Sign out')}
                    >
                        <LogOut className="size-4" />
                    </button>
                </div>
            </div>
        </div>
    );
}
