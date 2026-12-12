import { ImageInput, PageHeader, Panel } from '@/components/admin/ui';
import { Button } from '@/components/ui/button';
import { Field, Input, Switch, Textarea } from '@/components/ui/form';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { Head, useForm } from '@inertiajs/react';
import { Zap } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

interface Settings {
    site_name: string;
    tagline: string | null;
    logo_url: string | null;
    primary_color: string;
    accent_color: string;
    support_email: string | null;
    support_whatsapp: string | null;
    instagram: string | null;
    tiktok: string | null;
    announcement: string | null;
    footer_note: string | null;
    alert_email: string | null;
    // Switches arrive as "1" or "0".
    alert_new_manual: string | null;
    alert_paid: string | null;
    alert_failed: string | null;
}

export default function SettingsPage({ settings }: { settings: Settings }) {
    const t = useT();
    const form = useForm({
        site_name: settings.site_name,
        tagline: settings.tagline ?? '',
        logo: null as File | null,
        remove_logo: false,
        primary_color: settings.primary_color,
        accent_color: settings.accent_color,
        support_email: settings.support_email ?? '',
        support_whatsapp: settings.support_whatsapp ?? '',
        instagram: settings.instagram ?? '',
        tiktok: settings.tiktok ?? '',
        announcement: settings.announcement ?? '',
        footer_note: settings.footer_note ?? '',
        alert_email: settings.alert_email ?? '',
        alert_new_manual: settings.alert_new_manual === '1',
        alert_paid: settings.alert_paid === '1',
        alert_failed: settings.alert_failed === '1',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, _method: 'put' }));
        form.post(route('admin.settings.update'), { forceFormData: true, preserveScroll: true });
    };

    return (
        <>
            <Head title={t('Settings')} />
            <PageHeader
                title={t('Settings')}
                description={t('Name, logo, colors and contact details. Changes go live right away.')}
            />

            <form onSubmit={submit} className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                <div className="space-y-6">
                    <Panel title={t('Brand')}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label={t('Store name')} error={form.errors.site_name}>
                                <Input
                                    value={form.data.site_name}
                                    onChange={(e) => form.setData('site_name', e.target.value)}
                                />
                            </Field>
                            <Field label={t('Tagline')} error={form.errors.tagline}>
                                <Input
                                    value={form.data.tagline}
                                    onChange={(e) => form.setData('tagline', e.target.value)}
                                />
                            </Field>
                            <ColorField
                                label={t('Primary color')}
                                value={form.data.primary_color}
                                error={form.errors.primary_color}
                                onChange={(value) => form.setData('primary_color', value)}
                            />
                            <ColorField
                                label={t('Accent color')}
                                value={form.data.accent_color}
                                error={form.errors.accent_color}
                                onChange={(value) => form.setData('accent_color', value)}
                            />
                        </div>
                    </Panel>

                    <Panel title={t('Contact')}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label={t('WhatsApp')}
                                error={form.errors.support_whatsapp}
                                hint={t('International format, for example 6281234567890.')}
                            >
                                <Input
                                    value={form.data.support_whatsapp}
                                    onChange={(e) => form.setData('support_whatsapp', e.target.value)}
                                />
                            </Field>
                            <Field label={t('Support email')} error={form.errors.support_email}>
                                <Input
                                    type="email"
                                    value={form.data.support_email}
                                    onChange={(e) => form.setData('support_email', e.target.value)}
                                />
                            </Field>
                            <Field label={t('Instagram username')} error={form.errors.instagram}>
                                <Input
                                    value={form.data.instagram}
                                    onChange={(e) => form.setData('instagram', e.target.value)}
                                />
                            </Field>
                            <Field label={t('TikTok username')} error={form.errors.tiktok}>
                                <Input
                                    value={form.data.tiktok}
                                    onChange={(e) => form.setData('tiktok', e.target.value)}
                                />
                            </Field>
                        </div>
                    </Panel>

                    <Panel title={t('Messages')}>
                        <div className="space-y-4">
                            <Field
                                label={t('Announcement bar')}
                                error={form.errors.announcement}
                                hint={t('Shown above the header on every page. Empty hides it.')}
                            >
                                <Input
                                    value={form.data.announcement}
                                    onChange={(e) => form.setData('announcement', e.target.value)}
                                    maxLength={200}
                                />
                            </Field>
                            <Field label={t('Footer text')} error={form.errors.footer_note}>
                                <Textarea
                                    value={form.data.footer_note}
                                    onChange={(e) => form.setData('footer_note', e.target.value)}
                                    maxLength={300}
                                />
                            </Field>
                        </div>
                    </Panel>

                    <Panel title={t('Admin alerts')}>
                        <div className="space-y-4">
                            <Field
                                label={t('Send alerts to')}
                                error={form.errors.alert_email}
                                hint={t('One or more emails, separated by commas. Empty sends to every admin account.')}
                            >
                                <Input
                                    value={form.data.alert_email}
                                    onChange={(e) => form.setData('alert_email', e.target.value)}
                                    placeholder="owner@example.com, cs@example.com"
                                />
                            </Field>
                            <Switch
                                checked={form.data.alert_new_manual}
                                onChange={(value) => form.setData('alert_new_manual', value)}
                                label={t('New manual transfer')}
                                description={t('An order waits for a transfer you confirm by hand.')}
                            />
                            <Switch
                                checked={form.data.alert_failed}
                                onChange={(value) => form.setData('alert_failed', value)}
                                label={t('Delivery failed')}
                                description={t('The supplier could not deliver, retry or refund it.')}
                            />
                            <Switch
                                checked={form.data.alert_paid}
                                onChange={(value) => form.setData('alert_paid', value)}
                                label={t('Every paid order')}
                                description={t('One email per sale. Handy for small stores, noisy for big ones.')}
                            />
                        </div>
                    </Panel>
                </div>

                <div className="space-y-6">
                    <Panel title={t('Logo')}>
                        <ImageInput
                            label={t('Logo image')}
                            aspect="aspect-[3/1] w-48"
                            currentUrl={settings.logo_url}
                            error={form.errors.logo}
                            onChange={(file) => form.setData('logo', file)}
                            onRemove={() => form.setData('remove_logo', true)}
                        />
                        <p className="mt-3 text-xs text-slate-500">
                            {t('Without a logo the store name is shown next to a generated mark.')}
                        </p>
                    </Panel>
                    <Panel title={t('Preview')}>
                        <div
                            className="rounded-2xl p-5 text-white"
                            style={{
                                background: `linear-gradient(135deg, ${form.data.primary_color}, ${form.data.accent_color})`,
                            }}
                        >
                            <div className="flex items-center gap-2 font-extrabold">
                                <span className="grid size-8 place-items-center rounded-lg bg-white/20">
                                    <Zap className="size-4 fill-white" />
                                </span>
                                {form.data.site_name}
                            </div>
                            <p className="mt-3 text-sm opacity-90">{form.data.tagline}</p>
                            <span
                                className="mt-4 inline-block rounded-lg bg-white px-3 py-1.5 text-xs font-bold"
                                style={{ color: form.data.primary_color }}
                            >
                                {t('Top up')}
                            </span>
                        </div>
                    </Panel>
                    <Button type="submit" size="lg" className="w-full" loading={form.processing}>
                        {t('Save settings')}
                    </Button>
                </div>
            </form>
        </>
    );
}

SettingsPage.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function ColorField({
    label,
    value,
    error,
    onChange,
}: {
    label: string;
    value: string;
    error?: string;
    onChange: (value: string) => void;
}) {
    return (
        <Field label={label} error={error}>
            <div className="flex gap-2">
                <input
                    type="color"
                    value={value}
                    onChange={(e) => onChange(e.target.value)}
                    className="h-11 w-14 cursor-pointer rounded-xl border-0 bg-transparent"
                />
                <Input value={value} onChange={(e) => onChange(e.target.value)} className="font-mono" maxLength={7} />
            </div>
        </Field>
    );
}
