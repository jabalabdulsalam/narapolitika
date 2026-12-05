import { Tv } from 'lucide-react';
import SmartLink from '@/Components/ui/SmartLink';
import SocialLinks from '@/Components/ui/SocialLinks';
import type { MenuItem, Site } from '@/types';

export default function Topbar({ site, links }: { site: Site; links: MenuItem[] }) {
    return (
        <div className="hidden border-b border-line bg-white text-xs text-muted md:block">
            <div className="container-site flex h-9 items-center justify-between gap-4">
                <div className="flex items-center gap-4">
                    <span>{site.today}</span>
                    {site.socials.youtube && (
                        <a href={site.socials.youtube} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 font-medium text-ink hover:text-primary">
                            <Tv className="size-3.5" aria-hidden />
                            Kanal TV
                        </a>
                    )}
                    {links.map((link) => (
                        <SmartLink key={link.url + link.label} href={link.url} external={link.external} className="hover:text-primary">
                            {link.label}
                        </SmartLink>
                    ))}
                </div>
                <SocialLinks site={site} itemClassName="size-6 hover:text-primary" iconClassName="size-3.5" />
            </div>
        </div>
    );
}
