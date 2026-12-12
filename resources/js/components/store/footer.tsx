import { Logo } from '@/components/store/logo';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { useShared } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { AtSign, Landmark, Mail, MessageCircle, QrCode, Wallet } from 'lucide-react';
import type { ReactNode } from 'react';

export function Footer() {
    const t = useT();
    const { store, showcase } = useShared();

    return (
        <footer className="relative mt-24 border-t border-slate-200/70 bg-white/60 dark:border-white/5 dark:bg-white/[0.02]">
            <div className="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-3 lg:grid-cols-5 lg:px-8">
                <div className="space-y-4 md:col-span-3 lg:col-span-2">
                    <Logo store={store} />
                    <p className="max-w-sm text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                        {store.footer_note || store.tagline}
                    </p>
                    <div className="flex gap-2">
                        {store.instagram && (
                            <SocialLink href={`https://instagram.com/${store.instagram}`} label="Instagram">
                                <AtSign className="size-4" />
                            </SocialLink>
                        )}
                        {store.support_whatsapp && (
                            <SocialLink href={`https://wa.me/${store.support_whatsapp}`} label="WhatsApp">
                                <MessageCircle className="size-4" />
                            </SocialLink>
                        )}
                        {store.support_email && (
                            <SocialLink href={`mailto:${store.support_email}`} label="Email">
                                <Mail className="size-4" />
                            </SocialLink>
                        )}
                    </div>
                </div>

                <div>
                    <h3 className="text-sm font-bold">{t('Store')}</h3>
                    <ul className="mt-4 space-y-2.5 text-sm text-slate-500 dark:text-slate-400">
                        <li>
                            <Link
                                href={route('home')}
                                className="transition hover:text-brand-600 dark:hover:text-brand-400"
                            >
                                {t('All products')}
                            </Link>
                        </li>
                        <li>
                            <Link
                                href={route('invoices.lookup')}
                                className="transition hover:text-brand-600 dark:hover:text-brand-400"
                            >
                                {t('Check order')}
                            </Link>
                        </li>
                        {store.support_whatsapp && (
                            <li>
                                <a
                                    href={`https://wa.me/${store.support_whatsapp}`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="transition hover:text-brand-600 dark:hover:text-brand-400"
                                >
                                    {t('Customer support')}
                                </a>
                            </li>
                        )}
                    </ul>
                </div>

                <div>
                    <h3 className="text-sm font-bold">{t('Help')}</h3>
                    <ul className="mt-4 space-y-2.5 text-sm text-slate-500 dark:text-slate-400">
                        {[
                            { page: 'faq', label: 'FAQ' },
                            { page: 'terms', label: 'Terms and conditions' },
                            { page: 'privacy', label: 'Privacy policy' },
                            { page: 'refund-policy', label: 'Refund policy' },
                        ].map((item) => (
                            <li key={item.page}>
                                <Link
                                    href={route('pages.show', { page: item.page })}
                                    className="transition hover:text-brand-600 dark:hover:text-brand-400"
                                >
                                    {t(item.label)}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>

                <div>
                    <h3 className="text-sm font-bold">{t('Payment')}</h3>
                    <div className="mt-4 flex flex-wrap gap-2">
                        {[
                            { icon: QrCode, label: 'QRIS' },
                            { icon: Wallet, label: 'E-Wallet' },
                            { icon: Landmark, label: t('Bank transfer') },
                        ].map(({ icon: Icon, label }) => (
                            <span
                                key={label}
                                className="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-600 dark:bg-white/5 dark:text-slate-300"
                            >
                                <Icon className="size-3.5" />
                                {label}
                            </span>
                        ))}
                    </div>
                </div>
            </div>
            <div className="border-t border-slate-200/70 py-6 text-center text-xs text-slate-400 dark:border-white/5">
                © {new Date().getFullYear()} {store.name}. {t('All rights reserved.')}
                {showcase && (
                    <>
                        {' '}
                        {t('Demo catalog by')}{' '}
                        <a
                            href={showcase.partner.url}
                            target="_blank"
                            rel="noreferrer"
                            className="font-semibold hover:text-brand-600"
                        >
                            {showcase.partner.name}
                        </a>
                        .
                    </>
                )}
            </div>
        </footer>
    );
}

function SocialLink({ href, label, children }: { href: string; label: string; children: ReactNode }) {
    return (
        <a
            href={href}
            target="_blank"
            rel="noreferrer"
            aria-label={label}
            className="grid size-9 place-items-center rounded-xl bg-slate-100 text-slate-600 transition hover:bg-brand-500 hover:text-white dark:bg-white/5 dark:text-slate-300 dark:hover:bg-brand-500"
        >
            {children}
        </a>
    );
}
