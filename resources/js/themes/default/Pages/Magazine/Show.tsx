import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ArticleImage from '../../Components/article/ArticleImage';
import ContentWithSidebar from '../../Components/layout/ContentWithSidebar';
import PageHeading from '../../Components/ui/PageHeading';
import SectionTitle from '../../Components/ui/SectionTitle';
import PublicLayout from '../../Layouts/PublicLayout';
import type { MagazineIssue } from '@/types';

export default function Show({ issue }: { issue: MagazineIssue }) {
    const { lead } = issue;

    return (
        <ContentWithSidebar>
            <PageHeading title={issue.title} eyebrow={`Majalah Mingguan · ${issue.period}`} />

            {lead && (
                <article className="group relative grid gap-3">
                    <div className="overflow-hidden rounded-lg">
                        <ArticleImage image={lead.image} variant="large" priority />
                    </div>
                    {lead.category && <span className="text-xs font-semibold text-primary uppercase">{lead.category.name}</span>}
                    <h2 className="text-2xl font-bold leading-tight group-hover:text-primary md:text-3xl">
                        <Link href={lead.url} className="after:absolute after:inset-0">
                            {lead.title}
                        </Link>
                    </h2>
                    {lead.excerpt && <p className="text-lg text-muted">{lead.excerpt}</p>}
                </article>
            )}

            {issue.sections.map((section) => (
                <section key={section.category?.url ?? 'lainnya'}>
                    <SectionTitle>{section.category?.name ?? 'Lainnya'}</SectionTitle>
                    <ul className="grid gap-6 md:grid-cols-2">
                        {section.articles.map((article) => (
                            <li key={article.id}>
                                <article className="group relative flex gap-4">
                                    <div className="w-24 shrink-0 overflow-hidden rounded-md md:w-28">
                                        <ArticleImage image={article.image} variant="square" />
                                    </div>
                                    <div className="grid min-w-0 content-start gap-1">
                                        <h3 className="line-clamp-3 font-bold leading-snug group-hover:text-primary">
                                            <Link href={article.url} className="after:absolute after:inset-0">
                                                {article.title}
                                            </Link>
                                        </h3>
                                        {article.excerpt && <p className="line-clamp-3 text-sm text-muted">{article.excerpt}</p>}
                                    </div>
                                </article>
                            </li>
                        ))}
                    </ul>
                </section>
            ))}
        </ContentWithSidebar>
    );
}

Show.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
