import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ArticleList from '@/Components/article/ArticleList';
import ContentWithSidebar from '@/Components/layout/ContentWithSidebar';
import PageHeading from '@/Components/ui/PageHeading';
import PublicLayout from '@/Layouts/PublicLayout';
import type { ArticleList as ArticleListData } from '@/types';

export default function Show({ title, articles }: { title: string; articles: ArticleListData }) {
    return (
        <>
            <Head title={`#${title}`} />
            <ContentWithSidebar>
                <PageHeading title={`#${title}`} eyebrow="Tag" />
                <ArticleList list={articles} showCategory emptyMessage="Belum ada berita dengan tag ini." />
            </ContentWithSidebar>
        </>
    );
}

Show.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
