import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ArticleImage from '../../Components/article/ArticleImage';
import ContentWithSidebar from '../../Components/layout/ContentWithSidebar';
import PageHeading from '../../Components/ui/PageHeading';
import PublicLayout from '../../Layouts/PublicLayout';
import type { MagazineIssueCard } from '@/types';

export default function Index({ issues }: { issues: MagazineIssueCard[] }) {
    return (
        <ContentWithSidebar>
            <PageHeading title="Majalah Mingguan" eyebrow="Rangkuman sepekan" />
            {issues.length === 0 ? (
                <p className="rounded-lg bg-surface p-8 text-center text-muted">Belum ada edisi majalah.</p>
            ) : (
                <ul className="grid grid-cols-2 gap-6 md:grid-cols-3">
                    {issues.map((issue) => (
                        <li key={issue.url}>
                            <article className="group relative grid gap-2">
                                <div className="overflow-hidden rounded-md shadow-sm">
                                    <ArticleImage image={issue.cover} variant="portrait" className="transition-transform group-hover:scale-105" />
                                </div>
                                <h2 className="line-clamp-2 font-bold leading-snug group-hover:text-primary">
                                    <Link href={issue.url} className="after:absolute after:inset-0">
                                        {issue.title}
                                    </Link>
                                </h2>
                                <p className="text-sm text-muted">
                                    {issue.period} · {issue.articleCount} berita
                                </p>
                            </article>
                        </li>
                    ))}
                </ul>
            )}
        </ContentWithSidebar>
    );
}

Index.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
