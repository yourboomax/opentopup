import { PageHeader, Panel } from '@/components/admin/ui';
import { Button, ButtonLink } from '@/components/ui/button';
import { Field, Input, Select, Switch } from '@/components/ui/form';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { rupiah } from '@/lib/utils';
import type { Option } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

interface PromoData {
    id: number;
    code: string;
    description: string | null;
    type: 'percent' | 'fixed';
    value: number;
    max_discount: number | null;
    min_purchase: number;
    quota: number | null;
    used_count: number;
    per_phone_limit: number | null;
    product_id: number | null;
    starts_at: string | null;
    ends_at: string | null;
    is_active: boolean;
}

export default function PromoCodeForm({
    promo,
    types,
    products,
}: {
    promo?: PromoData;
    types: Option[];
    products: Option[];
}) {
    const t = useT();
    const form = useForm({
        code: promo?.code ?? '',
        description: promo?.description ?? '',
        type: promo?.type ?? 'percent',
        value: promo?.value ?? 10,
        max_discount: promo?.max_discount ?? '',
        min_purchase: promo?.min_purchase ?? 0,
        quota: promo?.quota ?? '',
        per_phone_limit: promo?.per_phone_limit ?? '',
        product_id: promo?.product_id ? String(promo.product_id) : '',
        starts_at: promo?.starts_at ?? '',
        ends_at: promo?.ends_at ?? '',
        is_active: promo?.is_active ?? true,
    });
    const percent = form.data.type === 'percent';

    const submit = (event: FormEvent) => {
        event.preventDefault();

        // Empty inputs mean "no limit", the server expects null for those.
        form.transform((data) =>
            Object.fromEntries(Object.entries(data).map(([key, value]) => [key, value === '' ? null : value])),
        );

        if (promo) {
            form.put(route('admin.promo-codes.update', { promo_code: promo.id }));
        } else {
            form.post(route('admin.promo-codes.store'));
        }
    };

    // Example on a Rp 50.000 item, so admins see what the rules add up to.
    const example = 50000;
    const exampleDiscount = Math.min(
        percent ? Math.floor((example * Number(form.data.value || 0)) / 100) : Number(form.data.value || 0),
        form.data.max_discount === '' ? Infinity : Number(form.data.max_discount),
        example - 1000,
    );

    return (
        <>
            <Head title={promo ? promo.code : t('New promo code')} />
            <PageHeader
                title={promo ? promo.code : t('New promo code')}
                actions={
                    <ButtonLink href={route('admin.promo-codes.index')} variant="secondary">
                        <ArrowLeft className="size-4" />
                        {t('Promo codes')}
                    </ButtonLink>
                }
            />

            <form onSubmit={submit} className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                <div className="space-y-6">
                    <Panel title={t('Code')}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label={t('Code')}
                                error={form.errors.code}
                                hint={t('Buyers can type it in any case.')}
                            >
                                <Input
                                    value={form.data.code}
                                    onChange={(e) => form.setData('code', e.target.value.toUpperCase())}
                                    className="font-mono uppercase"
                                    maxLength={32}
                                    placeholder="HEMAT10"
                                />
                            </Field>
                            <Field
                                label={t('Description')}
                                error={form.errors.description}
                                hint={t('Shown to the buyer when the code is applied.')}
                            >
                                <Input
                                    value={form.data.description}
                                    onChange={(e) => form.setData('description', e.target.value)}
                                    maxLength={160}
                                />
                            </Field>
                        </div>
                    </Panel>

                    <Panel title={t('Discount')}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label={t('Type')} error={form.errors.type}>
                                <Select
                                    value={form.data.type}
                                    onChange={(e) => form.setData('type', e.target.value as 'percent' | 'fixed')}
                                >
                                    {types.map((type) => (
                                        <option key={type.value} value={type.value}>
                                            {type.label}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                            <Field label={percent ? t('Percent off') : t('Amount off (Rp)')} error={form.errors.value}>
                                <Input
                                    type="number"
                                    min={1}
                                    max={percent ? 100 : undefined}
                                    value={form.data.value}
                                    onChange={(e) => form.setData('value', Number(e.target.value))}
                                />
                            </Field>
                            {percent && (
                                <Field
                                    label={t('Maximum discount (Rp)')}
                                    error={form.errors.max_discount}
                                    hint={t('Empty means no cap.')}
                                >
                                    <Input
                                        type="number"
                                        min={1}
                                        value={form.data.max_discount}
                                        onChange={(e) => form.setData('max_discount', e.target.value)}
                                    />
                                </Field>
                            )}
                            <Field label={t('Minimum purchase (Rp)')} error={form.errors.min_purchase}>
                                <Input
                                    type="number"
                                    min={0}
                                    value={form.data.min_purchase}
                                    onChange={(e) => form.setData('min_purchase', Number(e.target.value))}
                                />
                            </Field>
                        </div>
                        <p className="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600 dark:bg-white/5 dark:text-slate-300">
                            {t('On a :price item the buyer saves :discount.', {
                                price: rupiah(example),
                                discount: rupiah(Math.max(0, exampleDiscount)),
                            })}
                        </p>
                    </Panel>

                    <Panel title={t('Limits')}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label={t('Total uses')} error={form.errors.quota} hint={t('Empty means unlimited.')}>
                                <Input
                                    type="number"
                                    min={1}
                                    value={form.data.quota}
                                    onChange={(e) => form.setData('quota', e.target.value)}
                                />
                            </Field>
                            <Field
                                label={t('Uses per WhatsApp number')}
                                error={form.errors.per_phone_limit}
                                hint={t('Empty means unlimited.')}
                            >
                                <Input
                                    type="number"
                                    min={1}
                                    value={form.data.per_phone_limit}
                                    onChange={(e) => form.setData('per_phone_limit', e.target.value)}
                                />
                            </Field>
                            <Field
                                label={t('Only for product')}
                                error={form.errors.product_id}
                                className="sm:col-span-2"
                            >
                                <Select
                                    value={form.data.product_id}
                                    onChange={(e) => form.setData('product_id', e.target.value)}
                                >
                                    <option value="">{t('All products')}</option>
                                    {products.map((product) => (
                                        <option key={product.value} value={product.value}>
                                            {product.label}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                        </div>
                    </Panel>
                </div>

                <div className="space-y-6">
                    <Panel title={t('Period')}>
                        <div className="space-y-4">
                            <Field
                                label={t('Starts')}
                                error={form.errors.starts_at}
                                hint={t('Empty means right away.')}
                            >
                                <Input
                                    type="datetime-local"
                                    value={form.data.starts_at}
                                    onChange={(e) => form.setData('starts_at', e.target.value)}
                                />
                            </Field>
                            <Field label={t('Ends')} error={form.errors.ends_at} hint={t('Empty means no end.')}>
                                <Input
                                    type="datetime-local"
                                    value={form.data.ends_at}
                                    onChange={(e) => form.setData('ends_at', e.target.value)}
                                />
                            </Field>
                        </div>
                    </Panel>
                    <Panel title={t('Visibility')}>
                        <Switch
                            checked={form.data.is_active}
                            onChange={(value) => form.setData('is_active', value)}
                            label={t('Active')}
                            description={t('Buyers can use the code.')}
                        />
                        {promo && (
                            <p className="mt-4 text-sm text-slate-500 dark:text-slate-400">
                                {t('Used :count times so far.', { count: promo.used_count })}
                            </p>
                        )}
                    </Panel>
                    <Button type="submit" size="lg" className="w-full" loading={form.processing}>
                        {promo ? t('Save promo code') : t('Create promo code')}
                    </Button>
                </div>
            </form>
        </>
    );
}

PromoCodeForm.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
