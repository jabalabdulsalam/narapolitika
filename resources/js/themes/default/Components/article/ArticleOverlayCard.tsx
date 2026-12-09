import { Link } from '@inertiajs/react';
import type { ArticleCard } from '@/types';
import ArticleImage from './ArticleImage';
import ArticleMeta from './ArticleMeta';

interface Props {
    article: ArticleCard;
    variant: 'large' | 'landscape' | 'portrait';
    titleSize?: 'xl' | 'lg' | 'md';
    priority?: boolean;
    className?: string;
}

/**
 * Image card with the title over a dark gradient, used by the slider and feature sections.
 */
export default function ArticleOverlayCard({ article, variant, titleSize = 'md', priority = false, className = '' }: Props) {
    const titleClass = { xl: 'text-xl md:text-2xl', lg: 'text-lg', md: 'text-base' }[titleSize];

    return (
        <article className={`group relative grid grid-cols-1 overflow-hidden rounded-lg bg-ink ${className}`}>
            <ArticleImage image={article.image} variant={variant} priority={priority} className="col-start-1 row-start-1 h-full transition-transform duration-300 group-hover:scale-[1.02]" />
            <div className="col-start-1 row-start-1 bg-gradient-to-t from-black/85 via-black/30 to-transparent" aria-hidden />
            <div className="col-start-1 row-start-1 flex flex-col gap-2 self-end p-4">
                <h3 className={`line-clamp-3 font-bold leading-snug text-white ${titleClass}`}>
                    <Link href={article.url} className="after:absolute after:inset-0">
                        {article.title}
                    </Link>
                </h3>
                <ArticleMeta article={article} className="text-white/80" />
            </div>
        </article>
    );
}
