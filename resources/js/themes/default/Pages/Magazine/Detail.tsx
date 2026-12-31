import { Link, router, usePage } from '@inertiajs/react';
import { BookOpen, ChevronRight } from 'lucide-react';
import { type ReactNode, useEffect } from 'react';
import ArticleImage from '../../Components/article/ArticleImage';
import IssueCard from '../../Components/magazine/IssueCard';
import { usePaginatedIssue } from '../../Components/magazine/usePaginatedIssue';
import SectionTitle from '../../Components/ui/SectionTitle';
import PublicLayout from '../../Layouts/PublicLayout';
import type { MagazineIssue, MagazineIssueDetail, SharedProps } from '@/types';

export default function Detail({ detail, issue: fullIssue, indexUrl }: { detail: MagazineIssueDetail; issue?: MagazineIssue; indexUrl: string }) {
    const { site } = usePage<SharedProps>().props.layout;
    const { issue, contents, others } = detail;
    const edition = `Edisi ${issue.edition} · ${issue.year}`;
    const { pages, measurer } = usePaginatedIssue(fullIssue);
    const startPage = new Map<number, number>();

    for (const page of pages ?? []) {
        for (const article of page.kind === 'article' ? page.heads : []) {
            if (!startPage.has(article.id)) {
                startPage.set(article.id, page.number);
            }
        }
    }

    const pending = <span className="inline-block h-3.5 w-14 animate-pulse rounded bg-soft align-middle" aria-hidden />;

    // Links shared before this page existed pointed at the reader with "#hal-N"; keep them opening that page.
    useEffect(() => {
        if (/^#hal-\d+$/.test(window.location.hash)) {
            router.visit(issue.readUrl + window.location.hash, { replace: true });
        }
    }, [issue.readUrl]);

    return (
        <div className="grid gap-12">
            <nav aria-label="Breadcrumb" className="flex flex-wrap items-center gap-1 text-sm text-muted">
                <Link href={site.homeUrl} className="hover:text-primary">
                    Beranda
                </Link>
                <ChevronRight className="size-3.5" aria-hidden />
                <Link href={indexUrl} className="hover:text-primary">
                    E-Tabloid
                </Link>
                <ChevronRight className="size-3.5" aria-hidden />
                <span aria-current="page">{edition}</span>
            </nav>

            <div className="grid items-start gap-8 md:grid-cols-[320px_minmax(0,1fr)] lg:gap-12">
                <Link href={issue.readUrl} className="mx-auto block w-60 overflow-hidden rounded-md shadow-xl md:sticky md:top-24 md:w-full" aria-label={`Baca ${issue.title}`}>
                    <ArticleImage image={issue.cover} variant="portrait" priority />
                </Link>

                <div className="grid gap-5">
                    <p className="text-sm font-bold text-primary">
                        E-Tabloid {site.name} · {edition}
                    </p>
                    <h1 className="text-3xl leading-tight font-extrabold tracking-tight md:text-4xl">{issue.headline ?? issue.title}</h1>
                    <p className="text-sm text-muted">
                        Terbit {issue.publishedDate} · {pages ? `${pages.length} halaman` : pending} · {issue.articleCount} berita
                    </p>
                    <div>
                        <Link href={issue.readUrl} className="inline-flex h-12 items-center gap-2 rounded-full bg-primary px-6 font-bold text-white hover:brightness-95">
                            <BookOpen className="size-5" aria-hidden />
                            Baca sekarang
                        </Link>
                    </div>

                    {contents.length > 0 && (
                        <section className="mt-4">
                            <h2 className="mb-2 text-lg font-bold">Di edisi ini</h2>
                            <ol className="divide-y divide-line border-y border-line">
                                {contents.map((article) => (
                                    <li key={article.id}>
                                        <Link href={`${issue.readUrl}#artikel-${article.id}`} className="flex gap-4 py-3 hover:text-primary">
                                            <span className="w-16 shrink-0 pt-0.5 text-xs font-bold text-muted uppercase tabular-nums">
                                                {pages ? (startPage.has(article.id) ? `Hal. ${startPage.get(article.id)}` : null) : pending}
                                            </span>
                                            <span className="grid gap-0.5">
                                                {article.category && <span className="text-xs font-bold text-primary uppercase">{article.category}</span>}
                                                <span className="font-semibold leading-snug">{article.title}</span>
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ol>
                        </section>
                    )}
                </div>
            </div>

            {others.length > 0 && (
                <section>
                    <div className="flex items-baseline justify-between gap-4">
                        <SectionTitle>Edisi lainnya</SectionTitle>
                        <Link href={indexUrl} className="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline">
                            Semua edisi
                            <ChevronRight className="size-4" aria-hidden />
                        </Link>
                    </div>
                    <ul className="grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-5">
                        {others.map((other) => (
                            <li key={other.url}>
                                <IssueCard issue={other} />
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            {measurer}
        </div>
    );
}

Detail.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
