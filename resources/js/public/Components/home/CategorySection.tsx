import { Link } from '@inertiajs/react';
import ArticleImage from '@/Components/article/ArticleImage';
import ArticleListItem from '@/Components/article/ArticleListItem';
import ArticleOverlayCard from '@/Components/article/ArticleOverlayCard';
import SectionTitle from '@/Components/ui/SectionTitle';
import type { ArticleCard, HomeSection } from '@/types';

function Triple({ items }: { items: ArticleCard[] }) {
    return (
        <div className="grid gap-4 md:grid-cols-3">
            {items.map((article) => (
                <div key={article.id} className="rounded-lg bg-white p-3">
                    <ArticleListItem article={article} date="date" size="sm" />
                </div>
            ))}
        </div>
    );
}

function ListPanel({ title, items }: { title: string; items: ArticleCard[] }) {
    return (
        <div className="rounded-lg bg-white">
            <h3 className="flex items-center gap-2 border-b border-line px-4 py-3 text-sm font-bold">
                <span aria-hidden className="h-4 w-1 rounded-sm bg-accent" />
                {title}
            </h3>
            {items.length > 0 ? (
                <ul className="max-h-[420px] divide-y divide-line overflow-y-auto px-4">
                    {items.map((article) => (
                        <li key={article.id} className="py-3">
                            <ArticleListItem article={article} date="date" size="sm" />
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="px-4 py-6 text-sm text-muted">Belum ada artikel.</p>
            )}
        </div>
    );
}

function Feature({ section }: { section: HomeSection }) {
    const [lead, ...rest] = section.items;

    return (
        <div className="grid gap-4 md:grid-cols-3">
            <ArticleOverlayCard article={lead} variant="portrait" titleSize="lg" className="md:h-full [&_img]:md:h-full" />
            <ListPanel title={`Terbaru di ${section.title}`} items={rest} />
            <ListPanel title={`Trending di ${section.title}`} items={section.trending} />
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
                    {article.category && <span className="text-xs font-semibold tracking-wide text-primary uppercase">{article.category.name}</span>}
                    <h3 className="line-clamp-2 text-sm font-semibold leading-snug group-hover:text-primary">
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
            {section.layout === 'feature' && <Feature section={section} />}
            {section.layout === 'portrait_grid' && <PortraitGrid items={section.items} />}
        </section>
    );
}
