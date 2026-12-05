import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ArticleList from '@/Components/article/ArticleList';
import ContentWithSidebar from '@/Components/layout/ContentWithSidebar';
import PageHeading from '@/Components/ui/PageHeading';
import PublicLayout from '@/Layouts/PublicLayout';
import type { ArticleList as ArticleListData } from '@/types';

export default function Show({ title, description, articles }: { title: string; description: string | null; articles: ArticleListData }) {
    return (
        <>
            <Head title={title} />
            <ContentWithSidebar>
                <PageHeading title={title}>{description && <p className="text-muted">{description}</p>}</PageHeading>
                <ArticleList list={articles} emptyMessage="Belum ada berita di kategori ini." />
            </ContentWithSidebar>
        </>
    );
}

Show.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
