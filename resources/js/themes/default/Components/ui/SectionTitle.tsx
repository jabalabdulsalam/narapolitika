import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';

interface Props {
    children: ReactNode;
    moreUrl?: string;
    moreLabel?: string;
    as?: 'h2' | 'h3';
}

/**
 * Heading underlined in the primary color over a thin rule, with an optional "Lihat semua" link.
 */
export default function SectionTitle({ children, moreUrl, moreLabel = 'Lihat semua', as: Heading = 'h2' }: Props) {
    return (
        <div className="mb-4 flex items-end justify-between gap-4 border-b border-ink/15">
            <Heading className="-mb-px border-b-[3px] border-primary pb-2 text-xl font-bold text-ink">{children}</Heading>
            {moreUrl && (
                <Link href={moreUrl} className="mb-2 inline-flex shrink-0 items-center gap-0.5 text-sm font-semibold text-primary hover:underline">
                    {moreLabel}
                    <ChevronRight className="size-4" aria-hidden />
                </Link>
            )}
        </div>
    );
}
