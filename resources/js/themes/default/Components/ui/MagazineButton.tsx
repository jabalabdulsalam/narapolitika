import { Link, usePage } from '@inertiajs/react';
import { Newspaper } from 'lucide-react';

/**
 * Highlighted pill linking to the e-tabloid, outlined while a magazine page is open.
 */
export default function MagazineButton({ href, className = '', onClick }: { href: string; className?: string; onClick?: () => void }) {
    const { url } = usePage();
    const active = url.startsWith(href);

    return (
        <Link
            href={href}
            onClick={onClick}
            aria-current={active ? 'page' : undefined}
            className={`inline-flex h-9 shrink-0 items-center gap-2 rounded-full bg-accent px-4 text-[15px] font-bold whitespace-nowrap text-white hover:brightness-95 aria-[current=page]:ring-2 aria-[current=page]:ring-ink aria-[current=page]:ring-offset-2 aria-[current=page]:ring-offset-surface ${className}`}
        >
            <Newspaper className="size-4" aria-hidden />
            E-Tabloid
        </Link>
    );
}
