import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import type { ArticleList } from '@/types';

/**
 * Numbered pagination built from the server's paginator links.
 */
export default function Pagination({ list }: { list: ArticleList }) {
    if (list.lastPage <= 1) {
        return null;
    }

    const base = 'inline-flex h-9 min-w-9 items-center justify-center rounded-md px-3 text-sm font-medium';

    return (
        <nav aria-label="Navigasi halaman" className="flex flex-wrap items-center justify-center gap-1">
            {list.links.map((link, index) => {
                const isPrevious = index === 0;
                const isNext = index === list.links.length - 1;
                const content = isPrevious ? (
                    <>
                        <ChevronLeft className="size-4" aria-hidden />
                        <span className="sr-only sm:not-sr-only">Sebelumnya</span>
                    </>
                ) : isNext ? (
                    <>
                        <span className="sr-only sm:not-sr-only">Berikutnya</span>
                        <ChevronRight className="size-4" aria-hidden />
                    </>
                ) : (
                    link.label
                );

                if (!link.url) {
                    return (
                        <span key={index} className={`${base} text-muted ${isPrevious || isNext ? 'opacity-50' : ''}`} aria-hidden={!isPrevious && !isNext}>
                            {content}
                        </span>
                    );
                }

                return (
                    <Link
                        key={index}
                        href={link.url}
                        preserveScroll={false}
                        aria-current={link.active ? 'page' : undefined}
                        className={`${base} ${link.active ? 'bg-primary text-white' : 'bg-surface hover:text-primary'}`}
                    >
                        {content}
                    </Link>
                );
            })}
        </nav>
    );
}
