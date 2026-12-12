import { Button } from '@/components/ui/button';
import { Field, Input } from '@/components/ui/form';
import StoreLayout from '@/layouts/store-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { useShared } from '@/lib/utils';
import { Head, useForm } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { MessageCircle, ReceiptText, Search, ShieldCheck } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

export default function Lookup() {
    const t = useT();
    const { store } = useShared();
    const form = useForm({ invoice: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('invoices.find'));
    };

    return (
        <>
            <Head title={t('Check order')} />

            <div className="mx-auto max-w-xl px-4 pt-14 sm:px-6">
                <motion.div
                    initial={{ opacity: 0, y: 16 }}
                    animate={{ opacity: 1, y: 0 }}
                    className="rounded-3xl bg-white p-6 shadow-xl ring-1 shadow-slate-200/50 ring-slate-200/80 sm:p-8 dark:bg-white/[0.03] dark:shadow-none dark:ring-white/10"
                >
                    <motion.div
                        initial={{ scale: 0.6, rotate: -12 }}
                        animate={{ scale: 1, rotate: 0 }}
                        transition={{ type: 'spring', stiffness: 220, damping: 14 }}
                        className="grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-500/30"
                    >
                        <ReceiptText className="size-7" />
                    </motion.div>
                    <h1 className="mt-5 text-2xl font-extrabold tracking-tight">{t('Check your order')}</h1>
                    <p className="mt-1.5 text-sm text-slate-500 dark:text-slate-400">
                        {t('Enter the invoice number from your order page or WhatsApp message.')}
                    </p>

                    <form onSubmit={submit} className="mt-6 space-y-4">
                        <Field label={t('Invoice number')} htmlFor="invoice" error={form.errors.invoice}>
                            <Input
                                id="invoice"
                                value={form.data.invoice}
                                onChange={(event) => form.setData('invoice', event.target.value.toUpperCase())}
                                placeholder="OT-261213-K7QX9P2M"
                                className="font-mono tracking-wider"
                                invalid={!!form.errors.invoice}
                                autoFocus
                                autoComplete="off"
                                maxLength={40}
                            />
                        </Field>
                        <Button type="submit" size="lg" className="w-full" loading={form.processing}>
                            <Search className="size-4" />
                            {t('Find order')}
                        </Button>
                    </form>
                </motion.div>

                <div className="mt-6 grid gap-3 sm:grid-cols-2">
                    <Tip icon={<ShieldCheck className="size-5" />} title={t('Private by design')}>
                        {t('Phone numbers and emails are partly hidden on the order page.')}
                    </Tip>
                    {store.support_whatsapp && (
                        <Tip icon={<MessageCircle className="size-5" />} title={t('Lost your invoice?')}>
                            <a
                                href={`https://wa.me/${store.support_whatsapp}`}
                                target="_blank"
                                rel="noreferrer"
                                className="font-semibold text-brand-600 hover:underline dark:text-brand-400"
                            >
                                {t('Message our support')}
                            </a>
                        </Tip>
                    )}
                </div>
            </div>
        </>
    );
}

Lookup.layout = (page: ReactNode) => <StoreLayout>{page}</StoreLayout>;

function Tip({ icon, title, children }: { icon: ReactNode; title: string; children: ReactNode }) {
    return (
        <div className="flex gap-3 rounded-2xl bg-white/70 p-4 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:ring-white/10">
            <span className="text-brand-500">{icon}</span>
            <div>
                <p className="text-sm font-bold">{title}</p>
                <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{children}</p>
            </div>
        </div>
    );
}
