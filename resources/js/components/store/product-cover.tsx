import { cn, initials } from '@/lib/utils';
import type { ProductCard } from '@/types';

type CoverProduct = Pick<ProductCard, 'name' | 'image_url' | 'accent_color'>;

/**
 * Product art, or a generated cover in the product's accent color when no
 * image was uploaded. New products look finished from the first minute.
 */
export function ProductCover({
    product,
    className,
    compact = false,
}: {
    product: CoverProduct;
    className?: string;
    compact?: boolean;
}) {
    if (product.image_url) {
        return (
            <img
                src={product.image_url}
                alt={product.name}
                loading="lazy"
                decoding="async"
                className={cn('size-full object-cover', className)}
            />
        );
    }

    const color = product.accent_color ?? 'var(--brand)';

    return (
        <div
            className={cn('relative grid size-full place-items-center overflow-hidden', className)}
            style={{ background: `linear-gradient(155deg, ${color}, color-mix(in oklab, ${color} 40%, #020617))` }}
            role="img"
            aria-label={product.name}
        >
            <div className="absolute inset-0 bg-dots text-white opacity-20" />
            <div className="absolute -top-1/4 -right-1/3 size-3/4 rounded-full bg-white/25 blur-2xl" />
            <div className="absolute -bottom-1/4 -left-1/4 size-2/3 rounded-full bg-black/20 blur-2xl" />
            <div className="relative flex flex-col items-center gap-3 px-3 text-center text-white">
                <span
                    className={cn(
                        'grid place-items-center rounded-2xl bg-white/15 font-display font-black tracking-tight ring-1 ring-white/30 backdrop-blur-sm',
                        compact ? 'size-9 text-xs' : 'size-16 text-xl',
                    )}
                >
                    {initials(product.name)}
                </span>
                {!compact && (
                    <span className="font-display text-[13px] leading-tight font-extrabold tracking-wide uppercase drop-shadow">
                        {product.name}
                    </span>
                )}
            </div>
        </div>
    );
}
