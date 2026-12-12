import { Logo } from '@/components/store/logo';
import { Button } from '@/components/ui/button';
import { Field, Input } from '@/components/ui/form';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { useShared } from '@/lib/utils';
import { Head, Link, useForm } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { LockKeyhole } from 'lucide-react';
import type { FormEvent } from 'react';

export default function Login() {
    const { store, demoLogin } = useShared();
    const t = useT();
    const form = useForm({ email: demoLogin?.email ?? '', password: '', remember: false });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(route('admin.login.store'), { onFinish: () => form.reset('password') });
    };

    return (
        <div className="relative grid min-h-screen place-items-center overflow-hidden px-4">
            <Head title={t('Sign in')} />
            <div className="absolute top-1/4 left-1/2 h-96 w-[720px] -translate-x-1/2 rounded-full bg-brand-500/20 blur-[120px]" />

            <motion.div
                initial={{ opacity: 0, y: 16 }}
                animate={{ opacity: 1, y: 0 }}
                className="relative w-full max-w-sm"
            >
                <Link href={route('home')} className="mb-8 flex justify-center">
                    <Logo store={store} />
                </Link>
                <div className="rounded-3xl bg-white p-7 shadow-xl ring-1 ring-slate-200/80 dark:bg-ink-900 dark:ring-white/10">
                    <div className="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                        <LockKeyhole className="size-5" />
                    </div>
                    <h1 className="mt-4 text-xl font-extrabold tracking-tight">{t('Admin sign in')}</h1>
                    <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        {t('Manage orders, products and payments.')}
                    </p>

                    <form onSubmit={submit} className="mt-6 space-y-4">
                        <Field label={t('Email')} htmlFor="email" error={form.errors.email}>
                            <Input
                                id="email"
                                type="email"
                                autoComplete="username"
                                value={form.data.email}
                                invalid={!!form.errors.email}
                                onChange={(event) => form.setData('email', event.target.value)}
                                autoFocus
                            />
                        </Field>
                        <Field label={t('Password')} htmlFor="password" error={form.errors.password}>
                            <Input
                                id="password"
                                type="password"
                                autoComplete="current-password"
                                value={form.data.password}
                                invalid={!!form.errors.password}
                                onChange={(event) => form.setData('password', event.target.value)}
                            />
                        </Field>
                        <label className="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                            <input
                                type="checkbox"
                                checked={form.data.remember}
                                onChange={(event) => form.setData('remember', event.target.checked)}
                                className="size-4 rounded border-slate-300 accent-brand-500"
                            />
                            {t('Keep me signed in')}
                        </label>
                        <Button type="submit" size="lg" className="w-full" loading={form.processing}>
                            {t('Sign in')}
                        </Button>
                    </form>
                </div>
                {demoLogin && (
                    <p className="mt-4 text-center text-xs text-slate-500">
                        {t('Demo login: :email / :password', {
                            email: demoLogin.email,
                            password: demoLogin.password,
                        })}
                    </p>
                )}
            </motion.div>
        </div>
    );
}
