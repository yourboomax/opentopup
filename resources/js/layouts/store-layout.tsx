import { Footer } from '@/components/store/footer';
import { Header } from '@/components/store/header';
import { SearchPalette } from '@/components/store/search-palette';
import { FlashToast } from '@/components/ui/flash-toast';
import { useT } from '@/lib/i18n';
import { useShared } from '@/lib/utils';
import { AnimatePresence, motion } from 'framer-motion';
import { Megaphone, MessageCircle, X } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';

export default function StoreLayout({ children }: { children: ReactNode }) {
    const [searchOpen, setSearchOpen] = useState(false);

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                setSearchOpen(true);
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    return (
        <div className="relative min-h-screen overflow-x-clip">
            <BackgroundGlow />
            <Announcement />
            <Header onSearch={() => setSearchOpen(true)} />
            <main className="relative">{children}</main>
            <Footer />
            <SupportButton />
            <SearchPalette open={searchOpen} onClose={() => setSearchOpen(false)} />
            <FlashToast />
        </div>
    );
}

function BackgroundGlow() {
    return (
        <div aria-hidden className="pointer-events-none absolute inset-x-0 top-0 -z-0 h-[640px] overflow-hidden">
            <div className="absolute -top-48 left-1/2 h-[520px] w-[900px] -translate-x-1/2 rounded-full bg-brand-500/20 blur-[120px] dark:bg-brand-500/25" />
            <div className="absolute top-20 -right-40 h-[360px] w-[480px] rounded-full bg-accent-500/15 blur-[110px] dark:bg-accent-500/10" />
        </div>
    );
}

function Announcement() {
    const { store } = useShared();
    const [hidden, setHidden] = useState(false);

    return (
        <AnimatePresence initial={false}>
            {store.announcement && !hidden && (
                <motion.div
                    exit={{ height: 0, opacity: 0 }}
                    className="relative z-50 overflow-hidden bg-gradient-to-r from-brand-600 via-brand-500 to-accent-500 text-white"
                >
                    <div className="mx-auto flex max-w-7xl items-center gap-3 px-4 py-2 text-xs font-medium sm:px-6 sm:text-sm lg:px-8">
                        <Megaphone className="size-4 shrink-0" />
                        <p className="flex-1">{store.announcement}</p>
                        <button
                            type="button"
                            onClick={() => setHidden(true)}
                            aria-label="Dismiss"
                            className="opacity-80 hover:opacity-100"
                        >
                            <X className="size-4" />
                        </button>
                    </div>
                </motion.div>
            )}
        </AnimatePresence>
    );
}

function SupportButton() {
    const { store } = useShared();
    const t = useT();

    if (!store.support_whatsapp) {
        return null;
    }

    return (
        <motion.a
            href={`https://wa.me/${store.support_whatsapp}`}
            target="_blank"
            rel="noreferrer"
            aria-label={t('Customer support')}
            initial={{ scale: 0 }}
            animate={{ scale: 1 }}
            whileHover={{ scale: 1.08 }}
            transition={{ delay: 0.6, type: 'spring' }}
            className="fixed right-5 bottom-5 z-30 grid size-13 place-items-center rounded-full bg-emerald-500 text-white shadow-xl shadow-emerald-500/30 max-lg:bottom-24"
        >
            <MessageCircle className="size-6" />
        </motion.a>
    );
}
