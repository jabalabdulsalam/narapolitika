import { usePage } from '@inertiajs/react';
import { type ReactNode, useLayoutEffect, useRef, useState } from 'react';
import MagazinePage, { MAGAZINE_FONTS_URL, type PageSpec, paginateIssue } from './MagazinePage';
import type { MagazineIssue, SharedProps } from '@/types';

const PAGE_FONTS = ['400 19px "Libre Caslon Text"', '700 40px "Libre Caslon Text"', 'italic 400 15px "PT Serif"', '400 11px "PT Serif"', '700 11px "PT Serif"', 'italic 400 11px "PT Serif"', '400 10px "Roboto Condensed"', '700 10px "Roboto Condensed"'];

/** Resolves once the page fonts are usable (or failed to load), so pagination measures the final text size. */
async function loadPageFonts(): Promise<void> {
    let link = document.querySelector<HTMLLinkElement>(`link[href="${MAGAZINE_FONTS_URL}"]`);

    if (!link) {
        link = Object.assign(document.createElement('link'), { rel: 'stylesheet', href: MAGAZINE_FONTS_URL });
        document.head.append(link);
    }

    const stylesheet = link;

    if (!stylesheet.sheet) {
        await new Promise((resolve) => {
            stylesheet.addEventListener('load', resolve, { once: true });
            stylesheet.addEventListener('error', resolve, { once: true });
        });
    }

    await Promise.all(PAGE_FONTS.map((font) => document.fonts.load(font))).catch(() => undefined);
}

/**
 * Lays the issue out into printed pages in the browser (page numbers depend on measured text), returning null until done.
 * Render `measurer` somewhere in the page: it is the off-screen page body the text is measured in.
 */
export function usePaginatedIssue(issue: MagazineIssue | undefined): { pages: PageSpec[] | null; measurer: ReactNode } {
    const { site } = usePage<SharedProps>().props.layout;
    const measure = useRef<HTMLDivElement>(null);
    const [pages, setPages] = useState<PageSpec[] | null>(null);

    useLayoutEffect(() => {
        if (!issue) {
            return;
        }

        let cancelled = false;

        void loadPageFonts().then(() => {
            if (cancelled || !measure.current) {
                return;
            }

            const body = measure.current.querySelector<HTMLElement>('[data-body]') as HTMLElement;
            setPages([{ kind: 'cover', number: 1 }, ...paginateIssue(issue.pages, body, 2)]);
        });

        return () => {
            cancelled = true;
        };
    }, [issue]);

    const measurer =
        issue && !pages ? (
            <div ref={measure} className="pointer-events-none invisible fixed top-0 left-[-99999px]" aria-hidden>
                <MagazinePage page={{ kind: 'article', number: 2, html: '', rubric: '', heads: [], leading: null }} issue={issue} site={site} />
            </div>
        ) : null;

    return { pages, measurer };
}
