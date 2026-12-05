import type { ArticleCard } from '@/types';

interface Props {
    article: ArticleCard;
    date?: 'human' | 'date';
    spread?: boolean;
    className?: string;
}

export default function ArticleMeta({ article, date = 'human', spread = false, className = 'text-muted' }: Props) {
    return (
        <p className={`flex items-center gap-3 text-xs ${spread ? 'justify-between' : ''} ${className}`}>
            {article.category && <span>{article.category.name}</span>}
            <time dateTime={article.publishedAt}>{date === 'human' ? article.publishedHuman : article.publishedDate}</time>
        </p>
    );
}
