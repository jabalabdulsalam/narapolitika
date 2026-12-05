import type { ReactNode } from 'react';

export default function PageHeading({ title, eyebrow, children }: { title: string; eyebrow?: string; children?: ReactNode }) {
    return (
        <header className="grid gap-2">
            {eyebrow && <p className="text-sm font-semibold text-primary uppercase">{eyebrow}</p>}
            <h1 className="text-3xl font-bold leading-tight tracking-tight md:text-4xl">{title}</h1>
            {children}
        </header>
    );
}
