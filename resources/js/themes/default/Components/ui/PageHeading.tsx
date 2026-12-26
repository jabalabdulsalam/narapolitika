import type { ReactNode } from 'react';

/**
 * Page title underlined in the primary color over a thin full-width rule, matching SectionTitle.
 */
export default function PageHeading({ title, eyebrow, children }: { title: string; eyebrow?: string; children?: ReactNode }) {
    return (
        <header className="grid gap-3">
            <div className="border-b border-ink/15">
                {eyebrow && <p className="mb-1 text-sm font-semibold text-primary uppercase">{eyebrow}</p>}
                <h1 className="-mb-px inline-block border-b-[3px] border-primary pb-3 text-3xl leading-tight font-bold tracking-tight md:text-4xl">{title}</h1>
            </div>
            {children}
        </header>
    );
}
