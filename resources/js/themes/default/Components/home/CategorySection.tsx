import { Link } from '@inertiajs/react';
import ArticleImage from '../article/ArticleImage';
import ArticleRow from '../article/ArticleRow';
import StoryCard from '../article/StoryCard';
import SectionTitle from '../ui/SectionTitle';
import type { ArticleCard, HomeSection } from '@/types';

function Triple({ items }: { items: ArticleCard[] }) {
    return (
        <div className="grid gap-4 sm:grid-cols-3">
            {items.map((article) => (
                <StoryCard key={article.id} article={article} />
            ))}
        </div>
    );
}

function Feature({ items }: { items: ArticleCard[] }) {
    const [lead, ...rest] = items;

    return (
        <div className="grid gap-5 md:grid-cols-2">
            <StoryCard article={lead} size="lg" />
            {rest.length > 0 && (
                <ul className="divide-y divide-line">
                    {rest.slice(0, 4).map((article) => (
                        <li key={article.id} className="py-3 first:pt-0">
                            <ArticleRow article={article} date="date" />
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

function PortraitGrid({ items }: { items: ArticleCard[] }) {
    return (
        <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
            {items.map((article) => (
                <article key={article.id} className="group relative flex flex-col gap-2">
                    <div className="overflow-hidden rounded-lg">
                        <ArticleImage image={article.image} variant="portrait" className="transition-transform duration-300 group-hover:scale-[1.02]" />
                    </div>
                    {article.category && <span className="text-xs font-semibold text-primary">{article.category.name}</span>}
                    <h3 className="line-clamp-3 text-sm leading-snug font-bold group-hover:text-primary">
                        <Link href={article.url} className="after:absolute after:inset-0">
                            {article.title}
                        </Link>
                    </h3>
                    <time dateTime={article.publishedAt} className="text-xs text-muted">
                        {article.publishedDate}
                    </time>
                </article>
            ))}
        </div>
    );
}

export default function CategorySection({ section }: { section: HomeSection }) {
    const headingId = `section-${section.id}`;

    return (
        <section aria-labelledby={headingId}>
            <SectionTitle moreUrl={section.url}>
                <span id={headingId}>{section.title}</span>
            </SectionTitle>
            {section.layout === 'triple' && <Triple items={section.items} />}
            {section.layout === 'feature' && <Feature items={section.items} />}
            {section.layout === 'portrait_grid' && <PortraitGrid items={section.items} />}
        </section>
    );
}
