import { Link } from '@inertiajs/react';
import type { ArticleCard } from '@/types';

function TickerItems({ articles, hidden = false }: { articles: ArticleCard[]; hidden?: boolean }) {
    return (
        <ul className="flex shrink-0 items-center" aria-hidden={hidden || undefined}>
            {articles.map((article) => (
                <li key={article.id} className="flex items-center pr-8 whitespace-nowrap">
                    <span className="mr-3 size-2 rounded-full bg-primary" aria-hidden />
                    <Link href={article.url} tabIndex={hidden ? -1 : undefined} className="text-sm font-semibold hover:text-primary">
                        {article.title}
                    </Link>
                </li>
            ))}
        </ul>
    );
}

/**
 * Latest headlines scrolling horizontally; pauses on hover and stops for reduced-motion users.
 */
export default function NewsTicker({ articles }: { articles: ArticleCard[] }) {
    if (articles.length === 0) {
        return null;
    }

    return (
        <section aria-label="Berita terkini" className="container-site pt-6">
            <div className="group overflow-hidden rounded-md bg-line/70 py-3">
                <div className="flex w-max animate-ticker group-hover:[animation-play-state:paused] motion-reduce:animate-none">
                    <TickerItems articles={articles} />
                    <TickerItems articles={articles} hidden />
                </div>
            </div>
        </section>
    );
}
