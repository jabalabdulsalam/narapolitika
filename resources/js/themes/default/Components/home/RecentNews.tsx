import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import ArticleRow from '../article/ArticleRow';
import SectionTitle from '../ui/SectionTitle';
import type { ArticleCard } from '@/types';

/**
 * "Kabar Terkini": two columns of thumbnail rows, linking to the full archive.
 */
export default function RecentNews({ articles, archiveUrl }: { articles: ArticleCard[]; archiveUrl: string }) {
    if (articles.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="kabar-terkini">
            <SectionTitle moreUrl={archiveUrl} moreLabel="Indeks">
                <span id="kabar-terkini">Kabar Terkini</span>
            </SectionTitle>
            <ul className="grid gap-x-6 md:grid-cols-2">
                {articles.map((article) => (
                    <li key={article.id} className="border-b border-line py-4 first:pt-0 md:[&:nth-child(2)]:pt-0">
                        <ArticleRow article={article} />
                    </li>
                ))}
            </ul>
            <Link
                href={archiveUrl}
                className="mt-4 flex items-center justify-center gap-1 rounded-lg border border-line bg-surface px-4 py-3 text-sm font-semibold text-primary hover:border-primary"
            >
                Lihat semua berita
                <ChevronRight className="size-4" aria-hidden />
            </Link>
        </section>
    );
}
