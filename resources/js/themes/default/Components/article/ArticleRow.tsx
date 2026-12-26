import { Link } from '@inertiajs/react';
import type { ArticleCard } from '@/types';
import ArticleImage from './ArticleImage';

/**
 * Thumbnail on the left; category, title, and time on the right.
 */
export default function ArticleRow({ article, date = 'human' }: { article: ArticleCard; date?: 'human' | 'date' }) {
    return (
        <article className="group relative flex gap-3">
            <div className="w-28 shrink-0 overflow-hidden rounded-md md:w-32">
                <ArticleImage image={article.image} variant="landscape" className="transition-transform duration-300 group-hover:scale-[1.03]" />
            </div>
            <div className="flex min-w-0 flex-1 flex-col gap-1">
                {article.category && <span className="text-xs font-semibold text-primary">{article.category.name}</span>}
                <h3 className="line-clamp-3 text-[15px] leading-snug font-bold text-ink group-hover:text-primary">
                    <Link href={article.url} className="after:absolute after:inset-0">
                        {article.title}
                    </Link>
                </h3>
                <time dateTime={article.publishedAt} className="text-xs text-muted">
                    {date === 'human' ? article.publishedHuman : article.publishedDate}
                </time>
            </div>
        </article>
    );
}
