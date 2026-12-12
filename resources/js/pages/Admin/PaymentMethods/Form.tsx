import { ImageInput, PageHeader, Panel } from '@/components/admin/ui';
import { Button, ButtonLink } from '@/components/ui/button';
import { Field, Input, Select, Switch, Textarea } from '@/components/ui/form';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { feeFor, rupiah } from '@/lib/utils';
import type { Option } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

interface MethodData {
    id: number;
    name: string;
    code: string;
    group: string;
    gateway: string;
    gateway_code: string | null;
    logo_url: string | null;
    fee_flat: number;
    fee_percent: number;
    min_amount: number;
    max_amount: number | null;
    account_number: string | null;
    account_name: string | null;
    instructions: string | null;
    unique_code: boolean;
    is_active: boolean;
    sort_order: number;
}

export default function PaymentMethodForm({
    method,
    groups,
    gateways,
}: {
    method?: MethodData;
    groups: Option[];
    gateways: Option[];
}) {
    const t = useT();
    const form = useForm({
        name: method?.name ?? '',
        code: method?.code ?? '',
        group: method?.group ?? groups[0].value,
        gateway: method?.gateway ?? 'manual',
        gateway_code: method?.gateway_code ?? '',
        logo: null as File | null,
        remove_logo: false,
        fee_flat: method?.fee_flat ?? 0,
        fee_percent: method?.fee_percent ?? 0,
        min_amount: method?.min_amount ?? 0,
        max_amount: method?.max_amount ?? '',
        account_number: method?.account_number ?? '',
        account_name: method?.account_name ?? '',
        instructions: method?.instructions ?? '',
        unique_code: method?.unique_code ?? true,
        is_active: method?.is_active ?? true,
        sort_order: method?.sort_order ?? 0,
    });

    const manual = form.data.gateway === 'manual';

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (method) {
            form.transform((data) => ({ ...data, _method: 'put' }));
            form.post(route('admin.payment-methods.update', { payment_method: method.id }), { forceFormData: true });
        } else {
            form.post(route('admin.payment-methods.store'), { forceFormData: true });
        }
    };

    return (
        <>
            <Head title={method ? method.name : t('New payment method')} />
            <PageHeader
                title={method ? method.name : t('New payment method')}
                actions={
                    <ButtonLink href={route('admin.payment-methods.index')} variant="secondary">
                        <ArrowLeft className="size-4" />
                        {t('Payment methods')}
                    </ButtonLink>
                }
            />

            <form onSubmit={submit} className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                <div className="space-y-6">
                    <Panel title={t('Method')}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label={t('Name')} error={form.errors.name}>
                                <Input
                                    value={form.data.name}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                    placeholder="BCA Virtual Account"
                                />
                            </Field>
                            <Field
                                label={t('Code')}
                                error={form.errors.code}
                                hint={t('Unique, leave empty to build it from the name.')}
                            >
                                <Input
                                    value={form.data.code}
                                    onChange={(e) => form.setData('code', e.target.value)}
                                    className="font-mono"
                                />
                            </Field>
                            <Field label={t('Group')} error={form.errors.group}>
                                <Select value={form.data.group} onChange={(e) => form.setData('group', e.target.value)}>
                                    {groups.map((group) => (
                                        <option key={group.value} value={group.value}>
                                            {group.label}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                            <Field label={t('Gateway')} error={form.errors.gateway}>
                                <Select
                                    value={form.data.gateway}
                                    onChange={(e) => form.setData('gateway', e.target.value)}
                                >
                                    {gateways.map((gateway) => (
                                        <option key={gateway.value} value={gateway.value}>
                                            {t(gateway.label)}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                            {!manual && (
                                <Field
                                    label={t('Gateway channel code')}
                                    error={form.errors.gateway_code}
                                    hint={t('For example BRIVA on Tripay, bca_va on Midtrans, BC on Duitku.')}
                                    className="sm:col-span-2"
                                >
                                    <Input
                                        value={form.data.gateway_code}
                                        onChange={(e) => form.setData('gateway_code', e.target.value)}
                                        className="font-mono"
                                    />
                                </Field>
                            )}
                        </div>
                    </Panel>

                    {manual && (
                        <Panel title={t('Where buyers send money')}>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field
                                    label={form.data.group === 'qris' ? t('Static QRIS payload') : t('Account number')}
                                    error={form.errors.account_number}
                                    hint={
                                        form.data.group === 'qris'
                                            ? t(
                                                  'The text inside your QRIS, starts with 000201. Empty shows a demo code.',
                                              )
                                            : undefined
                                    }
                                >
                                    <Input
                                        value={form.data.account_number}
                                        onChange={(e) => form.setData('account_number', e.target.value)}
                                        className="font-mono"
                                    />
                                </Field>
                                <Field label={t('Account holder')} error={form.errors.account_name}>
                                    <Input
                                        value={form.data.account_name}
                                        onChange={(e) => form.setData('account_name', e.target.value)}
                                    />
                                </Field>
                                <Field
                                    label={t('Payment steps')}
                                    error={form.errors.instructions}
                                    hint={t('One step per line. Empty uses sensible defaults.')}
                                    className="sm:col-span-2"
                                >
                                    <Textarea
                                        value={form.data.instructions}
                                        onChange={(e) => form.setData('instructions', e.target.value)}
                                    />
                                </Field>
                                <div className="sm:col-span-2">
                                    <Switch
                                        checked={form.data.unique_code}
                                        onChange={(value) => form.setData('unique_code', value)}
                                        label={t('Add a unique code')}
                                        description={t(
                                            'Adds a few rupiah to the total, so every unpaid order waits for a different amount and you can match each transfer to one order.',
                                        )}
                                    />
                                </div>
                            </div>
                        </Panel>
                    )}

                    <Panel title={t('Fees and limits')}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label={t('Flat fee (Rp)')} error={form.errors.fee_flat}>
                                <Input
                                    type="number"
                                    min={0}
                                    value={form.data.fee_flat}
                                    onChange={(e) => form.setData('fee_flat', Number(e.target.value))}
                                />
                            </Field>
                            <Field label={t('Percentage fee (%)')} error={form.errors.fee_percent}>
                                <Input
                                    type="number"
                                    min={0}
                                    max={100}
                                    step="0.01"
                                    value={form.data.fee_percent}
                                    onChange={(e) => form.setData('fee_percent', Number(e.target.value))}
                                />
                            </Field>
                            <Field label={t('Minimum amount (Rp)')} error={form.errors.min_amount}>
                                <Input
                                    type="number"
                                    min={0}
                                    value={form.data.min_amount}
                                    onChange={(e) => form.setData('min_amount', Number(e.target.value))}
                                />
                            </Field>
                            <Field
                                label={t('Maximum amount (Rp)')}
                                error={form.errors.max_amount}
                                hint={t('Empty means no limit.')}
                            >
                                <Input
                                    type="number"
                                    min={0}
                                    value={form.data.max_amount}
                                    onChange={(e) =>
                                        form.setData('max_amount', e.target.value === '' ? '' : Number(e.target.value))
                                    }
                                />
                            </Field>
                        </div>
                        <p className="mt-4 rounded-xl bg-slate-50 p-3 text-xs text-slate-600 dark:bg-white/5 dark:text-slate-300">
                            {t('Example: an order of Rp 100.000 pays :total.', {
                                total: rupiah(
                                    100000 +
                                        feeFor(
                                            { fee_flat: form.data.fee_flat, fee_percent: form.data.fee_percent },
                                            100000,
                                        ),
                                ),
                            })}
                        </p>
                    </Panel>
                </div>

                <div className="space-y-6">
                    <Panel title={t('Appearance')}>
                        <ImageInput
                            label={t('Logo')}
                            aspect="aspect-[3/2] w-32"
                            currentUrl={method?.logo_url ?? null}
                            error={form.errors.logo}
                            onChange={(file) => form.setData('logo', file)}
                            onRemove={() => form.setData('remove_logo', true)}
                        />
                    </Panel>
                    <Panel title={t('Visibility')}>
                        <div className="space-y-4">
                            <Switch
                                checked={form.data.is_active}
                                onChange={(value) => form.setData('is_active', value)}
                                label={t('Active')}
                                description={t('Shown on the checkout page.')}
                            />
                            <Field label={t('Sort order')} error={form.errors.sort_order}>
                                <Input
                                    type="number"
                                    min={0}
                                    value={form.data.sort_order}
                                    onChange={(e) => form.setData('sort_order', Number(e.target.value))}
                                />
                            </Field>
                        </div>
                    </Panel>
                    <Button type="submit" size="lg" className="w-full" loading={form.processing}>
                        {method ? t('Save method') : t('Create method')}
                    </Button>
                </div>
            </form>
        </>
    );
}

PaymentMethodForm.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
