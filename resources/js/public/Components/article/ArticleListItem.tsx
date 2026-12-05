import { Link } from '@inertiajs/react';
import type { ArticleCard } from '@/types';
import ArticleImage from './ArticleImage';
import ArticleMeta from './ArticleMeta';

interface Props {
    article: ArticleCard;
    date?: 'human' | 'date';
    size?: 'md' | 'sm';
}

/**
 * Title and meta on the left, square thumbnail on the right.
 */
export default function ArticleListItem({ article, date = 'human', size = 'md' }: Props) {
    return (
        <article className="group relative flex gap-3">
            <div className="flex min-w-0 flex-1 flex-col justify-between gap-2">
                <h3 className={`line-clamp-3 font-semibold leading-snug text-ink group-hover:text-primary ${size === 'md' ? 'text-[15px]' : 'text-sm'}`}>
                    <Link href={article.url} className="after:absolute after:inset-0">
                        {article.title}
                    </Link>
                </h3>
                <ArticleMeta article={article} date={date} spread={size === 'sm'} />
            </div>
            <div className={`shrink-0 overflow-hidden rounded-md ${size === 'md' ? 'w-20' : 'w-[72px]'}`}>
                <ArticleImage image={article.image} variant="square" />
            </div>
        </article>
    );
}
