import { Head, Link } from '@inertiajs/react';
import { User } from 'lucide-react';
import type { ReactNode } from 'react';
import ContentWithSidebar from '@/Components/layout/ContentWithSidebar';
import PageHeading from '@/Components/ui/PageHeading';
import SectionTitle from '@/Components/ui/SectionTitle';
import PublicLayout from '@/Layouts/PublicLayout';
import type { EditorialGroup, PageContent, Site } from '@/types';

interface Props {
    page: PageContent | null;
    publisher: Site['publisher'];
    groups: EditorialGroup[];
}

export default function Redaksi({ page, publisher, groups }: Props) {
    const title = page?.title ?? 'Redaksi';

    return (
        <>
            <Head title={title} />
            <ContentWithSidebar>
                <PageHeading title={title} />

                {(publisher.company_name || publisher.legal_info || publisher.address) && (
                    <section aria-label="Penerbit" className="grid gap-1 rounded-lg bg-white p-6">
                        {publisher.company_name && <p className="text-lg font-bold">{publisher.company_name}</p>}
                        {publisher.legal_info && <p className="whitespace-pre-line text-muted">{publisher.legal_info}</p>}
                        {publisher.address && <p className="whitespace-pre-line text-muted">{publisher.address}</p>}
                    </section>
                )}

                {groups.map((group) => (
                    <section key={group.name} aria-label={group.name}>
                        <SectionTitle>{group.name}</SectionTitle>
                        <ul className="grid gap-3 sm:grid-cols-2">
                            {group.members.map((member) => {
                                const content = (
                                    <>
                                        {member.photoUrl ? (
                                            <img src={member.photoUrl} alt="" className="size-12 shrink-0 rounded-full object-cover" />
                                        ) : (
                                            <span className="flex size-12 shrink-0 items-center justify-center rounded-full bg-page text-muted" aria-hidden>
                                                <User className="size-5" />
                                            </span>
                                        )}
                                        <span className="grid">
                                            <span className="text-sm text-muted">{member.position}</span>
                                            <span className="font-semibold">{member.name}</span>
                                        </span>
                                    </>
                                );

                                return (
                                    <li key={member.position + member.name}>
                                        {member.authorUrl ? (
                                            <Link href={member.authorUrl} className="flex items-center gap-3 rounded-lg bg-white p-3 hover:text-primary">
                                                {content}
                                            </Link>
                                        ) : (
                                            <div className="flex items-center gap-3 rounded-lg bg-white p-3">{content}</div>
                                        )}
                                    </li>
                                );
                            })}
                        </ul>
                    </section>
                ))}

                {/* Address, submission guidelines, and journalist disclaimer come from the Redaksi page content. */}
                {page?.content && <div className="page-body rounded-lg bg-white p-6" dangerouslySetInnerHTML={{ __html: page.content }} />}
            </ContentWithSidebar>
        </>
    );
}

Redaksi.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
