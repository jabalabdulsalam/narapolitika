import { Link } from '@inertiajs/react';
import ArticleImage from '../article/ArticleImage';
import type { MagazineIssueCard } from '@/types';

export default function IssueCard({ issue }: { issue: MagazineIssueCard }) {
    return (
        <article className="group relative grid gap-1">
            <div className="mb-2 overflow-hidden rounded-md border border-line shadow-sm">
                <ArticleImage image={issue.cover} variant="portrait" className="transition-transform group-hover:scale-105" />
            </div>
            <p className="text-xs font-bold text-primary uppercase">
                Edisi {issue.edition} · {issue.year}
            </p>
            <p className="text-xs text-muted">{issue.publishedDate}</p>
            <h3 className="line-clamp-2 font-bold leading-snug group-hover:text-primary">
                <Link href={issue.url} className="after:absolute after:inset-0">
                    {issue.headline ?? issue.title}
                </Link>
            </h3>
        </article>
    );
}
