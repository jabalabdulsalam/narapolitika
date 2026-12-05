import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ArticleList from '@/Components/article/ArticleList';
import ContentWithSidebar from '@/Components/layout/ContentWithSidebar';
import SearchForm from '@/Components/layout/SearchForm';
import PageHeading from '@/Components/ui/PageHeading';
import PublicLayout from '@/Layouts/PublicLayout';
import type { ArticleList as ArticleListData, SharedProps } from '@/types';

export default function Search({ query, articles }: { query: string; articles: ArticleListData }) {
    const { layout } = usePage<SharedProps>().props;

    return (
        <>
            <Head title={query ? `Hasil pencarian "${query}"` : 'Pencarian'} />
            <ContentWithSidebar>
                <PageHeading title={query ? `Hasil pencarian "${query}"` : 'Pencarian'}>
                    {query && <p className="text-muted">{articles.total} berita ditemukan.</p>}
                </PageHeading>
                <div className="max-w-xl">
                    <SearchForm key={query} action={layout.site.searchUrl} id="search-page" initialQuery={query} />
                </div>
                {query ? (
                    <ArticleList list={articles} showCategory emptyMessage="Tidak ada berita yang cocok. Coba kata kunci lain." />
                ) : (
                    <p className="text-muted">Ketik kata kunci untuk mencari berita.</p>
                )}
            </ContentWithSidebar>
        </>
    );
}

Search.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
