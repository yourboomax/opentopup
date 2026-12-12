import { ConfirmDelete, PageHeader, Panel } from '@/components/admin/ui';
import { Button, buttonClass } from '@/components/ui/button';
import { Field, Textarea } from '@/components/ui/form';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { Head, router, useForm } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

interface EditablePage {
    slug: string;
    title: string;
    url: string;
    body: string;
    edited: boolean;
}

export default function PageEdit({ page }: { page: EditablePage }) {
    const t = useT();
    const form = useForm({ body: page.body });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(route('admin.pages.update', { page: page.slug }));
    };

    return (
        <>
            <Head title={page.title} />
            <PageHeader
                title={page.title}
                description={
                    page.edited
                        ? t('Your own text, shown in every language.')
                        : t(
                              'Bundled text with your store name and contacts filled in. Saving makes it your own text for every language.',
                          )
                }
                actions={
                    <a href={page.url} target="_blank" rel="noreferrer" className={buttonClass('secondary')}>
                        <ExternalLink className="size-4" />
                        {t('View page')}
                    </a>
                }
            />

            <form onSubmit={submit}>
                <Panel>
                    <Field
                        label={t('Text (Markdown)')}
                        htmlFor="body"
                        error={form.errors.body}
                        hint={
                            page.slug === 'faq'
                                ? t('Every "## " heading becomes a question, the text below it the answer.')
                                : t(
                                      '"## " starts a heading, "- " a list item, [text](https://...) is a link. HTML is removed.',
                                  )
                        }
                    >
                        <Textarea
                            id="body"
                            rows={24}
                            value={form.data.body}
                            invalid={!!form.errors.body}
                            onChange={(event) => form.setData('body', event.target.value)}
                            className="font-mono text-sm leading-relaxed"
                        />
                    </Field>

                    <div className="mt-5 flex flex-wrap items-center justify-between gap-3">
                        {page.edited ? (
                            <ConfirmDelete
                                title={t('Restore the bundled text?')}
                                description={t(
                                    "Your edits to this page are deleted and the bundled text comes back, in the visitor's language.",
                                )}
                                onConfirm={() => router.delete(route('admin.pages.destroy', { page: page.slug }))}
                            >
                                {(open) => (
                                    <Button type="button" variant="ghost" onClick={open}>
                                        {t('Restore bundled text')}
                                    </Button>
                                )}
                            </ConfirmDelete>
                        ) : (
                            <span />
                        )}
                        <Button type="submit" loading={form.processing}>
                            {t('Save page')}
                        </Button>
                    </div>
                </Panel>
            </form>
        </>
    );
}

PageEdit.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
