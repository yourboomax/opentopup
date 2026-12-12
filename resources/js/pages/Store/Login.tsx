import { Button } from '@/components/ui/button';
import { Field, Input } from '@/components/ui/form';
import StoreLayout from '@/layouts/store-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { Head, router, useForm } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { History, KeyRound, Mail, ShieldCheck, UserRoundCheck } from 'lucide-react';
import { useEffect, useState, type FormEvent, type ReactNode } from 'react';

// Matches the "three codes per ten minutes" limit loosely, mostly so a
// buyer does not hammer the button while the email is on its way.
const RESEND_AFTER_SECONDS = 60;

export default function Login({ email, minutes }: { email: string | null; minutes: number }) {
    const t = useT();

    return (
        <>
            <Head title={t('Sign in')} />

            <div className="mx-auto max-w-md px-4 pt-14 sm:px-6">
                <motion.div
                    key={email ?? 'email'}
                    initial={{ opacity: 0, y: 16 }}
                    animate={{ opacity: 1, y: 0 }}
                    className="rounded-3xl bg-white p-6 shadow-xl ring-1 shadow-slate-200/50 ring-slate-200/80 sm:p-8 dark:bg-white/[0.03] dark:shadow-none dark:ring-white/10"
                >
                    <div className="grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-500/30">
                        {email ? <KeyRound className="size-7" /> : <Mail className="size-7" />}
                    </div>
                    {email ? <CodeStep email={email} minutes={minutes} /> : <EmailStep />}
                </motion.div>

                <div className="mt-6 grid gap-2.5">
                    <Perk icon={<History className="size-4" />} text={t('All your orders in one place')} />
                    <Perk icon={<UserRoundCheck className="size-4" />} text={t('Your game IDs filled in')} />
                    <Perk icon={<ShieldCheck className="size-4" />} text={t('No password to remember')} />
                </div>
            </div>
        </>
    );
}

function EmailStep() {
    const t = useT();
    const form = useForm({ email: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('customer.login.code'));
    };

    return (
        <>
            <h1 className="mt-5 text-2xl font-extrabold tracking-tight">{t('Sign in or sign up')}</h1>
            <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {t('Enter your email, we send you a code. No password needed.')}
            </p>
            <form onSubmit={submit} className="mt-6 space-y-4">
                <Field label={t('Email')} htmlFor="email" error={form.errors.email}>
                    <Input
                        id="email"
                        type="email"
                        autoComplete="email"
                        placeholder="you@example.com"
                        value={form.data.email}
                        invalid={!!form.errors.email}
                        onChange={(event) => form.setData('email', event.target.value)}
                        autoFocus
                    />
                </Field>
                <Button type="submit" size="lg" className="w-full" loading={form.processing}>
                    {t('Send code')}
                </Button>
            </form>
        </>
    );
}

function CodeStep({ email, minutes }: { email: string; minutes: number }) {
    const t = useT();
    const form = useForm({ email, code: '' });
    const [wait, setWait] = useState(RESEND_AFTER_SECONDS);

    useEffect(() => {
        if (wait <= 0) {
            return;
        }

        const timer = window.setTimeout(() => setWait(wait - 1), 1000);

        return () => window.clearTimeout(timer);
    }, [wait]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('customer.login.verify'), { onError: () => form.reset('code') });
    };

    const resend = () => {
        router.post(
            route('customer.login.code'),
            { email },
            { preserveScroll: true, onSuccess: () => setWait(RESEND_AFTER_SECONDS) },
        );
    };

    return (
        <>
            <h1 className="mt-5 text-2xl font-extrabold tracking-tight">{t('Check your email')}</h1>
            <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {t('We sent a 6 digit code to :email. It works for :minutes minutes.', { email, minutes })}
            </p>
            <form onSubmit={submit} className="mt-6 space-y-4">
                <Field label={t('Code')} htmlFor="code" error={form.errors.code}>
                    <Input
                        id="code"
                        inputMode="numeric"
                        autoComplete="one-time-code"
                        maxLength={7}
                        placeholder="123456"
                        value={form.data.code}
                        invalid={!!form.errors.code}
                        onChange={(event) => form.setData('code', event.target.value)}
                        className="text-center font-mono text-2xl tracking-[0.5em]"
                        autoFocus
                    />
                </Field>
                <Button type="submit" size="lg" className="w-full" loading={form.processing}>
                    {t('Sign in')}
                </Button>
            </form>
            <div className="mt-5 flex items-center justify-between text-sm">
                <button
                    type="button"
                    onClick={() => router.post(route('customer.login.restart'))}
                    className="font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white"
                >
                    {t('Use another email')}
                </button>
                <button
                    type="button"
                    onClick={resend}
                    disabled={wait > 0}
                    className="font-semibold text-brand-600 hover:underline disabled:cursor-not-allowed disabled:text-slate-400 disabled:no-underline dark:text-brand-400"
                >
                    {wait > 0 ? t('Send again in :seconds s', { seconds: wait }) : t('Send the code again')}
                </button>
            </div>
        </>
    );
}

function Perk({ icon, text }: { icon: ReactNode; text: string }) {
    return (
        <div className="flex items-center gap-2 rounded-2xl bg-white/70 px-3 py-2.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-200/70 dark:bg-white/[0.03] dark:text-slate-300 dark:ring-white/10">
            <span className="text-brand-500">{icon}</span>
            {text}
        </div>
    );
}

Login.layout = (page: ReactNode) => <StoreLayout>{page}</StoreLayout>;
