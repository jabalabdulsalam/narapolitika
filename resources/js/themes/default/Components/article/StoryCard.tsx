import { Link } from '@inertiajs/react';
import type { ArticleCard } from '@/types';
import ArticleImage from './ArticleImage';

/**
 * Image on top with category, title, and date in a white panel below.
 */
export default function StoryCard({ article, size = 'md' }: { article: ArticleCard; size?: 'lg' | 'md' }) {
    return (
        <article className="group relative flex flex-col overflow-hidden rounded-lg border border-line bg-surface">
            <div className="overflow-hidden">
                <ArticleImage image={article.image} variant="landscape" className="transition-transform duration-300 group-hover:scale-[1.02]" />
            </div>
            <div className="flex flex-1 flex-col gap-1.5 p-4">
                {article.category && <span className="text-xs font-semibold text-primary">{article.category.name}</span>}
                <h3 className={`line-clamp-3 leading-snug font-bold text-ink group-hover:text-primary ${size === 'lg' ? 'text-xl' : 'text-[15px]'}`}>
                    <Link href={article.url} className="after:absolute after:inset-0">
                        {article.title}
                    </Link>
                </h3>
                {size === 'lg' && article.excerpt && <p className="line-clamp-2 text-sm text-muted">{article.excerpt}</p>}
                <time dateTime={article.publishedAt} className="mt-auto pt-1 text-xs text-muted">
                    {article.publishedDate}
                </time>
            </div>
        </article>
    );
}
