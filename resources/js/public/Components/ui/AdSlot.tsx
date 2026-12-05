import { useEffect, useRef } from 'react';
import type { AdSlot as AdSlotData } from '@/types';

/**
 * Renders an image ad or admin-provided ad HTML. Scripts inside the HTML are re-created after mount,
 * because browsers do not run scripts inserted through innerHTML.
 */
export default function AdSlot({ ad, className = '' }: { ad: AdSlotData | null; className?: string }) {
    const container = useRef<HTMLDivElement>(null);

    useEffect(() => {
        container.current?.querySelectorAll('script').forEach((original) => {
            const script = document.createElement('script');
            Array.from(original.attributes).forEach((attribute) => script.setAttribute(attribute.name, attribute.value));
            script.text = original.text;
            original.replaceWith(script);
        });
    }, [ad?.html]);

    if (!ad) {
        return null;
    }

    return (
        <aside aria-label="Iklan" className={`flex flex-col items-center gap-1 ${className}`}>
            <span className="text-[10px] tracking-wide text-muted uppercase">Iklan</span>
            {ad.html ? (
                <div ref={container} className="max-w-full overflow-hidden" dangerouslySetInnerHTML={{ __html: ad.html }} />
            ) : (
                ad.imageUrl &&
                (ad.targetUrl ? (
                    <a href={ad.targetUrl} target="_blank" rel="noopener sponsored">
                        <img src={ad.imageUrl} alt={ad.name} loading="lazy" className="h-auto max-w-full" />
                    </a>
                ) : (
                    <img src={ad.imageUrl} alt={ad.name} loading="lazy" className="h-auto max-w-full" />
                ))
            )}
        </aside>
    );
}
