import { buttonClass } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import type { StoreSettings } from '@/types';
import { Head } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { ArrowLeft } from 'lucide-react';

interface Props {
    status: number;
    store: StoreSettings;
}

/**
 * Rendered by the exception handler. It may run without the web middleware
 * (unknown URLs), so it only relies on the props it receives directly and
 * stays plain: a link home, no store layout.
 */
export default function Error({ status, store }: Props) {
    const t = useT();

    const messages: Record<number, [string, string]> = {
        403: [t('Not allowed'), t('You do not have access to this page.')],
        404: [t('Page not found'), t('The page you are looking for does not exist or was moved.')],
        429: [t('Slow down'), t('Too many requests. Please wait a minute and try again.')],
        500: [t('Something went wrong'), t('We hit an error on our side. Please try again in a moment.')],
        503: [t('Be right back'), t('The store is under maintenance. Please check back soon.')],
    };

    const [title, description] = messages[status] ?? messages[500];

    return (
        <>
            <Head title={title} />
            <div className="relative grid min-h-screen place-items-center overflow-hidden px-6">
                <div className="absolute top-1/4 left-1/2 h-96 w-[700px] -translate-x-1/2 rounded-full bg-brand-500/20 blur-[120px]" />
                <motion.div
                    initial={{ opacity: 0, y: 20 }}
                    animate={{ opacity: 1, y: 0 }}
                    className="relative text-center"
                >
                    <p className="bg-gradient-to-br from-brand-500 to-accent-500 bg-clip-text font-display text-8xl font-black tracking-tighter text-transparent sm:text-9xl">
                        {status}
                    </p>
                    <h1 className="mt-4 text-2xl font-extrabold tracking-tight">{title}</h1>
                    <p className="mx-auto mt-2 max-w-md text-slate-500 dark:text-slate-400">{description}</p>
                    <a href={route('home')} className={buttonClass('primary', 'lg', 'mt-8')}>
                        <ArrowLeft className="size-4" />
                        {t('Back to home')}
                    </a>
                    <p className="mt-10 text-xs text-slate-400">{store?.name}</p>
                </motion.div>
            </div>
        </>
    );
}
