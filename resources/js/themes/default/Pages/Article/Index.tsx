import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ArticleList from '../../Components/article/ArticleList';
import ContentWithSidebar from '../../Components/layout/ContentWithSidebar';
import PageHeading from '../../Components/ui/PageHeading';
import Select from '../../Components/ui/Select';
import PublicLayout from '../../Layouts/PublicLayout';
import type { ArticleList as ArticleListData } from '@/types';

interface Props {
    articles: ArticleListData;
    months: { value: string; label: string }[];
    selectedMonth: string | null;
}

export default function Index({ articles, months, selectedMonth }: Props) {
    function filter(month: string) {
        router.get(window.location.pathname, month ? { bulan: month } : {}, { preserveScroll: true });
    }

    return (
        <>
            <ContentWithSidebar>
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <PageHeading title="Kabar Terkini" />
                    <div className="flex items-center gap-2 text-sm">
                        <span className="text-muted" aria-hidden>
                            Bulan
                        </span>
                        <Select
                            label="Filter bulan"
                            value={selectedMonth ?? ''}
                            options={[{ value: '', label: 'Semua' }, ...months]}
                            onChange={filter}
                            className="h-10 min-w-40 rounded-md border border-line bg-surface px-3 hover:border-ink/30"
                        />
                    </div>
                </div>
                <ArticleList list={articles} showCategory emptyMessage="Tidak ada berita pada bulan ini." />
            </ContentWithSidebar>
        </>
    );
}

Index.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
