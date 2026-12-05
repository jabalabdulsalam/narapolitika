import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import ArticleListItem from '@/Components/article/ArticleListItem';
import SectionTitle from '@/Components/ui/SectionTitle';
import type { ArticleCard } from '@/types';

/**
 * "Kabar Terkini": compact list with time, linking to the full archive.
 */
export default function RecentNews({ articles, archiveUrl }: { articles: ArticleCard[]; archiveUrl: string }) {
    if (articles.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="kabar-terkini">
            <SectionTitle>
                <span id="kabar-terkini">Kabar Terkini</span>
            </SectionTitle>
            <div className="rounded-lg bg-white px-4">
                <ul className="divide-y divide-line">
                    {articles.map((article) => (
                        <li key={article.id} className="py-4">
                            <ArticleListItem article={article} />
                        </li>
                    ))}
                </ul>
                <div className="flex justify-end border-t border-line py-3">
                    <Link href={archiveUrl} className="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline">
                        Lihat Selengkapnya
                        <ChevronRight className="size-4" aria-hidden />
                    </Link>
                </div>
            </div>
        </section>
    );
}
