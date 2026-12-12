import { IconButton, PageHeader, Panel, Table } from '@/components/admin/ui';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { formatDateTime, useShared } from '@/lib/utils';
import { Head } from '@inertiajs/react';
import { ExternalLink, Pencil } from 'lucide-react';
import type { ReactNode } from 'react';

interface PageRow {
    slug: string;
    title: string;
    url: string;
    edited_at: string | null;
}

export default function PagesIndex({ pages }: { pages: PageRow[] }) {
    const t = useT();
    const { locale } = useShared();

    return (
        <>
            <Head title={t('Pages')} />
            <PageHeader
                title={t('Pages')}
                description={t(
                    'Terms, privacy, refund policy and FAQ. Payment gateways check these before approving a merchant.',
                )}
            />

            <Panel padded={false}>
                <Table>
                    <thead>
                        <tr>
                            <th>{t('Page')}</th>
                            <th>{t('Text')}</th>
                            <th className="w-24" />
                        </tr>
                    </thead>
                    <tbody>
                        {pages.map((page) => (
                            <tr key={page.slug}>
                                <td>
                                    <p className="font-semibold">{page.title}</p>
                                    <p className="font-mono text-xs text-slate-500">/{page.slug}</p>
                                </td>
                                <td className="text-sm text-slate-600 dark:text-slate-300">
                                    {page.edited_at ? (
                                        <span>
                                            {t('Edited :date', { date: formatDateTime(page.edited_at, locale) })}
                                        </span>
                                    ) : (
                                        <span className="text-slate-400">
                                            {t("Bundled text, in the visitor's language")}
                                        </span>
                                    )}
                                </td>
                                <td>
                                    <div className="flex justify-end gap-1">
                                        <IconButton label={t('View')} href={page.url}>
                                            <ExternalLink className="size-4" />
                                        </IconButton>
                                        <IconButton
                                            label={t('Edit')}
                                            href={route('admin.pages.edit', { page: page.slug })}
                                        >
                                            <Pencil className="size-4" />
                                        </IconButton>
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </Table>
            </Panel>
        </>
    );
}

PagesIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
