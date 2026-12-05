import { Head, router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ArticleList from '@/Components/article/ArticleList';
import ContentWithSidebar from '@/Components/layout/ContentWithSidebar';
import PageHeading from '@/Components/ui/PageHeading';
import PublicLayout from '@/Layouts/PublicLayout';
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
            <Head title="Kabar Terkini" />
            <ContentWithSidebar>
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <PageHeading title="Kabar Terkini" />
                    <label className="flex items-center gap-2 text-sm">
                        <span className="text-muted">Bulan</span>
                        <select
                            value={selectedMonth ?? ''}
                            onChange={(event) => filter(event.target.value)}
                            className="h-10 rounded-md border border-line bg-white px-3"
                        >
                            <option value="">Semua</option>
                            {months.map((month) => (
                                <option key={month.value} value={month.value}>
                                    {month.label}
                                </option>
                            ))}
                        </select>
                    </label>
                </div>
                <ArticleList list={articles} showCategory emptyMessage="Tidak ada berita pada bulan ini." />
            </ContentWithSidebar>
        </>
    );
}

Index.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
