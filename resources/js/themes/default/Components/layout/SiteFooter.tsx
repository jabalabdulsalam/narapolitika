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
                    <SiteLogo site={site} className="h-9 brightness-0 invert" />
                    {site.tagline && <p>{site.tagline}</p>}
                    <SocialLinks site={site} withRss itemClassName="size-9 bg-white/10 text-white hover:bg-white hover:text-primary" />
                </div>
                <FooterMenu title={site.footerTitles.footer_info} items={menus.footer_info} />
                <FooterMenu title={site.footerTitles.footer_service} items={menus.footer_service} />
                <FooterMenu title={site.footerTitles.footer_network} items={menus.footer_network} />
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
                <div className="container-site grid items-center justify-items-center gap-3 py-4 text-xs text-white/60 sm:grid-cols-3 sm:justify-items-stretch">
                    <p className="text-center sm:text-left">
                        © {site.year} {publisher.company_name || site.name}. Hak cipta dilindungi.
                    </p>
                    <a
                        href="https://moordencreative.com"
                        target="_blank"
                        rel="noopener"
                        className="inline-flex items-center gap-2 justify-self-center transition-colors hover:text-white"
                    >
                        Dikembangkan oleh
                        <span className="inline-flex items-center gap-1.5 text-sm font-semibold tracking-tight text-white">
                            <img src="/images/moorden-creative.svg" alt="" className="size-5" width={20} height={20} />
                            Moorden Creative
                        </span>
                    </a>
                    <button
                        type="button"
                        onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })}
                        className="inline-flex size-9 items-center justify-center justify-self-center rounded-full bg-white/10 text-white hover:bg-primary sm:justify-self-end"
                        aria-label="Kembali ke atas"
                    >
                        <ArrowUp className="size-4" aria-hidden />
                    </button>
                </div>
            </div>
        </footer>
    );
}
