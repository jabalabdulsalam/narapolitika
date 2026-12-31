import { Link, usePage } from '@inertiajs/react';
import { BookOpen, ChevronRight, Newspaper } from 'lucide-react';
import type { ReactNode } from 'react';
import ArticleImage from '../../Components/article/ArticleImage';
import ContentWithSidebar from '../../Components/layout/ContentWithSidebar';
import SectionTitle from '../../Components/ui/SectionTitle';
import PublicLayout from '../../Layouts/PublicLayout';
import type { MagazineIssueCard, SharedProps } from '@/types';

export default function Index({ issues }: { issues: MagazineIssueCard[] }) {
    const { site } = usePage<SharedProps>().props.layout;
    const latest = issues[0];
    const years = [...new Set(issues.map((issue) => issue.year))];

    return (
        <>
            {/* Full-bleed band breaking out of the layout container; PublicLayout clips the horizontal overflow. */}
            <section className="-mt-6 mb-10 mx-[calc(50%-50vw)] bg-primary bg-[linear-gradient(to_right,rgb(255_255_255/0.1)_1px,transparent_1px),linear-gradient(to_bottom,rgb(255_255_255/0.1)_1px,transparent_1px)] bg-size-[40px_40px] border-t border-black/20 text-white dark:border-b dark:border-line">
                <div className="container-site grid items-center gap-10 py-12 md:grid-cols-[minmax(0,1fr)_320px] md:py-16">
                    <div className="grid content-start justify-items-start gap-5">
                        <nav aria-label="Breadcrumb" className="flex items-center gap-1 text-sm text-white/70">
                            <Link href={site.homeUrl} className="hover:text-white">
                                Beranda
                            </Link>
                            <ChevronRight className="size-3.5" aria-hidden />
                            <span aria-current="page">E-Tabloid</span>
                        </nav>
                        <span className="inline-flex items-center gap-2 rounded-md border border-white/20 bg-white/10 px-3 py-1 text-xs font-bold tracking-wide uppercase">
                            <Newspaper className="size-3.5" aria-hidden />
                            E-Tabloid
                        </span>
                        <h1 className="max-w-2xl text-4xl leading-tight font-extrabold tracking-tight md:text-5xl">E-Tabloid {site.name}, kini di layar Anda</h1>
                        <p className="max-w-xl text-lg text-white/80">
                            Setiap edisi bulanan tampil seperti versi cetaknya. Balik halaman, perbesar foto dan tulisan, lalu baca dari perangkat apa saja.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            {latest && (
                                <Link href={latest.url} className="inline-flex h-12 items-center gap-2 rounded-full bg-accent px-6 font-bold text-white hover:brightness-95">
                                    <BookOpen className="size-5" aria-hidden />
                                    Baca edisi terbaru
                                </Link>
                            )}
                            <a href="#edisi" className="inline-flex h-12 items-center rounded-full border border-white/30 px-6 font-bold hover:bg-white/10">
                                Lihat semua edisi
                            </a>
                        </div>
                    </div>
                    {latest && (
                        <Link href={latest.url} className="group relative mx-auto w-60 md:w-full">
                            <span className="absolute inset-0 translate-x-3 translate-y-3 rounded-md bg-white/15" aria-hidden />
                            <div className="relative overflow-hidden rounded-md shadow-2xl">
                                <ArticleImage image={latest.cover} variant="portrait" priority className="transition-transform group-hover:scale-105" />
                            </div>
                            <p className="relative mt-5 text-center text-sm font-semibold">
                                Terbaru: Edisi {latest.edition} · {latest.year}
                            </p>
                        </Link>
                    )}
                </div>
            </section>

            <div id="edisi" className="scroll-mt-24">
                <ContentWithSidebar>
                    {issues.length === 0 ? (
                        <p className="rounded-lg bg-surface p-8 text-center text-muted">Belum ada edisi e-tabloid.</p>
                    ) : (
                        years.map((year) => {
                            const yearIssues = issues.filter((issue) => issue.year === year);

                            return (
                                <section key={year}>
                                    <SectionTitle>Edisi {year}</SectionTitle>
                                    <p className="-mt-2 mb-4 text-right text-sm text-muted">{yearIssues.length} edisi</p>
                                    <ul className="grid grid-cols-2 gap-x-5 gap-y-8 sm:grid-cols-3 lg:grid-cols-4">
                                        {yearIssues.map((issue) => (
                                            <li key={issue.url}>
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
                                            </li>
                                        ))}
                                    </ul>
                                </section>
                            );
                        })
                    )}
                </ContentWithSidebar>
            </div>
        </>
    );
}

Index.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
