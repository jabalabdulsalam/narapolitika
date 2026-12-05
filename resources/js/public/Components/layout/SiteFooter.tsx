import { ArrowUp } from 'lucide-react';
import SmartLink from '@/Components/ui/SmartLink';
import SocialLinks from '@/Components/ui/SocialLinks';
import type { LayoutData, MenuItem } from '@/types';
import SiteLogo from './SiteLogo';

function FooterMenu({ title, items }: { title: string; items: MenuItem[] }) {
    if (items.length === 0) {
        return null;
    }

    return (
        <div>
            <h2 className="mb-3 font-bold">{title}</h2>
            <ul className="grid grid-cols-2 gap-x-6 gap-y-2 text-sm text-muted sm:grid-cols-3">
                {items.map((item) => (
                    <li key={item.url + item.label}>
                        <SmartLink href={item.url} external={item.external} className="hover:text-primary">
                            {item.label}
                        </SmartLink>
                    </li>
                ))}
            </ul>
        </div>
    );
}

export default function SiteFooter({ layout }: { layout: LayoutData }) {
    const { site, menus } = layout;
    const { contact, publisher } = site;

    return (
        <footer className="mt-10 border-t border-line bg-white">
            <div className="container-site grid gap-8 py-10 md:grid-cols-2">
                <div className="grid content-start gap-4 text-sm">
                    <SiteLogo site={site} className="h-10" />
                    {contact.address && <p className="whitespace-pre-line">{contact.address}</p>}
                    <dl className="grid gap-1">
                        {contact.editorial_email && (
                            <div>
                                <dt className="inline text-muted">Redaksi: </dt>
                                <dd className="inline">
                                    <a href={`mailto:${contact.editorial_email}`} className="hover:text-primary">{contact.editorial_email}</a>
                                    {contact.editorial_phone && ` · ${contact.editorial_phone}`}
                                </dd>
                            </div>
                        )}
                        {contact.marketing_email && (
                            <div>
                                <dt className="inline text-muted">Marketing: </dt>
                                <dd className="inline">
                                    <a href={`mailto:${contact.marketing_email}`} className="hover:text-primary">{contact.marketing_email}</a>
                                    {contact.marketing_phone && ` · ${contact.marketing_phone}`}
                                </dd>
                            </div>
                        )}
                    </dl>
                    <FooterMenu title="Informasi" items={menus.footer_info} />
                </div>
                <div className="grid content-start gap-6">
                    <FooterMenu title="Layanan" items={menus.footer_service} />
                    <FooterMenu title="Jaringan Media" items={menus.footer_network} />
                    <div>
                        <h2 className="mb-3 font-bold">Ikuti Kami</h2>
                        <SocialLinks site={site} withRss itemClassName="size-9 bg-ink text-white hover:bg-primary" />
                    </div>
                </div>
            </div>
            <div className="border-t border-line">
                <div className="container-site flex items-center justify-between gap-4 py-4 text-xs text-muted">
                    <p>
                        © {site.year} {publisher.company_name || site.name}. Hak cipta dilindungi.
                    </p>
                    <button
                        type="button"
                        onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })}
                        className="inline-flex size-9 items-center justify-center rounded-full bg-ink text-white hover:bg-primary"
                        aria-label="Kembali ke atas"
                    >
                        <ArrowUp className="size-4" aria-hidden />
                    </button>
                </div>
            </div>
        </footer>
    );
}
