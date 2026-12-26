import ArticleListItem from '../article/ArticleListItem';
import SectionTitle from '../ui/SectionTitle';
import type { ArticleCard } from '@/types';

export default function LatestWidget({ articles, title = 'Terkini' }: { articles: ArticleCard[]; title?: string }) {
    if (articles.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="latest-widget" className="rounded-lg border border-line bg-surface p-4">
            <SectionTitle as="h2">
                <span id="latest-widget">{title}</span>
            </SectionTitle>
            <ul className="divide-y divide-line">
                {articles.map((article) => (
                    <li key={article.id} className="py-3 first:pt-1 last:pb-0">
                        <ArticleListItem article={article} size="sm" />
                    </li>
                ))}
            </ul>
        </section>
    );
}
