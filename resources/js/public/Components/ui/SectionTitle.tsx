import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import type { ReactNode } from 'react';

interface Props {
    children: ReactNode;
    moreUrl?: string;
    as?: 'h2' | 'h3';
    size?: 'lg' | 'sm';
}

export default function SectionTitle({ children, moreUrl, as: Heading = 'h2', size = 'lg' }: Props) {
    return (
        <div className="mb-3 flex items-center justify-between gap-4">
            <Heading className={`flex items-center gap-2 font-bold text-ink ${size === 'lg' ? 'text-xl' : 'text-base'}`}>
                <span aria-hidden className={`w-1 shrink-0 rounded-sm bg-primary ${size === 'lg' ? 'h-5' : 'h-4'}`} />
                {children}
            </Heading>
            {moreUrl && (
                <Link href={moreUrl} className="inline-flex shrink-0 items-center gap-1 text-sm font-medium text-primary hover:underline">
                    Lihat Lainnya
                    <ArrowRight className="size-4" aria-hidden />
                </Link>
            )}
        </div>
    );
}
