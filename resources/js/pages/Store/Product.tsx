import { formatCountdown, useSecondsLeft } from '@/components/store/countdown';
import { PaymentGroupIcon } from '@/components/store/icons';
import { ProductCard } from '@/components/store/product-card';
import { ProductCover } from '@/components/store/product-cover';
import { Button } from '@/components/ui/button';
import { Field, Input, Select } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';
import StoreLayout from '@/layouts/store-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { cn, feeFor, rupiah, useShared } from '@/lib/utils';
import type {
    AccountField,
    CheckoutPaymentMethod,
    Denomination,
    PaymentGroup,
    ProductCard as RelatedProduct,
} from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import {
    BadgeCheck,
    Check,
    ChevronDown,
    ChevronRight,
    Headphones,
    Info,
    Lock,
    ShieldCheck,
    ShoppingCart,
    TicketPercent,
    UserSearch,
    Zap,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState, type ReactNode } from 'react';

interface ProductDetail {
    id: number;
    name: string;
    slug: string;
    publisher: string | null;
    description: string | null;
    image_url: string | null;
    accent_color: string | null;
    category: { name: string; slug: string };
    fields: AccountField[];
    denominations: Denomination[];
}

interface Props {
    product: ProductDetail;
    paymentMethods: CheckoutPaymentMethod[];
    related: RelatedProduct[];
    canCheckAccount: boolean;
    // ID details the signed in buyer used on this product before.
    savedAccounts: Record<string, string>[];
    uniqueCodeMax: number;
}

interface CheckoutForm {
    denomination_id: number | null;
    payment_method_id: number | null;
    account: Record<string, string>;
    contact_phone: string;
    contact_email: string;
    // Filled from the applied promo right before submit.
    promo_code: string;
}

interface AppliedPromo {
    code: string;
    label: string;
    description: string | null;
    discount: number;
}

type AccountCheck =
    { state: 'idle' | 'loading' } | { state: 'found'; nickname: string } | { state: 'missing'; message: string };

const GROUP_ORDER: PaymentGroup[] = ['qris', 'ewallet', 'virtual_account', 'bank_transfer', 'retail'];

export default function Product({
    product,
    paymentMethods,
    related,
    canCheckAccount,
    savedAccounts,
    uniqueCodeMax,
}: Props) {
    const t = useT();
    const { customer } = useShared();
    const [confirming, setConfirming] = useState(false);
    const [check, setCheck] = useState<AccountCheck>({ state: 'idle' });
    const steps = useRef<Record<string, HTMLElement | null>>({});

    const form = useForm<CheckoutForm>({
        denomination_id: null,
        payment_method_id: null,
        // A returning buyer starts with the ID they used last time.
        account: savedAccounts[0] ?? Object.fromEntries(product.fields.map((field) => [field.key, ''])),
        contact_phone: customer?.phone ?? '',
        contact_email: customer?.email ?? '',
        promo_code: '',
    });

    const item = product.denominations.find((d) => d.id === form.data.denomination_id) ?? null;
    const method = paymentMethods.find((m) => m.id === form.data.payment_method_id) ?? null;
    const [promoCode, setPromoCode] = useState('');
    const [promo, setPromo] = useState<AppliedPromo | null>(null);
    const [promoError, setPromoError] = useState<string | null>(null);
    const [applyingPromo, setApplyingPromo] = useState(false);

    // Same order of operations as QuoteOrder on the server: flash sale price,
    // then the promo discount, then the fee on what is left.
    const discount = item && promo ? promo.discount : 0;
    const subtotal = item ? item.price - discount : 0;
    const fee = item && method ? feeFor(method, subtotal) : 0;
    const total = item ? subtotal + fee : 0;

    const applyPromo = async (code: string) => {
        if (!form.data.denomination_id) {
            setPromoError(t('Pick an item first.'));

            return;
        }

        setApplyingPromo(true);
        setPromoError(null);

        try {
            const response = await fetch(route('products.promo', { slug: product.slug }), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                body: JSON.stringify({ denomination_id: form.data.denomination_id, promo_code: code }),
            });
            const body = await response.json();

            if (response.ok) {
                setPromo(body as AppliedPromo);
                setPromoCode(body.code);
                form.clearErrors('promo_code');
            } else {
                setPromo(null);
                setPromoError(
                    response.status === 422
                        ? Object.values(body.errors as Record<string, string[]>)[0][0]
                        : t('Too many attempts. Please wait a minute and try again.'),
                );
            }
        } catch {
            setPromoError(t('Could not check the promo code. Please try again.'));
        } finally {
            setApplyingPromo(false);
        }
    };

    // A discount belongs to one item, so a new item asks the server again.
    useEffect(() => {
        if (promo) {
            void applyPromo(promo.code);
        }
    }, [form.data.denomination_id]);

    const groupedItems = useMemo(() => {
        const groups = new Map<string, Denomination[]>();

        for (const denomination of product.denominations) {
            const key = denomination.group_name ?? '';
            groups.set(key, [...(groups.get(key) ?? []), denomination]);
        }

        return [...groups.entries()];
    }, [product.denominations]);

    const scrollTo = (step: string) => steps.current[step]?.scrollIntoView({ behavior: 'smooth', block: 'center' });

    // Quick checks in the browser for instant feedback. The server
    // validates everything again.
    const review = () => {
        form.clearErrors();
        const errors: Partial<Record<string, string>> = {};

        for (const field of product.fields) {
            if (!form.data.account[field.key]?.trim()) {
                errors[`account.${field.key}`] = t(':field is required.', { field: field.label });
            }
        }

        if (!form.data.denomination_id) errors.denomination_id = t('Pick an item first.');
        if (!form.data.payment_method_id) errors.payment_method_id = t('Pick a payment method.');
        if (!form.data.contact_email.trim()) errors.contact_email = t('Email is required.');

        if (Object.keys(errors).length > 0) {
            form.setError(errors as Record<keyof CheckoutForm, string>);
            const first = Object.keys(errors)[0];
            scrollTo(
                first.startsWith('account')
                    ? 'account'
                    : first === 'contact_email'
                      ? 'contact'
                      : first === 'denomination_id'
                        ? 'item'
                        : 'payment',
            );

            return;
        }

        setConfirming(true);
    };

    const submit = () => {
        // expected_total lets the server refuse the order if the price went
        // up after the buyer confirmed it, for example a sold out flash sale.
        form.transform((data) => ({ ...data, promo_code: promo?.code ?? '', expected_total: total }));
        form.post(route('checkout', { slug: product.slug }), {
            preserveScroll: true,
            onError: (errors) => {
                setConfirming(false);

                if (errors.promo_code) {
                    setPromo(null);
                }
            },
        });
    };

    const accountError = product.fields
        .map((field) => form.errors[`account.${field.key}` as keyof CheckoutForm])
        .find(Boolean);

    return (
        <>
            <Head title={t('Top up :name', { name: product.name })} />

            <ProductHero product={product} />

            <div className="mx-auto grid max-w-7xl gap-6 px-4 pb-28 sm:px-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:px-8 lg:pb-0">
                <div className="space-y-5">
                    <Step
                        number={1}
                        title={t('Enter account details')}
                        refCallback={(el) => (steps.current.account = el)}
                    >
                        <div className={cn('grid gap-4', product.fields.length > 1 && 'sm:grid-cols-2')}>
                            {product.fields.map((field) => (
                                <AccountInput
                                    key={field.key}
                                    field={field}
                                    value={form.data.account[field.key] ?? ''}
                                    error={form.errors[`account.${field.key}` as keyof CheckoutForm]}
                                    onChange={(value) => {
                                        form.setData('account', { ...form.data.account, [field.key]: value });
                                        setCheck({ state: 'idle' });
                                    }}
                                />
                            ))}
                        </div>
                        {savedAccounts.length > 0 && (
                            <div className="mt-3 flex flex-wrap items-center gap-2">
                                <span className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    {t('Saved IDs')}
                                </span>
                                {savedAccounts.map((saved) => {
                                    const active = product.fields.every(
                                        (field) => form.data.account[field.key] === saved[field.key],
                                    );

                                    return (
                                        <button
                                            key={JSON.stringify(saved)}
                                            type="button"
                                            onClick={() => {
                                                form.setData('account', saved);
                                                setCheck({ state: 'idle' });
                                            }}
                                            className={cn(
                                                'rounded-lg px-2.5 py-1 font-mono text-xs font-semibold ring-1 transition',
                                                active
                                                    ? 'bg-brand-50 text-brand-700 ring-brand-300 dark:bg-brand-500/15 dark:text-brand-200 dark:ring-brand-500/40'
                                                    : 'text-slate-600 ring-slate-200 hover:ring-brand-300 dark:text-slate-300 dark:ring-white/10',
                                            )}
                                        >
                                            {product.fields.map((field) => saved[field.key]).join(' · ')}
                                        </button>
                                    );
                                })}
                            </div>
                        )}
                        {canCheckAccount && (
                            <AccountChecker
                                slug={product.slug}
                                account={form.data.account}
                                check={check}
                                onCheck={setCheck}
                                onInvalid={(errors) => form.setError(errors as Record<keyof CheckoutForm, string>)}
                            />
                        )}
                        {product.description && (
                            <p className="mt-4 flex gap-2 rounded-xl bg-brand-50 p-3 text-xs leading-relaxed text-brand-900 dark:bg-brand-500/10 dark:text-brand-100">
                                <Info className="mt-0.5 size-4 shrink-0 text-brand-500" />
                                {product.description}
                            </p>
                        )}
                    </Step>

                    <Step number={2} title={t('Choose an item')} refCallback={(el) => (steps.current.item = el)}>
                        <div className="space-y-5">
                            {groupedItems.map(([group, items]) => (
                                <div key={group || 'items'}>
                                    {group && (
                                        <h3 className="mb-2.5 text-xs font-bold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                            {group}
                                        </h3>
                                    )}
                                    <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                                        {items.map((denomination) => (
                                            <ItemOption
                                                key={denomination.id}
                                                denomination={denomination}
                                                selected={denomination.id === form.data.denomination_id}
                                                onSelect={() => {
                                                    form.setData('denomination_id', denomination.id);
                                                    form.clearErrors('denomination_id');
                                                }}
                                            />
                                        ))}
                                    </div>
                                </div>
                            ))}
                        </div>
                        <ErrorText message={form.errors.denomination_id} />
                    </Step>

                    <Step number={3} title={t('Choose payment')} refCallback={(el) => (steps.current.payment = el)}>
                        <PaymentPicker
                            methods={paymentMethods}
                            amount={item ? subtotal : null}
                            selected={form.data.payment_method_id}
                            onSelect={(id) => {
                                form.setData('payment_method_id', id);
                                form.clearErrors('payment_method_id');
                            }}
                        />
                        <ErrorText message={form.errors.payment_method_id} />
                    </Step>

                    <Step number={4} title={t('Contact details')} refCallback={(el) => (steps.current.contact = el)}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label={t('Email')}
                                htmlFor="contact_email"
                                error={form.errors.contact_email}
                                hint={t('Your receipt and order updates are sent here.')}
                            >
                                <Input
                                    id="contact_email"
                                    type="email"
                                    autoComplete="email"
                                    placeholder="you@example.com"
                                    value={form.data.contact_email}
                                    invalid={!!form.errors.contact_email}
                                    onChange={(event) => form.setData('contact_email', event.target.value)}
                                />
                            </Field>
                            <Field
                                label={
                                    <>
                                        {t('WhatsApp number')}{' '}
                                        <span className="font-normal text-slate-400">({t('optional')})</span>
                                    </>
                                }
                                htmlFor="contact_phone"
                                error={form.errors.contact_phone}
                                hint={t('Only used if our support needs to reach you.')}
                            >
                                <Input
                                    id="contact_phone"
                                    type="tel"
                                    inputMode="tel"
                                    autoComplete="tel"
                                    placeholder="081234567890"
                                    value={form.data.contact_phone}
                                    invalid={!!form.errors.contact_phone}
                                    onChange={(event) => form.setData('contact_phone', event.target.value)}
                                />
                            </Field>
                        </div>
                        {!customer && (
                            <p className="mt-3 text-xs text-slate-500 dark:text-slate-400">
                                {t('Have an account?')}{' '}
                                <Link
                                    href={route('customer.login')}
                                    className="font-semibold text-brand-600 hover:underline dark:text-brand-400"
                                >
                                    {t('Sign in to keep your order history and saved IDs.')}
                                </Link>
                            </p>
                        )}

                        <div className="mt-5 border-t border-dashed border-slate-200 pt-5 dark:border-white/10">
                            <p className="flex items-center gap-2 text-sm font-semibold">
                                <TicketPercent className="size-4 text-brand-500" />
                                {t('Promo code')} <span className="font-normal text-slate-400">({t('optional')})</span>
                            </p>
                            {promo ? (
                                <div className="mt-2 flex items-center justify-between gap-3 rounded-xl bg-emerald-50 px-4 py-3 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:ring-emerald-500/30">
                                    <div className="min-w-0">
                                        <p className="font-mono text-sm font-bold text-emerald-700 dark:text-emerald-300">
                                            {promo.code}
                                        </p>
                                        <p className="truncate text-xs text-emerald-700/80 dark:text-emerald-200/80">
                                            {promo.description ?? t('You save :amount', { amount: rupiah(discount) })}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setPromo(null);
                                            setPromoCode('');
                                        }}
                                        className="shrink-0 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-300"
                                    >
                                        {t('Remove')}
                                    </button>
                                </div>
                            ) : (
                                <form
                                    className="mt-2 flex gap-2"
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        void applyPromo(promoCode);
                                    }}
                                >
                                    <Input
                                        value={promoCode}
                                        onChange={(event) => setPromoCode(event.target.value.toUpperCase())}
                                        placeholder={t('Enter a promo code')}
                                        maxLength={32}
                                        className="font-mono uppercase"
                                        invalid={!!(promoError ?? form.errors.promo_code)}
                                        aria-label={t('Promo code')}
                                    />
                                    <Button
                                        type="submit"
                                        variant="secondary"
                                        loading={applyingPromo}
                                        disabled={!promoCode.trim()}
                                    >
                                        {t('Apply')}
                                    </Button>
                                </form>
                            )}
                            <ErrorText message={promoError ?? form.errors.promo_code} />
                        </div>
                        <ErrorText message={(form.errors as Record<string, string | undefined>).checkout} />
                    </Step>
                </div>

                <aside className="hidden lg:block">
                    <div className="sticky top-24">
                        <Summary
                            product={product}
                            item={item}
                            method={method}
                            fee={fee}
                            discount={discount}
                            promoCode={promo?.code ?? null}
                            total={total}
                            onOrder={review}
                            processing={form.processing}
                            error={(form.errors as Record<string, string | undefined>).checkout ?? accountError}
                        />
                    </div>
                </aside>
            </div>

            {related.length > 0 && (
                <section className="mx-auto mt-16 max-w-7xl px-4 sm:px-6 lg:px-8">
                    <h2 className="text-xl font-extrabold tracking-tight">{t('You might also like')}</h2>
                    <div className="mt-5 grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-6 lg:gap-5">
                        {related.map((product) => (
                            <ProductCard key={product.id} product={product} />
                        ))}
                    </div>
                </section>
            )}

            <div className="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/90 px-4 py-3 backdrop-blur-xl lg:hidden dark:border-white/10 dark:bg-ink-900/90">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-4">
                    <div className="min-w-0">
                        <p className="truncate text-xs text-slate-500 dark:text-slate-400">
                            {item ? item.name : t('No item selected')}
                        </p>
                        <p className="font-display text-lg font-extrabold text-brand-600 dark:text-brand-400">
                            {rupiah(total)}
                        </p>
                    </div>
                    <Button onClick={review} loading={form.processing} size="lg">
                        <ShoppingCart className="size-4" />
                        {t('Order now')}
                    </Button>
                </div>
            </div>

            <Modal
                open={confirming}
                onClose={() => setConfirming(false)}
                title={t('Confirm your order')}
                description={t('Check the details below. Top ups to a wrong ID cannot be reversed.')}
            >
                <div className="divide-y divide-slate-100 rounded-2xl bg-slate-50 px-4 dark:divide-white/5 dark:bg-white/5">
                    <ConfirmRow label={t('Product')} value={product.name} />
                    <ConfirmRow label={t('Item')} value={item?.name ?? ''} />
                    {product.fields.map((field) => (
                        <ConfirmRow key={field.key} label={field.label} value={form.data.account[field.key]} mono />
                    ))}
                    {check.state === 'found' && <ConfirmRow label={t('Nickname')} value={check.nickname} />}
                    <ConfirmRow label={t('Payment')} value={method?.name ?? ''} />
                    {discount > 0 && (
                        <ConfirmRow
                            label={t('Discount (:code)', { code: promo?.code ?? '' })}
                            value={`-${rupiah(discount)}`}
                        />
                    )}
                    <ConfirmRow label={t('Email')} value={form.data.contact_email} />
                    {form.data.contact_phone.trim() && (
                        <ConfirmRow label={t('WhatsApp')} value={form.data.contact_phone} mono />
                    )}
                </div>
                <div className="mt-4 flex items-center justify-between px-1">
                    <span className="text-sm text-slate-500 dark:text-slate-400">{t('Total to pay')}</span>
                    <span className="font-display text-2xl font-extrabold text-brand-600 dark:text-brand-400">
                        {rupiah(total)}
                    </span>
                </div>
                {method?.unique_code && uniqueCodeMax > 0 && (
                    <p className="mt-2 px-1 text-xs text-slate-500 dark:text-slate-400">
                        {t(
                            'A unique code of up to :amount is added so we can find your transfer. The exact amount is on the invoice.',
                            { amount: rupiah(uniqueCodeMax) },
                        )}
                    </p>
                )}
                <div className="mt-6 grid grid-cols-2 gap-3">
                    <Button variant="secondary" onClick={() => setConfirming(false)}>
                        {t('Change')}
                    </Button>
                    <Button onClick={submit} loading={form.processing}>
                        <Lock className="size-4" />
                        {t('Pay now')}
                    </Button>
                </div>
                <p className="mt-4 text-center text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                    {/* Placeholders become links, so the sentence order stays right in every language. */}
                    {t('By paying you agree to the :terms and the :refund.')
                        .split(/(:terms|:refund)/)
                        .map((part) =>
                            part === ':terms' || part === ':refund' ? (
                                <a
                                    key={part}
                                    href={route('pages.show', { page: part === ':terms' ? 'terms' : 'refund-policy' })}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="font-semibold text-brand-600 hover:underline dark:text-brand-400"
                                >
                                    {part === ':terms' ? t('terms and conditions') : t('refund policy')}
                                </a>
                            ) : (
                                part
                            ),
                        )}
                </p>
            </Modal>
        </>
    );
}

Product.layout = (page: ReactNode) => <StoreLayout>{page}</StoreLayout>;

function ProductHero({ product }: { product: ProductDetail }) {
    const t = useT();

    return (
        <section className="relative mb-6 overflow-hidden">
            <div className="absolute inset-0 -z-10">
                {product.image_url ? (
                    <img
                        src={product.image_url}
                        alt=""
                        className="size-full scale-125 object-cover opacity-30 blur-3xl dark:opacity-25"
                    />
                ) : (
                    <div
                        className="size-full opacity-25"
                        style={{ background: product.accent_color ?? 'var(--brand)' }}
                    />
                )}
                <div className="absolute inset-0 bg-gradient-to-b from-transparent via-slate-50/60 to-slate-50 dark:via-ink-950/60 dark:to-ink-950" />
            </div>

            <div className="mx-auto flex max-w-7xl items-end gap-5 px-4 pt-8 pb-4 sm:gap-7 sm:px-6 sm:pt-12 lg:px-8">
                <motion.div
                    initial={{ opacity: 0, y: 20, rotate: -4 }}
                    animate={{ opacity: 1, y: 0, rotate: 0 }}
                    transition={{ type: 'spring', stiffness: 160, damping: 18 }}
                    className="aspect-[2/3] w-24 shrink-0 overflow-hidden rounded-2xl shadow-2xl ring-4 ring-white/60 sm:w-36 dark:ring-white/10"
                >
                    <ProductCover product={product} />
                </motion.div>
                <motion.div
                    initial={{ opacity: 0, x: -10 }}
                    animate={{ opacity: 1, x: 0 }}
                    transition={{ delay: 0.1 }}
                    className="min-w-0 pb-1"
                >
                    <nav className="flex items-center gap-1 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <Link href={route('home')} className="hover:text-brand-600">
                            {t('Home')}
                        </Link>
                        <ChevronRight className="size-3" />
                        <span>{product.category.name}</span>
                    </nav>
                    <h1 className="mt-1.5 text-2xl font-extrabold tracking-tight sm:text-4xl">{product.name}</h1>
                    <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{product.publisher}</p>
                    <div className="mt-3 flex flex-wrap gap-2">
                        <Chip icon={<Zap className="size-3.5" />}>{t('Instant delivery')}</Chip>
                        <Chip icon={<ShieldCheck className="size-3.5" />}>{t('Secure payment')}</Chip>
                        <Chip icon={<Headphones className="size-3.5" />}>{t('Open 24/7')}</Chip>
                    </div>
                </motion.div>
            </div>
        </section>
    );
}

function Chip({ icon, children }: { icon: ReactNode; children: ReactNode }) {
    return (
        <span className="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-2.5 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 backdrop-blur dark:bg-white/10 dark:text-slate-200 dark:ring-white/10">
            <span className="text-brand-500">{icon}</span>
            {children}
        </span>
    );
}

function Step({
    number,
    title,
    children,
    refCallback,
}: {
    number: number;
    title: string;
    children: ReactNode;
    refCallback: (el: HTMLElement | null) => void;
}) {
    return (
        <motion.section
            ref={refCallback}
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: number * 0.05 }}
            className="scroll-mt-24 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-200/80 sm:p-6 dark:bg-white/[0.03] dark:ring-white/10"
        >
            <h2 className="mb-5 flex items-center gap-3 text-base font-bold sm:text-lg">
                <span className="grid size-8 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 font-display text-sm font-extrabold text-white shadow-md shadow-brand-500/30">
                    {number}
                </span>
                {title}
            </h2>
            {children}
        </motion.section>
    );
}

function AccountInput({
    field,
    value,
    error,
    onChange,
}: {
    field: AccountField;
    value: string;
    error?: string;
    onChange: (value: string) => void;
}) {
    const t = useT();
    const id = `account_${field.key}`;

    return (
        <Field label={field.label} htmlFor={id} error={error}>
            {field.options ? (
                <Select id={id} value={value} invalid={!!error} onChange={(event) => onChange(event.target.value)}>
                    <option value="">{t('Choose server')}</option>
                    {field.options.map((option) => (
                        <option key={option} value={option}>
                            {option}
                        </option>
                    ))}
                </Select>
            ) : (
                <Input
                    id={id}
                    value={value}
                    inputMode={field.inputmode}
                    type={field.inputmode === 'email' ? 'email' : 'text'}
                    placeholder={field.placeholder}
                    invalid={!!error}
                    autoComplete="off"
                    onChange={(event) => onChange(event.target.value)}
                />
            )}
        </Field>
    );
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function AccountChecker({
    slug,
    account,
    check,
    onCheck,
    onInvalid,
}: {
    slug: string;
    account: Record<string, string>;
    check: AccountCheck;
    onCheck: (check: AccountCheck) => void;
    onInvalid: (errors: Record<string, string>) => void;
}) {
    const t = useT();

    const run = async () => {
        onCheck({ state: 'loading' });

        try {
            const response = await fetch(route('products.check-account', { slug }), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                body: JSON.stringify({ account }),
            });
            const body = await response.json();

            if (response.status === 422) {
                onInvalid(
                    Object.fromEntries(
                        Object.entries(body.errors as Record<string, string[]>).map(([key, value]) => [key, value[0]]),
                    ),
                );
                onCheck({ state: 'idle' });
            } else if (response.ok && body.found) {
                onCheck({ state: 'found', nickname: body.nickname });
            } else {
                onCheck({
                    state: 'missing',
                    message: body.message ?? t('Too many attempts. Please wait a minute and try again.'),
                });
            }
        } catch {
            onCheck({ state: 'missing', message: t('Could not reach the server. Try again.') });
        }
    };

    return (
        <div className="mt-4 flex flex-wrap items-center gap-3">
            <Button type="button" variant="secondary" size="sm" onClick={run} loading={check.state === 'loading'}>
                <UserSearch className="size-4" />
                {t('Check ID')}
            </Button>
            <AnimatePresence mode="wait">
                {check.state === 'found' && (
                    <motion.span
                        key="found"
                        initial={{ opacity: 0, x: -6 }}
                        animate={{ opacity: 1, x: 0 }}
                        exit={{ opacity: 0 }}
                        className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30"
                    >
                        <BadgeCheck className="size-4" />
                        {check.nickname}
                    </motion.span>
                )}
                {check.state === 'missing' && (
                    <motion.span
                        key="missing"
                        initial={{ opacity: 0, x: -6 }}
                        animate={{ opacity: 1, x: 0 }}
                        exit={{ opacity: 0 }}
                        className="text-sm font-medium text-rose-600 dark:text-rose-400"
                    >
                        {check.message}
                    </motion.span>
                )}
            </AnimatePresence>
        </div>
    );
}

function ItemOption({
    denomination,
    selected,
    onSelect,
}: {
    denomination: Denomination;
    selected: boolean;
    onSelect: () => void;
}) {
    const t = useT();
    const flash = denomination.flash_sale;
    const secondsLeft = useSecondsLeft(flash?.ends_at ?? null);
    const discount =
        denomination.original_price && denomination.original_price > denomination.price
            ? Math.round((1 - denomination.price / denomination.original_price) * 100)
            : null;

    return (
        <motion.button
            type="button"
            onClick={onSelect}
            whileTap={{ scale: 0.97 }}
            aria-pressed={selected}
            className={cn(
                'relative flex min-h-20 flex-col justify-between rounded-2xl p-3 text-left ring-1 transition',
                selected
                    ? 'bg-brand-50 ring-2 ring-brand-500 dark:bg-brand-500/15'
                    : 'bg-slate-50 ring-slate-200 hover:bg-white hover:ring-brand-300 dark:bg-white/[0.03] dark:ring-white/10 dark:hover:bg-white/[0.07] dark:hover:ring-brand-500/50',
            )}
        >
            <span className="pr-5 text-sm leading-snug font-semibold">{denomination.name}</span>
            <span className="mt-2">
                {discount !== null && (
                    <span className="mr-1.5 text-xs text-slate-400 line-through">
                        {rupiah(denomination.original_price!)}
                    </span>
                )}
                <span className="block font-display text-[15px] font-bold text-brand-600 dark:text-brand-400">
                    {rupiah(denomination.price)}
                </span>
            </span>
            {flash && (
                <span className="mt-2 block">
                    <span className="flex items-center gap-1 text-[11px] font-bold text-accent-600 dark:text-accent-400">
                        <Zap className="size-3 fill-current" />
                        <span className="font-mono">
                            {formatCountdown(secondsLeft, (days) => t(':count days', { count: days }))}
                        </span>
                    </span>
                    {flash.stock !== null && flash.stock_left !== null && (
                        <span className="mt-1 block">
                            <span className="block h-1.5 overflow-hidden rounded-full bg-accent-100 dark:bg-white/10">
                                <span
                                    className="block h-full rounded-full bg-gradient-to-r from-accent-500 to-rose-500"
                                    style={{ width: `${Math.max(8, (flash.stock_left / flash.stock) * 100)}%` }}
                                />
                            </span>
                            <span className="mt-0.5 block text-[10px] text-slate-500 dark:text-slate-400">
                                {t(':count left', { count: flash.stock_left })}
                            </span>
                        </span>
                    )}
                </span>
            )}
            {discount !== null && (
                <span className="absolute -top-2 right-2 rounded-full bg-accent-500 px-1.5 py-0.5 text-[10px] font-bold text-white shadow">
                    -{discount}%
                </span>
            )}
            <AnimatePresence>
                {selected && (
                    <motion.span
                        initial={{ scale: 0 }}
                        animate={{ scale: 1 }}
                        exit={{ scale: 0 }}
                        className="absolute top-2.5 right-2.5 grid size-5 place-items-center rounded-full bg-brand-500 text-white"
                    >
                        <Check className="size-3" strokeWidth={3} />
                    </motion.span>
                )}
            </AnimatePresence>
        </motion.button>
    );
}

function PaymentPicker({
    methods,
    amount,
    selected,
    onSelect,
}: {
    methods: CheckoutPaymentMethod[];
    amount: number | null;
    selected: number | null;
    onSelect: (id: number) => void;
}) {
    const t = useT();
    const groups = GROUP_ORDER.map((group) => ({ group, items: methods.filter((m) => m.group === group) })).filter(
        (entry) => entry.items.length > 0,
    );
    const [open, setOpen] = useState<PaymentGroup | null>(groups[0]?.group ?? null);
    const labels: Record<PaymentGroup, string> = {
        qris: 'QRIS',
        ewallet: 'E-Wallet',
        virtual_account: 'Virtual Account',
        bank_transfer: t('Bank transfer'),
        retail: t('Convenience store'),
    };

    if (amount === null) {
        return (
            <p className="rounded-2xl border border-dashed border-slate-300 p-5 text-center text-sm text-slate-500 dark:border-white/15 dark:text-slate-400">
                {t('Pick an item to see payment prices.')}
            </p>
        );
    }

    return (
        <div className="space-y-2.5">
            {groups.map(({ group, items }) => {
                const isOpen = open === group;
                const hasSelected = items.some((m) => m.id === selected);

                return (
                    <div
                        key={group}
                        className={cn(
                            'overflow-hidden rounded-2xl ring-1 transition',
                            hasSelected ? 'ring-brand-400 dark:ring-brand-500/60' : 'ring-slate-200 dark:ring-white/10',
                        )}
                    >
                        <button
                            type="button"
                            onClick={() => setOpen(isOpen ? null : group)}
                            className="flex w-full items-center gap-3 bg-slate-50 px-4 py-3 text-left dark:bg-white/[0.03]"
                        >
                            <PaymentGroupIcon group={group} className="size-5 text-brand-500" />
                            <span className="flex-1 font-semibold">{labels[group]}</span>
                            <span className="text-xs text-slate-500 dark:text-slate-400">
                                {items.length === 1 ? t('1 option') : t(':count options', { count: items.length })}
                            </span>
                            <ChevronDown className={cn('size-4 text-slate-400 transition', isOpen && 'rotate-180')} />
                        </button>
                        <AnimatePresence initial={false}>
                            {isOpen && (
                                <motion.div
                                    initial={{ height: 0 }}
                                    animate={{ height: 'auto' }}
                                    exit={{ height: 0 }}
                                    transition={{ duration: 0.22 }}
                                    className="overflow-hidden"
                                >
                                    <div className="grid gap-2 p-3 sm:grid-cols-2">
                                        {items.map((method) => {
                                            const available =
                                                amount >= method.min_amount &&
                                                (method.max_amount === null || amount <= method.max_amount);
                                            const isSelected = method.id === selected;

                                            return (
                                                <button
                                                    key={method.id}
                                                    type="button"
                                                    disabled={!available}
                                                    onClick={() => onSelect(method.id)}
                                                    className={cn(
                                                        'flex items-center gap-3 rounded-xl p-3 text-left ring-1 transition disabled:cursor-not-allowed disabled:opacity-50',
                                                        isSelected
                                                            ? 'bg-brand-50 ring-2 ring-brand-500 dark:bg-brand-500/15'
                                                            : 'bg-white ring-slate-200 hover:ring-brand-300 dark:bg-white/[0.03] dark:ring-white/10',
                                                    )}
                                                >
                                                    <MethodBadge method={method} />
                                                    <span className="min-w-0 flex-1">
                                                        <span className="block truncate text-sm font-semibold">
                                                            {method.name}
                                                        </span>
                                                        <span className="block text-xs text-slate-500 dark:text-slate-400">
                                                            {available
                                                                ? feeFor(method, amount) > 0
                                                                    ? t('Fee :fee', {
                                                                          fee: rupiah(feeFor(method, amount)),
                                                                      })
                                                                    : t('No fee')
                                                                : t('Not available for this amount')}
                                                        </span>
                                                    </span>
                                                    {available && (
                                                        <span className="font-display text-sm font-bold text-slate-900 dark:text-white">
                                                            {rupiah(amount + feeFor(method, amount))}
                                                        </span>
                                                    )}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </motion.div>
                            )}
                        </AnimatePresence>
                    </div>
                );
            })}
        </div>
    );
}

function MethodBadge({ method }: { method: CheckoutPaymentMethod }) {
    if (method.logo_url) {
        return (
            <img src={method.logo_url} alt="" className="h-8 w-12 shrink-0 rounded-md bg-white object-contain p-1" />
        );
    }

    return (
        <span className="grid h-8 w-12 shrink-0 place-items-center rounded-md bg-slate-100 text-[10px] font-extrabold tracking-tight text-slate-700 uppercase dark:bg-white/10 dark:text-slate-200">
            {method.name.replace(/\s*\(.*\)/, '').slice(0, 6)}
        </span>
    );
}

function Summary({
    product,
    item,
    method,
    fee,
    discount,
    promoCode,
    total,
    onOrder,
    processing,
    error,
}: {
    product: ProductDetail;
    item: Denomination | null;
    method: CheckoutPaymentMethod | null;
    fee: number;
    discount: number;
    promoCode: string | null;
    total: number;
    onOrder: () => void;
    processing: boolean;
    error?: string;
}) {
    const t = useT();

    return (
        <div className="rounded-3xl bg-white p-5 shadow-xl ring-1 shadow-slate-200/50 ring-slate-200/80 dark:bg-white/[0.03] dark:shadow-none dark:ring-white/10">
            <div className="flex items-center gap-3">
                <div className="h-16 w-11 shrink-0 overflow-hidden rounded-lg">
                    <ProductCover product={product} compact />
                </div>
                <div className="min-w-0">
                    <p className="text-xs text-slate-500 dark:text-slate-400">{t('Order summary')}</p>
                    <p className="truncate font-bold">{product.name}</p>
                </div>
            </div>
            <dl className="mt-5 space-y-2.5 text-sm">
                <SummaryRow label={t('Item')} value={item?.name ?? '-'} />
                <SummaryRow label={t('Price')} value={item ? rupiah(item.price) : '-'} />
                {discount > 0 && (
                    <SummaryRow
                        label={t('Discount (:code)', { code: promoCode ?? '' })}
                        value={`-${rupiah(discount)}`}
                    />
                )}
                <SummaryRow label={t('Payment')} value={method?.name ?? '-'} />
                <SummaryRow label={t('Fee')} value={item && method ? rupiah(fee) : '-'} />
            </dl>
            <div className="mt-4 flex items-end justify-between border-t border-dashed border-slate-200 pt-4 dark:border-white/10">
                <span className="text-sm text-slate-500 dark:text-slate-400">{t('Total')}</span>
                <motion.span
                    key={total}
                    initial={{ scale: 1.15 }}
                    animate={{ scale: 1 }}
                    className="font-display text-2xl font-extrabold text-brand-600 dark:text-brand-400"
                >
                    {rupiah(total)}
                </motion.span>
            </div>
            {error && <p className="mt-3 text-xs font-medium text-rose-600 dark:text-rose-400">{error}</p>}
            <Button onClick={onOrder} loading={processing} size="lg" className="mt-5 w-full">
                <ShoppingCart className="size-4" />
                {t('Order now')}
            </Button>
            <p className="mt-3 flex items-center justify-center gap-1.5 text-xs text-slate-400">
                <Lock className="size-3" />
                {t('Prices are checked again on our server.')}
            </p>
        </div>
    );
}

function SummaryRow({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex justify-between gap-4">
            <dt className="text-slate-500 dark:text-slate-400">{label}</dt>
            <dd className="truncate text-right font-medium">{value}</dd>
        </div>
    );
}

function ConfirmRow({ label, value, mono }: { label: string; value: string; mono?: boolean }) {
    return (
        <div className="flex justify-between gap-4 py-2.5 text-sm">
            <span className="text-slate-500 dark:text-slate-400">{label}</span>
            <span className={cn('truncate text-right font-semibold', mono && 'font-mono')}>{value}</span>
        </div>
    );
}

function ErrorText({ message }: { message?: string }) {
    if (!message) {
        return null;
    }

    return <p className="mt-3 text-xs font-medium text-rose-600 dark:text-rose-400">{message}</p>;
}
