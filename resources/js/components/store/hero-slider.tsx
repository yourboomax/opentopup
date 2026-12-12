import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Banner } from '@/types';
import { Link } from '@inertiajs/react';
import { AnimatePresence, motion, type PanInfo } from 'framer-motion';
import { ArrowRight, ChevronLeft, ChevronRight, Sparkles, Zap } from 'lucide-react';
import { useCallback, useEffect, useState, type ReactNode } from 'react';

const themes: Record<Banner['theme'], string> = {
    brand: 'from-brand-700 via-brand-500 to-accent-500',
    sunset: 'from-rose-600 via-orange-500 to-amber-400',
    ocean: 'from-sky-700 via-cyan-500 to-teal-400',
    forest: 'from-emerald-700 via-teal-600 to-cyan-600',
    night: 'from-slate-950 via-indigo-950 to-rose-900',
};

const AUTOPLAY_MS = 6500;

export function HeroSlider({ banners }: { banners: Banner[] }) {
    const [[index, direction], setState] = useState<[number, number]>([0, 0]);
    const [paused, setPaused] = useState(false);

    const go = useCallback(
        (step: number) => setState(([current]) => [(current + step + banners.length) % banners.length, step]),
        [banners.length],
    );

    useEffect(() => {
        if (paused || banners.length < 2) {
            return;
        }

        const timer = window.setTimeout(() => go(1), AUTOPLAY_MS);

        return () => window.clearTimeout(timer);
    }, [index, paused, go, banners.length]);

    if (banners.length === 0) {
        return null;
    }

    const onDragEnd = (_: unknown, info: PanInfo) => {
        if (Math.abs(info.offset.x) > 60) {
            go(info.offset.x < 0 ? 1 : -1);
        }
    };

    return (
        <div
            className="group relative h-[260px] overflow-hidden rounded-3xl shadow-2xl shadow-brand-900/20 sm:h-[320px] lg:h-[380px]"
            onMouseEnter={() => setPaused(true)}
            onMouseLeave={() => setPaused(false)}
        >
            <AnimatePresence initial={false} custom={direction}>
                <motion.div
                    key={banners[index].id}
                    custom={direction}
                    variants={{
                        enter: (dir: number) => ({ x: dir >= 0 ? '100%' : '-100%', opacity: 0.4 }),
                        center: { x: 0, opacity: 1 },
                        exit: (dir: number) => ({ x: dir >= 0 ? '-30%' : '30%', opacity: 0 }),
                    }}
                    initial="enter"
                    animate="center"
                    exit="exit"
                    transition={{ x: { type: 'spring', stiffness: 260, damping: 32 }, opacity: { duration: 0.3 } }}
                    drag="x"
                    dragConstraints={{ left: 0, right: 0 }}
                    dragElastic={0.2}
                    onDragEnd={onDragEnd}
                    className="absolute inset-0"
                >
                    <Slide banner={banners[index]} />
                </motion.div>
            </AnimatePresence>

            {banners.length > 1 && (
                <>
                    <div className="absolute bottom-4 left-6 z-10 flex gap-1.5 sm:left-10">
                        {banners.map((banner, i) => (
                            <button
                                key={banner.id}
                                type="button"
                                aria-label={`Slide ${i + 1}`}
                                onClick={() => setState([i, i > index ? 1 : -1])}
                                className="relative h-1.5 overflow-hidden rounded-full bg-white/30 transition-all"
                                style={{ width: i === index ? 32 : 10 }}
                            >
                                {i === index && (
                                    <motion.span
                                        key={`${index}-${paused}`}
                                        className="absolute inset-y-0 left-0 bg-white"
                                        initial={{ width: paused ? '100%' : '0%' }}
                                        animate={{ width: '100%' }}
                                        transition={{ duration: paused ? 0 : AUTOPLAY_MS / 1000, ease: 'linear' }}
                                    />
                                )}
                            </button>
                        ))}
                    </div>
                    <div className="absolute right-4 bottom-3 z-10 hidden gap-2 opacity-0 transition group-hover:opacity-100 sm:flex">
                        <ArrowButton label="Previous" onClick={() => go(-1)}>
                            <ChevronLeft className="size-5" />
                        </ArrowButton>
                        <ArrowButton label="Next" onClick={() => go(1)}>
                            <ChevronRight className="size-5" />
                        </ArrowButton>
                    </div>
                </>
            )}
        </div>
    );
}

function ArrowButton({ label, onClick, children }: { label: string; onClick: () => void; children: ReactNode }) {
    return (
        <button
            type="button"
            aria-label={label}
            onClick={onClick}
            className="grid size-9 place-items-center rounded-full bg-white/15 text-white ring-1 ring-white/25 backdrop-blur transition hover:bg-white/30"
        >
            {children}
        </button>
    );
}

function Slide({ banner }: { banner: Banner }) {
    const t = useT();

    return (
        <div className={cn('relative size-full overflow-hidden bg-gradient-to-br text-white', themes[banner.theme])}>
            {banner.image_url && (
                <img
                    src={banner.image_url}
                    alt=""
                    aria-hidden
                    className="absolute inset-y-0 right-0 h-full w-2/3 scale-125 object-cover opacity-40 mix-blend-luminosity blur-2xl"
                />
            )}
            <div className="absolute inset-0 bg-dots text-white opacity-[0.12]" />
            <div className="absolute -top-24 -left-24 size-72 rounded-full bg-white/20 blur-3xl" />
            <div className="absolute inset-0 bg-gradient-to-r from-black/40 via-black/10 to-transparent" />

            <div className="relative mx-auto flex h-full items-center px-6 sm:px-10 lg:px-14">
                <motion.div
                    initial={{ opacity: 0, y: 18 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ delay: 0.15, duration: 0.5 }}
                    className="max-w-[62%] sm:max-w-[55%]"
                >
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold ring-1 ring-white/25 backdrop-blur">
                        <Sparkles className="size-3.5" />
                        {t('Featured')}
                    </span>
                    <h2 className="mt-3 text-xl leading-tight font-extrabold tracking-tight text-balance sm:text-3xl lg:text-[2.6rem]">
                        {banner.title}
                    </h2>
                    {banner.subtitle && (
                        <p className="mt-2 line-clamp-2 text-sm text-white/85 sm:mt-3 sm:text-base">
                            {banner.subtitle}
                        </p>
                    )}
                    {banner.link && banner.cta_label && (
                        <Link
                            href={banner.link}
                            className="mt-4 inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-slate-900 shadow-xl transition hover:gap-3 sm:mt-6"
                        >
                            {banner.cta_label}
                            <ArrowRight className="size-4" />
                        </Link>
                    )}
                </motion.div>

                <div className="pointer-events-none absolute inset-y-0 right-4 flex items-center sm:right-10 lg:right-16">
                    {banner.image_url ? (
                        <motion.div
                            initial={{ opacity: 0, rotate: 12, x: 40 }}
                            animate={{ opacity: 1, rotate: 6, x: 0 }}
                            transition={{ delay: 0.1, type: 'spring', stiffness: 120, damping: 16 }}
                            className="relative"
                        >
                            <div className="absolute inset-4 rotate-[-14deg] rounded-3xl bg-white/20 ring-1 ring-white/30 backdrop-blur" />
                            <img
                                src={banner.image_url}
                                alt=""
                                className="relative aspect-[2/3] h-[190px] animate-float rounded-3xl object-cover shadow-2xl ring-4 ring-white/20 sm:h-[250px] lg:h-[300px]"
                            />
                        </motion.div>
                    ) : (
                        <motion.div
                            initial={{ opacity: 0, scale: 0.6 }}
                            animate={{ opacity: 1, scale: 1 }}
                            transition={{ delay: 0.1, type: 'spring', stiffness: 140, damping: 14 }}
                            className="relative grid size-36 place-items-center sm:size-52 lg:size-64"
                        >
                            <div className="absolute inset-0 animate-pulse rounded-full bg-white/15 blur-2xl" />
                            <div className="absolute inset-6 rounded-full bg-white/10 ring-1 ring-white/30" />
                            <Zap className="relative size-16 animate-float fill-amber-300 text-amber-200 drop-shadow-2xl sm:size-24 lg:size-28" />
                        </motion.div>
                    )}
                </div>
            </div>
        </div>
    );
}
