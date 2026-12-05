import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ContentWithSidebar from '@/Components/layout/ContentWithSidebar';
import PageHeading from '@/Components/ui/PageHeading';
import PublicLayout from '@/Layouts/PublicLayout';
import type { PageContent } from '@/types';

export default function Default({ page }: { page: PageContent }) {
    return (
        <>
            <Head title={page.title} />
            <ContentWithSidebar>
                <article className="grid gap-6">
                    <PageHeading title={page.title}>
                        <p className="text-sm text-muted">Diperbarui {page.updatedLabel}</p>
                    </PageHeading>
                    {/* Content is sanitized on the server before it is stored. */}
                    <div className="page-body" dangerouslySetInnerHTML={{ __html: page.content }} />
                </article>
            </ContentWithSidebar>
        </>
    );
}

Default.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
