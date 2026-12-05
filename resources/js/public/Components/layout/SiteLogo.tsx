import { Link } from '@inertiajs/react';
import type { Site } from '@/types';

export default function SiteLogo({ site, className = 'h-10' }: { site: Site; className?: string }) {
    return (
        <Link href={site.homeUrl} className="inline-flex shrink-0 items-center" aria-label={`${site.name} — beranda`}>
            {site.logoUrl ? (
                <img src={site.logoUrl} alt={site.name} className={`w-auto ${className}`} />
            ) : (
                <span className="text-2xl font-extrabold tracking-tight text-primary">{site.name}</span>
            )}
        </Link>
    );
}
