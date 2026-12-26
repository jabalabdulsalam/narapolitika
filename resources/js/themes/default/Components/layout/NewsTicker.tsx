import { Link } from '@inertiajs/react';
import type { ArticleCard } from '@/types';

function TickerItems({ articles, hidden = false }: { articles: ArticleCard[]; hidden?: boolean }) {
    return (
        <ul className="flex shrink-0 items-center" aria-hidden={hidden || undefined}>
            {articles.map((article) => (
                <li key={article.id} className="flex items-center pr-8 whitespace-nowrap">
                    <span className="mr-3 size-1.5 rounded-full bg-white/70" aria-hidden />
                    <Link href={article.url} tabIndex={hidden ? -1 : undefined} className="text-sm font-semibold hover:underline">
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
        <section aria-label="Berita terkini" className="bg-primary text-white">
            <div className="container-site flex items-stretch">
                <span className="-ml-4 flex shrink-0 items-center gap-2 bg-black/25 px-4 text-xs font-bold tracking-wider uppercase md:ml-0">
                    <span className="size-2 rounded-full bg-white motion-safe:animate-pulse" aria-hidden />
                    Terkini
                </span>
                <div className="group min-w-0 flex-1 overflow-hidden py-2.5 pl-4">
                    <div className="flex w-max animate-ticker group-hover:[animation-play-state:paused] motion-reduce:animate-none">
                        <TickerItems articles={articles} />
                        <TickerItems articles={articles} hidden />
                    </div>
                </div>
            </div>
        </section>
    );
}
