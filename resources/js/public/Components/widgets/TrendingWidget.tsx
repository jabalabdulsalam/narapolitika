import { Link } from '@inertiajs/react';
import SectionTitle from '@/Components/ui/SectionTitle';
import type { ArticleCard } from '@/types';

/**
 * Numbered list of titles only, most-read over the last 7 days.
 */
export default function TrendingWidget({ articles }: { articles: ArticleCard[] }) {
    if (articles.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="trending-widget" className="rounded-lg bg-white p-4">
            <SectionTitle as="h2">
                <span id="trending-widget">Trending</span>
            </SectionTitle>
            <ol className="divide-y divide-line">
                {articles.map((article, index) => (
                    <li key={article.id} className="flex gap-3 py-3 first:pt-1 last:pb-0">
                        <span className="w-6 shrink-0 text-xl leading-tight font-bold text-accent tabular-nums">{index + 1}.</span>
                        <Link href={article.url} className="line-clamp-3 font-semibold leading-snug hover:text-primary">
                            {article.title}
                        </Link>
                    </li>
                ))}
            </ol>
        </section>
    );
}
