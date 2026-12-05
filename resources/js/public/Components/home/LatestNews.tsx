import { Link } from '@inertiajs/react';
import ArticleImage from '@/Components/article/ArticleImage';
import ArticleMeta from '@/Components/article/ArticleMeta';
import SectionTitle from '@/Components/ui/SectionTitle';
import type { ArticleCard } from '@/types';

/**
 * "Berita Terkini": landscape thumbnails with category and date. The first card is larger on wide screens.
 */
export default function LatestNews({ articles }: { articles: ArticleCard[] }) {
    if (articles.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="berita-terkini">
            <SectionTitle>
                <span id="berita-terkini">Berita Terkini</span>
            </SectionTitle>
            <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                {articles.map((article, index) => (
                    <article key={article.id} className={`group relative flex flex-col gap-2 ${index === 0 ? 'col-span-2 md:row-span-2' : ''}`}>
                        <div className="overflow-hidden rounded-lg">
                            <ArticleImage image={article.image} variant="landscape" className="transition-transform duration-300 group-hover:scale-[1.02]" />
                        </div>
                        {article.category && <span className="text-xs font-semibold text-primary uppercase">{article.category.name}</span>}
                        <h3 className={`line-clamp-3 font-semibold leading-snug group-hover:text-primary ${index === 0 ? 'text-lg md:text-xl' : 'text-sm'}`}>
                            <Link href={article.url} className="after:absolute after:inset-0">
                                {article.title}
                            </Link>
                        </h3>
                        {index === 0 && article.excerpt && <p className="line-clamp-2 hidden text-sm text-muted md:block">{article.excerpt}</p>}
                        <ArticleMeta article={{ ...article, category: null }} />
                    </article>
                ))}
            </div>
        </section>
    );
}
