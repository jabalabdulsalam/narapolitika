import { Link } from '@inertiajs/react';
import { ChevronRight, User } from 'lucide-react';
import type { ReactNode } from 'react';
import ArticleImage from '../../Components/article/ArticleImage';
import ShareButtons from '../../Components/article/ShareButtons';
import TableOfContents from '../../Components/article/TableOfContents';
import ContentWithSidebar from '../../Components/layout/ContentWithSidebar';
import SectionTitle from '../../Components/ui/SectionTitle';
import PublicLayout from '../../Layouts/PublicLayout';
import type { ArticleCard, ArticleDetail } from '@/types';

export default function Show({ article, related }: { article: ArticleDetail; related: ArticleCard[] }) {
    return (
        <>
            <ContentWithSidebar>
                <article className="grid gap-6">
                    <header className="grid gap-4">
                        {article.breadcrumb.length > 0 && (
                            <nav aria-label="Breadcrumb">
                                <ol className="flex flex-wrap items-center gap-1 text-sm">
                                    {article.breadcrumb.map((category, index) => (
                                        <li key={category.url} className="flex items-center gap-1">
                                            {index > 0 && <ChevronRight className="size-3.5 text-muted" aria-hidden />}
                                            <Link href={category.url} className="rounded-full bg-primary px-3 py-1 font-semibold text-white hover:opacity-90">
                                                {category.name}
                                            </Link>
                                        </li>
                                    ))}
                                </ol>
                            </nav>
                        )}
                        <h1 className="text-3xl leading-tight font-bold tracking-tight md:text-4xl">{article.title}</h1>
                        <div className="flex flex-wrap items-center justify-between gap-4">
                            <div className="flex items-center gap-3">
                                {article.author?.avatarUrl ? (
                                    <img src={article.author.avatarUrl} alt="" className="size-11 shrink-0 rounded-full object-cover" />
                                ) : (
                                    <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-line text-muted" aria-hidden>
                                        <User className="size-5" />
                                    </span>
                                )}
                                <div className="text-sm">
                                    {article.author && (
                                        <Link href={article.author.url} className="font-semibold hover:text-primary">
                                            {article.author.name}
                                        </Link>
                                    )}
                                    <p className="text-muted">
                                        <time dateTime={article.publishedAt}>{article.publishedLabel}</time>
                                    </p>
                                </div>
                            </div>
                            <ShareButtons url={article.url} title={article.title} />
                        </div>
                    </header>

                    {article.image && (
                        <figure className="grid gap-2">
                            <div className="overflow-hidden rounded-lg">
                                <ArticleImage image={article.image} variant="large" priority />
                            </div>
                            {(article.imageCaption || article.imageCredit) && (
                                <figcaption className="text-sm text-muted">
                                    {article.imageCaption}
                                    {article.imageCredit && <span className="italic"> ({article.imageCredit})</span>}
                                </figcaption>
                            )}
                        </figure>
                    )}

                    <div className="lg:grid lg:grid-cols-[3.5rem_minmax(0,1fr)] lg:gap-8">
                        <aside aria-label="Bagikan" className="hidden lg:block">
                            <div className="sticky top-44 grid justify-items-center gap-2 rounded-lg bg-surface px-2 py-3">
                                <span className="text-xs font-semibold text-muted">Bagikan</span>
                                <ShareButtons url={article.url} title={article.title} extended vertical />
                            </div>
                        </aside>
                        <div className="grid min-w-0 gap-6">
                            {article.toc.length > 0 && <TableOfContents entries={article.toc} />}

                            {/* Content is sanitized on the server before it is stored. */}
                            <div className="article-body text-lg" dangerouslySetInnerHTML={{ __html: article.content }} />

                            {article.tags.length > 0 && (
                                <ul className="flex flex-wrap gap-2" aria-label="Tag">
                                    {article.tags.map((tag) => (
                                        <li key={tag.url}>
                                            <Link href={tag.url} className="inline-block rounded-full border border-primary px-3 py-1 text-sm text-primary hover:bg-primary hover:text-white">
                                                {tag.name}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-3 border-y border-line py-4">
                        <span className="text-sm font-semibold">Bagikan:</span>
                        <ShareButtons url={article.url} title={article.title} extended />
                    </div>
                </article>

                {related.length > 0 && (
                    <section aria-labelledby="bacaan-lainnya">
                        <SectionTitle>
                            <span id="bacaan-lainnya">Bacaan Lainnya</span>
                        </SectionTitle>
                        <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                            {related.map((item) => (
                                <article key={item.id} className="group relative flex flex-col gap-2">
                                    <div className="overflow-hidden rounded-lg">
                                        <ArticleImage image={item.image} variant="landscape" />
                                    </div>
                                    <h3 className="line-clamp-3 text-sm font-semibold leading-snug group-hover:text-primary">
                                        <Link href={item.url} className="after:absolute after:inset-0">
                                            {item.title}
                                        </Link>
                                    </h3>
                                </article>
                            ))}
                        </div>
                    </section>
                )}
            </ContentWithSidebar>
        </>
    );
}

Show.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
