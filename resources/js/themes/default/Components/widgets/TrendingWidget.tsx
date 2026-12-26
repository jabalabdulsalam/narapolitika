import { Link } from '@inertiajs/react';
import SectionTitle from '../ui/SectionTitle';
import type { ArticleCard } from '@/types';

/**
 * "Terpopuler": numbered list of the most-read articles over the last 7 days.
 */
export default function TrendingWidget({ articles }: { articles: ArticleCard[] }) {
    if (articles.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="trending-widget" className="rounded-lg border border-line bg-surface p-4">
            <SectionTitle as="h2">
                <span id="trending-widget">Terpopuler</span>
            </SectionTitle>
            <ol className="divide-y divide-line">
                {articles.map((article, index) => (
                    <li key={article.id} className="flex gap-3 py-3 first:pt-0 last:pb-0">
                        <span className="w-7 shrink-0 text-3xl leading-none font-extrabold text-primary tabular-nums" aria-hidden>
                            {index + 1}
                        </span>
                        <div className="grid min-w-0 gap-1">
                            <Link href={article.url} className="line-clamp-3 text-[15px] leading-snug font-bold hover:text-primary">
                                {article.title}
                            </Link>
                            <time dateTime={article.publishedAt} className="text-xs text-muted">
                                {article.publishedDate}
                            </time>
                        </div>
                    </li>
                ))}
            </ol>
        </section>
    );
}
