import { Logo } from '@/components/store/logo';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { useTheme } from '@/lib/theme';
import { cn, useShared } from '@/lib/utils';
import { Link, router } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import { GitFork, LogIn, Moon, ReceiptText, Search, Sun, UserRound } from 'lucide-react';

export function Header({ onSearch }: { onSearch: () => void }) {
    const t = useT();
    const { store, showcase, customer } = useShared();

    return (
        <header className="sticky top-0 z-40 border-b border-slate-200/70 bg-white/75 backdrop-blur-xl dark:border-white/5 dark:bg-ink-950/70">
            <div className="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
                <Link href={route('home')} className="shrink-0" aria-label={store.name}>
                    <Logo store={store} />
                </Link>

                <button
                    type="button"
                    onClick={onSearch}
                    className="mx-auto hidden h-10 w-full max-w-md items-center gap-3 rounded-xl bg-slate-100 px-3.5 text-sm text-slate-500 ring-1 ring-transparent transition hover:bg-white hover:ring-slate-200 md:flex dark:bg-white/5 dark:text-slate-400 dark:hover:bg-white/10 dark:hover:ring-white/10"
                >
                    <Search className="size-4" />
                    <span className="flex-1 text-left">{t('Search games, pulsa or vouchers')}</span>
                    <kbd className="rounded-md bg-white px-1.5 py-0.5 font-sans text-[11px] font-semibold text-slate-400 ring-1 ring-slate-200 dark:bg-white/10 dark:ring-white/10">
                        Ctrl K
                    </kbd>
                </button>

                <nav className="ml-auto flex items-center gap-1 md:ml-0">
                    <button
                        type="button"
                        onClick={onSearch}
                        className="grid size-10 place-items-center rounded-xl text-slate-600 transition hover:bg-slate-100 md:hidden dark:text-slate-300 dark:hover:bg-white/10"
                        aria-label={t('Search')}
                    >
                        <Search className="size-5" />
                    </button>
                    <Link
                        href={route('invoices.lookup')}
                        className="hidden h-10 items-center gap-2 rounded-xl px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 sm:inline-flex dark:text-slate-200 dark:hover:bg-white/10"
                    >
                        <ReceiptText className="size-4" />
                        {t('Check order')}
                    </Link>
                    {showcase?.repository_url && (
                        <a
                            href={showcase.repository_url}
                            target="_blank"
                            rel="noreferrer"
                            className="hidden h-10 items-center gap-2 rounded-xl px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 lg:inline-flex dark:text-slate-200 dark:hover:bg-white/10"
                        >
                            <GitFork className="size-4" />
                            {t('Source code')}
                        </a>
                    )}
                    <LocaleSwitch />
                    <ThemeToggle />
                    {customer ? (
                        <Link
                            href={route('customer.account')}
                            className="ml-1 inline-flex h-10 items-center gap-2 rounded-xl bg-brand-50 px-3 text-sm font-semibold text-brand-700 ring-1 ring-brand-100 transition hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-200 dark:ring-brand-500/20 dark:hover:bg-brand-500/25"
                        >
                            <UserRound className="size-4" />
                            <span className="hidden max-w-32 truncate sm:inline">{customer.name}</span>
                        </Link>
                    ) : (
                        <Link
                            href={route('customer.login')}
                            className="ml-1 inline-flex h-10 items-center gap-2 rounded-xl bg-brand-600 px-3.5 text-sm font-semibold text-white shadow-md shadow-brand-500/25 transition hover:bg-brand-700"
                        >
                            <LogIn className="size-4" />
                            <span className="hidden sm:inline">{t('Sign in')}</span>
                        </Link>
                    )}
                </nav>
            </div>
        </header>
    );
}

export function ThemeToggle({ className }: { className?: string }) {
    const { theme, toggle } = useTheme();
    const t = useT();

    return (
        <button
            type="button"
            onClick={toggle}
            aria-label={t('Toggle dark mode')}
            className={cn(
                'relative grid size-10 place-items-center overflow-hidden rounded-xl text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10',
                className,
            )}
        >
            <AnimatePresence mode="wait" initial={false}>
                <motion.span
                    key={theme}
                    initial={{ y: 16, opacity: 0, rotate: -40 }}
                    animate={{ y: 0, opacity: 1, rotate: 0 }}
                    exit={{ y: -16, opacity: 0, rotate: 40 }}
                    transition={{ duration: 0.2 }}
                >
                    {theme === 'dark' ? <Moon className="size-5" /> : <Sun className="size-5" />}
                </motion.span>
            </AnimatePresence>
        </button>
    );
}

export function LocaleSwitch({ className }: { className?: string }) {
    const t = useT();
    const { locale, locales } = useShared();
    const next = locales[(locales.indexOf(locale) + 1) % locales.length];

    if (locales.length < 2) {
        return null;
    }

    return (
        <button
            type="button"
            onClick={() => router.post(route('locale'), { locale: next }, { preserveScroll: true })}
            className={cn(
                'grid h-10 min-w-10 place-items-center rounded-xl px-2 text-xs font-bold tracking-wider text-slate-600 uppercase transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10',
                className,
            )}
            aria-label={t('Language: :locale', { locale: locale.toUpperCase() })}
            title={next.toUpperCase()}
        >
            {locale}
        </button>
    );
}
