import { ArrowUp, Mail, MapPin, Phone } from 'lucide-react';
import SmartLink from '../ui/SmartLink';
import SocialLinks from '../ui/SocialLinks';
import type { LayoutData, MenuItem } from '@/types';
import SiteLogo from './SiteLogo';
import type { ReactNode } from 'react';

function FooterMenu({ title, items }: { title: string; items: MenuItem[] }) {
    if (items.length === 0) {
        return null;
    }

    return (
        <div>
            <h2 className="mb-4 text-xs font-bold tracking-wider text-white uppercase">{title}</h2>
            <ul className="grid gap-2.5 text-sm">
                {items.map((item) => (
                    <li key={item.url + item.label}>
                        <SmartLink href={item.url} external={item.external} className="hover:text-white">
                            {item.label}
                        </SmartLink>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function ContactLine({ icon: Icon, children }: { icon: typeof Mail; children: ReactNode }) {
    return (
        <li className="flex gap-2.5">
            <Icon className="mt-0.5 size-4 shrink-0 text-white/60" aria-hidden />
            <span>{children}</span>
        </li>
    );
}

/**
 * Black footer: brand and socials, menu columns, and contact details.
 */
export default function SiteFooter({ layout }: { layout: LayoutData }) {
    const { site, menus } = layout;
    const { contact, publisher } = site;
    const phones = [contact.editorial_phone, contact.marketing_phone].filter(Boolean);

    return (
        <footer className="mt-12 bg-black text-white/75">
            <div className="container-site grid gap-10 py-12 md:grid-cols-2 lg:grid-cols-[1.3fr_repeat(3,minmax(0,1fr))_1.3fr]">
                <div className="grid content-start gap-4 text-sm">
                    <span className="inline-flex w-fit rounded-md bg-white px-3 py-2">
                        <SiteLogo site={site} className="h-9" />
                    </span>
                    {site.tagline && <p>{site.tagline}</p>}
                    <SocialLinks site={site} withRss itemClassName="size-9 bg-white/10 text-white hover:bg-white hover:text-primary" />
                </div>
                <FooterMenu title="Informasi" items={menus.footer_info} />
                <FooterMenu title="Layanan" items={menus.footer_service} />
                <FooterMenu title="Jaringan Media" items={menus.footer_network} />
                <div>
                    <h2 className="mb-4 text-xs font-bold tracking-wider text-white uppercase">Kantor Redaksi</h2>
                    {publisher.company_name && <p className="mb-3 text-sm font-semibold text-white">{publisher.company_name}</p>}
                    <ul className="grid gap-2.5 text-sm">
                        {contact.address && <ContactLine icon={MapPin}><span className="whitespace-pre-line">{contact.address}</span></ContactLine>}
                        {contact.editorial_email && (
                            <ContactLine icon={Mail}>
                                <a href={`mailto:${contact.editorial_email}`} className="hover:text-white">{contact.editorial_email}</a> (Redaksi)
                            </ContactLine>
                        )}
                        {contact.marketing_email && (
                            <ContactLine icon={Mail}>
                                <a href={`mailto:${contact.marketing_email}`} className="hover:text-white">{contact.marketing_email}</a> (Iklan)
                            </ContactLine>
                        )}
                        {phones.length > 0 && <ContactLine icon={Phone}>{phones.join(' · ')}</ContactLine>}
                    </ul>
                </div>
            </div>
            <div className="border-t border-white/10">
                <div className="container-site flex items-center justify-between gap-4 py-4 text-xs text-white/60">
                    <p>
                        © {site.year} {publisher.company_name || site.name}. Hak cipta dilindungi.
                    </p>
                    <button
                        type="button"
                        onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })}
                        className="inline-flex size-9 items-center justify-center rounded-full bg-white/10 text-white hover:bg-primary"
                        aria-label="Kembali ke atas"
                    >
                        <ArrowUp className="size-4" aria-hidden />
                    </button>
                </div>
            </div>
        </footer>
    );
}
