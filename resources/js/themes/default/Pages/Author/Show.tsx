import { Globe, User } from 'lucide-react';
import type { ReactNode } from 'react';
import ArticleList from '../../Components/article/ArticleList';
import ContentWithSidebar from '../../Components/layout/ContentWithSidebar';
import SocialIcon, { type SocialNetwork } from '../../Components/ui/SocialIcon';
import PublicLayout from '../../Layouts/PublicLayout';
import type { ArticleList as ArticleListData, Author } from '@/types';

const socialLabels: Record<string, string> = { website: 'Situs pribadi', facebook: 'Facebook', x: 'X', instagram: 'Instagram', linkedin: 'LinkedIn' };

export default function Show({ author, articles }: { author: Author; articles: ArticleListData }) {
    return (
        <>
            <ContentWithSidebar>
                <header className="flex flex-col gap-5 rounded-lg bg-surface p-6 sm:flex-row sm:items-start">
                    {author.avatarUrl ? (
                        <img src={author.avatarUrl} alt="" className="size-24 shrink-0 rounded-full object-cover" />
                    ) : (
                        <span className="flex size-24 shrink-0 items-center justify-center rounded-full bg-soft text-muted" aria-hidden>
                            <User className="size-10" />
                        </span>
                    )}
                    <div className="grid gap-2">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-2xl font-bold">{author.name}</h1>
                            {author.roleLabel && <span className="rounded bg-primary px-2 py-0.5 text-xs font-semibold text-white">{author.roleLabel}</span>}
                        </div>
                        {author.position && <p className="font-medium text-primary">{author.position}</p>}
                        {author.bio && <p className="whitespace-pre-line text-muted">{author.bio}</p>}
                        <p className="text-sm text-muted">{author.articleCount ?? 0} tulisan diterbitkan</p>
                        {Object.keys(author.socials).length > 0 && (
                            <ul className="flex flex-wrap gap-2">
                                {Object.entries(author.socials).map(([network, url]) => (
                                    <li key={network}>
                                        <a
                                            href={url}
                                            target="_blank"
                                            rel="noopener noreferrer me"
                                            aria-label={socialLabels[network] ?? network}
                                            className="inline-flex size-9 items-center justify-center rounded-full bg-soft hover:text-primary"
                                        >
                                            {['facebook', 'x', 'instagram'].includes(network) ? <SocialIcon network={network as SocialNetwork} /> : <Globe className="size-4" aria-hidden />}
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </header>
                <ArticleList list={articles} showCategory emptyMessage="Belum ada tulisan." />
            </ContentWithSidebar>
        </>
    );
}

Show.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
