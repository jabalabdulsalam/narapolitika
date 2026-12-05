import { Link } from '@inertiajs/react';
import ArticleImage from '@/Components/article/ArticleImage';
import Pagination from '@/Components/ui/Pagination';
import type { ArticleList as ArticleListData } from '@/types';

interface Props {
    list: ArticleListData;
    emptyMessage?: string;
    showCategory?: boolean;
}

/**
 * Shared list for category, tag, author, search, and archive pages: title, date, optional thumbnail, numbered pages.
 */
export default function ArticleList({ list, emptyMessage = 'Belum ada berita.', showCategory = false }: Props) {
    if (list.items.length === 0) {
        return <p className="rounded-lg bg-white p-8 text-center text-muted">{emptyMessage}</p>;
    }

    return (
        <div className="grid gap-6">
            <ul className="divide-y divide-line rounded-lg bg-white px-4 md:px-6">
                {list.items.map((article) => (
                    <li key={article.id}>
                        <article className="group relative flex gap-4 py-5">
                            <div className="flex min-w-0 flex-1 flex-col gap-2">
                                {showCategory && article.category && <span className="text-xs font-semibold text-primary uppercase">{article.category.name}</span>}
                                <h2 className="line-clamp-3 text-base font-bold leading-snug group-hover:text-primary md:text-lg">
                                    <Link href={article.url} className="after:absolute after:inset-0">
                                        {article.title}
                                    </Link>
                                </h2>
                                <time dateTime={article.publishedAt} className="text-sm text-muted">
                                    {article.publishedDate}
                                </time>
                            </div>
                            {article.image && (
                                <div className="w-24 shrink-0 overflow-hidden rounded-md md:w-32">
                                    <ArticleImage image={article.image} variant="square" />
                                </div>
                            )}
                        </article>
                    </li>
                ))}
            </ul>
            <Pagination list={list} />
        </div>
    );
}
