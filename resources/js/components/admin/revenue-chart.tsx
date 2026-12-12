import { useT } from '@/lib/i18n';
import { rupiah, useShared } from '@/lib/utils';
import { useState } from 'react';

interface Point {
    date: string;
    revenue: number;
    orders: number;
}

const HEIGHT = 220;
const BAR_GAP = 6;

function niceMax(value: number): number {
    if (value <= 0) {
        return 100000;
    }

    const magnitude = 10 ** Math.floor(Math.log10(value));

    return Math.ceil(value / magnitude) * magnitude;
}

/**
 * One series, one hue (the brand color), so no legend. Order counts would
 * need a second scale, they live in the tooltip instead of a second axis.
 */
export function RevenueChart({ data }: { data: Point[] }) {
    const [hover, setHover] = useState<number | null>(null);
    const t = useT();
    const { locale } = useShared();
    const intlLocale = locale === 'id' ? 'id-ID' : 'en-GB';
    // Compact notation gives "1,5 jt" / "250 rb" in Indonesian and "1.5M" / "250K" in English.
    const shortRupiah = new Intl.NumberFormat(locale === 'id' ? 'id-ID' : 'en-US', {
        notation: 'compact',
        maximumFractionDigits: 1,
    });
    const max = niceMax(Math.max(...data.map((point) => point.revenue)));
    const ticks = [0, 0.5, 1].map((ratio) => max * ratio);
    const label = (date: string) => new Date(date).toLocaleDateString(intlLocale, { day: 'numeric', month: 'short' });

    return (
        <div className="relative">
            <div className="flex">
                <div className="relative w-14 shrink-0" style={{ height: HEIGHT }}>
                    {ticks.map((tick) => (
                        <span
                            key={tick}
                            className="absolute right-3 -translate-y-1/2 text-[11px] text-slate-400 tabular-nums"
                            style={{ top: HEIGHT - (tick / max) * HEIGHT }}
                        >
                            {shortRupiah.format(tick)}
                        </span>
                    ))}
                </div>
                <div className="relative flex-1" style={{ height: HEIGHT }} onMouseLeave={() => setHover(null)}>
                    {ticks.map((tick) => (
                        <div
                            key={tick}
                            className="absolute inset-x-0 border-t border-dashed border-slate-200 dark:border-white/10"
                            style={{ top: HEIGHT - (tick / max) * HEIGHT }}
                        />
                    ))}
                    <div className="absolute inset-0 flex items-end" style={{ gap: BAR_GAP }}>
                        {data.map((point, index) => (
                            <div
                                key={point.date}
                                className="group relative flex h-full flex-1 items-end"
                                onMouseEnter={() => setHover(index)}
                                aria-label={`${label(point.date)}: ${rupiah(point.revenue)}, ${t(':count orders', { count: point.orders })}`}
                            >
                                <div
                                    className="w-full rounded-t-[4px] bg-brand-500 transition-opacity"
                                    style={{
                                        height: Math.max(point.revenue > 0 ? 3 : 0, (point.revenue / max) * HEIGHT),
                                        opacity: hover === null || hover === index ? 1 : 0.45,
                                    }}
                                />
                            </div>
                        ))}
                    </div>
                    {hover !== null && (
                        <div
                            className="pointer-events-none absolute -top-2 z-10 -translate-x-1/2 -translate-y-full rounded-xl bg-slate-900 px-3 py-2 text-xs whitespace-nowrap text-white shadow-xl dark:bg-white dark:text-slate-900"
                            style={{ left: `${((hover + 0.5) / data.length) * 100}%` }}
                        >
                            <p className="font-semibold">{label(data[hover].date)}</p>
                            <p className="tabular-nums">{rupiah(data[hover].revenue)}</p>
                            <p className="opacity-70">{t(':count paid orders', { count: data[hover].orders })}</p>
                        </div>
                    )}
                </div>
            </div>
            <div className="mt-2 flex pl-14 text-[11px] text-slate-400" style={{ gap: BAR_GAP }}>
                {data.map((point, index) => (
                    <span key={point.date} className="flex-1 truncate text-center">
                        {index % 2 === 0 ? label(point.date) : ''}
                    </span>
                ))}
            </div>
            <table className="sr-only">
                <caption>{t('Revenue per day')}</caption>
                <tbody>
                    {data.map((point) => (
                        <tr key={point.date}>
                            <td>{point.date}</td>
                            <td>{point.revenue}</td>
                            <td>{point.orders}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
