import { Link, usePage } from '@inertiajs/react';
import { BookOpen, ChevronLeft, ChevronRight, FileText, LayoutGrid, List, Maximize, Rows3, Scan, X, ZoomIn, ZoomOut } from 'lucide-react';
import { type ReactNode, useEffect, useLayoutEffect, useRef, useState } from 'react';
import MagazinePage, { MAGAZINE_FONTS_URL, PAGE_HEIGHT, PAGE_WIDTH, type PageSpec, type TocEntry, paginateIssue } from '../../Components/magazine/MagazinePage';
import Seo from '../../Components/layout/Seo';
import type { MagazineIssue, SeoData, SharedProps } from '@/types';

type Mode = 'spread' | 'single' | 'scroll';

const ZOOM_LEVELS = [1, 1.25, 1.5, 2, 3];
const GRID_SCALE = 0.18;
const PAGE_FONTS = ['400 19px "Libre Caslon Text"', '700 40px "Libre Caslon Text"', 'italic 400 15px "PT Serif"', '400 11px "PT Serif"', '700 11px "PT Serif"', 'italic 400 11px "PT Serif"', '400 10px "Roboto Condensed"', '700 10px "Roboto Condensed"'];

const iconButton = 'inline-flex size-9 items-center justify-center rounded-full hover:bg-soft disabled:pointer-events-none disabled:opacity-30';

function pageFromHash(): number {
    return Number(/^#hal-(\d+)$/.exec(window.location.hash)?.[1] ?? 1) || 1;
}

/** Pages on screen for a page number: the cover alone, then even–odd spreads like a printed tabloid. */
function pagesInView(page: number, mode: Mode, total: number): number[] {
    if (mode !== 'spread' || page === 1) {
        return [page];
    }

    const left = page - (page % 2);

    return left + 1 <= total ? [left, left + 1] : [left];
}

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

function Scaled({ scale, children }: { scale: number; children: ReactNode }) {
    return (
        <div className="relative shrink-0 overflow-hidden" style={{ width: PAGE_WIDTH * scale, height: PAGE_HEIGHT * scale }}>
            <div style={{ width: PAGE_WIDTH, transform: `scale(${scale})`, transformOrigin: '0 0' }}>{children}</div>
        </div>
    );
}

export default function Show({ issue, seo, closeUrl }: { issue: MagazineIssue; seo: SeoData; closeUrl: string }) {
    const { site } = usePage<SharedProps>().props.layout;
    const measure = useRef<HTMLDivElement>(null);
    const viewport = useRef<HTMLDivElement>(null);
    const [pages, setPages] = useState<PageSpec[] | null>(null);
    const [requested, setRequested] = useState(1);
    const [mode, setMode] = useState<Mode>('spread');
    const [zoomIndex, setZoomIndex] = useState(0);
    const [panel, setPanel] = useState<'toc' | 'grid' | null>(null);
    const [area, setArea] = useState({ width: 0, height: 0 });

    const total = pages?.length ?? 1;
    const current = Math.min(Math.max(requested, 1), total);
    const view = pagesInView(current, mode, total);
    const toc: TocEntry[] = (pages ?? []).flatMap((page) => (page.kind === 'article' ? page.heads.map((article) => ({ page: page.number, article })) : []));

    useLayoutEffect(() => {
        let cancelled = false;

        void loadPageFonts().then(() => {
            if (cancelled || !measure.current) {
                return;
            }

            const body = measure.current.querySelector<HTMLElement>('[data-body]') as HTMLElement;

            const articlePages = paginateIssue(issue.pages, body, 2);
            setPages([{ kind: 'cover', number: 1 }, ...articlePages]);

            // "#artikel-{id}" from the issue page: open where that article starts, once its page number is known.
            const articleId = Number(/^#artikel-(\d+)$/.exec(window.location.hash)?.[1]);
            const start = articleId ? articlePages.find((page) => page.heads.some((article) => article.id === articleId)) : undefined;

            if (start) {
                window.history.replaceState(window.history.state, '', `#hal-${start.number}`);
                setRequested(start.number);
            }
        });

        return () => {
            cancelled = true;
        };
    }, [issue]);

    useEffect(() => {
        if (window.innerWidth < 1024) {
            setMode('single');
        }

        const sync = () => setRequested(pageFromHash());
        sync();
        window.addEventListener('hashchange', sync);

        return () => window.removeEventListener('hashchange', sync);
    }, []);

    useEffect(() => {
        const element = viewport.current;

        if (!element) {
            return;
        }

        const observer = new ResizeObserver(([entry]) => setArea({ width: entry.contentRect.width, height: entry.contentRect.height }));
        observer.observe(element);

        return () => observer.disconnect();
    }, []);

    const goTo = (page: number) => {
        const target = Math.min(Math.max(page, 1), total);
        window.history.replaceState(window.history.state, '', `#hal-${target}`);
        setRequested(target);

        if (mode === 'scroll') {
            viewport.current?.querySelector(`[data-page="${target}"]`)?.scrollIntoView({ block: 'start' });
        }
    };

    const next = () => goTo(view[view.length - 1] + 1);
    const previous = () => goTo(view[0] - 1);

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'ArrowRight') {
                next();
            } else if (event.key === 'ArrowLeft') {
                previous();
            } else if (event.key === 'Escape') {
                setPanel(null);
            }
        };
        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    });

    useEffect(() => {
        if (mode !== 'scroll' || !pages || !viewport.current) {
            return;
        }

        const root = viewport.current;
        root.querySelector(`[data-page="${current}"]`)?.scrollIntoView({ block: 'start' });

        const observer = new IntersectionObserver(
            (entries) => {
                const visible = entries.find((entry) => entry.isIntersecting);

                if (visible) {
                    const page = Number((visible.target as HTMLElement).dataset.page);
                    window.history.replaceState(window.history.state, '', `#hal-${page}`);
                    setRequested(page);
                }
            },
            { root, rootMargin: '-45% 0px -45% 0px' },
        );
        root.querySelectorAll('[data-page]').forEach((element) => observer.observe(element));

        return () => observer.disconnect();
        // Re-observe only when the layout changes; `current` is read once to keep the reader's place.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [mode, pages]);

    const zoom = ZOOM_LEVELS[zoomIndex];
    const fit =
        mode === 'scroll'
            ? Math.min(area.width / PAGE_WIDTH, 1.2)
            : Math.min(area.width / (PAGE_WIDTH * (mode === 'spread' ? 2 : 1)), area.height / PAGE_HEIGHT);
    const scale = Math.max(fit, 0.1) * zoom;
    const renderPage = (page: PageSpec) => <MagazinePage page={page} issue={issue} site={site} />;
    const modes: { value: Mode; label: string; icon: ReactNode }[] = [
        { value: 'spread', label: 'Dua halaman', icon: <BookOpen className="size-4" /> },
        { value: 'single', label: 'Satu halaman', icon: <FileText className="size-4" /> },
        { value: 'scroll', label: 'Tampilan gulir', icon: <Rows3 className="size-4" /> },
    ];

    return (
        <div className="fixed inset-0 flex flex-col bg-soft text-ink">
            <Seo seo={seo} fallbackTitle={site.name} />

            <header className="flex h-14 shrink-0 items-center gap-2 border-b border-line bg-surface px-3">
                <Link href={closeUrl} className={iconButton} aria-label="Tutup pembaca">
                    <X className="size-5" />
                </Link>
                <div className="min-w-0 leading-tight">
                    <p className="truncate text-sm font-bold">{issue.title}</p>
                    <p className="text-xs text-muted">{issue.period}</p>
                </div>
                <div className="ml-auto flex items-center gap-1">
                    <div className="hidden rounded-full bg-soft p-1 sm:flex">
                        {modes.map((item) => (
                            <button
                                key={item.value}
                                type="button"
                                onClick={() => setMode(item.value)}
                                aria-label={item.label}
                                aria-pressed={mode === item.value}
                                title={item.label}
                                className="inline-flex size-8 items-center justify-center rounded-full text-muted aria-pressed:bg-surface aria-pressed:text-primary aria-pressed:shadow-sm"
                            >
                                {item.icon}
                            </button>
                        ))}
                    </div>
                    <button type="button" onClick={() => setPanel(panel === 'toc' ? null : 'toc')} className={iconButton} aria-label="Daftar isi" title="Daftar isi">
                        <List className="size-5" />
                    </button>
                    <button type="button" onClick={() => setPanel(panel === 'grid' ? null : 'grid')} className={iconButton} aria-label="Semua halaman" title="Semua halaman">
                        <LayoutGrid className="size-5" />
                    </button>
                    <button
                        type="button"
                        onClick={() => (document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen())}
                        className={iconButton}
                        aria-label="Layar penuh"
                        title="Layar penuh"
                    >
                        <Maximize className="size-5" />
                    </button>
                </div>
            </header>

            <div className="relative min-h-0 flex-1">
                <div ref={viewport} className="absolute inset-0 flex overflow-auto p-4 sm:px-20 sm:py-6">
                    {!pages ? (
                        <p className="m-auto text-sm text-muted">Menyiapkan halaman…</p>
                    ) : mode === 'scroll' ? (
                        <div className="mx-auto grid h-max gap-4">
                            {pages.map((page) => (
                                <div key={page.number} data-page={page.number} className="scroll-mt-4 shadow-lg">
                                    <Scaled scale={scale}>{renderPage(page)}</Scaled>
                                </div>
                            ))}
                        </div>
                    ) : (
                        <div className="m-auto flex shadow-xl">
                            {view.map((number, index) => (
                                <Scaled key={number} scale={scale}>
                                    {renderPage(pages[number - 1])}
                                    {view.length === 2 && (
                                        <div
                                            className={`pointer-events-none absolute inset-y-0 w-10 from-black/20 to-transparent ${index === 0 ? 'right-0 bg-gradient-to-l' : 'left-0 bg-gradient-to-r'}`}
                                            aria-hidden
                                        />
                                    )}
                                </Scaled>
                            ))}
                        </div>
                    )}
                </div>

                {mode !== 'scroll' && (
                    <>
                        <button
                            type="button"
                            onClick={previous}
                            disabled={view[0] === 1}
                            aria-label="Halaman sebelumnya"
                            className="absolute top-1/2 left-3 hidden size-12 -translate-y-1/2 items-center justify-center rounded-full bg-surface shadow-md hover:text-primary disabled:opacity-0 sm:flex"
                        >
                            <ChevronLeft className="size-6" />
                        </button>
                        <button
                            type="button"
                            onClick={next}
                            disabled={view[view.length - 1] === total}
                            aria-label="Halaman berikutnya"
                            className="absolute top-1/2 right-3 hidden size-12 -translate-y-1/2 items-center justify-center rounded-full bg-surface shadow-md hover:text-primary disabled:opacity-0 sm:flex"
                        >
                            <ChevronRight className="size-6" />
                        </button>
                    </>
                )}

                {panel === 'toc' && (
                    <nav aria-label="Daftar isi" className="absolute inset-y-0 right-0 z-10 w-80 max-w-full overflow-y-auto border-l border-line bg-surface p-4 shadow-xl">
                        <h2 className="mb-3 font-bold">Di edisi ini</h2>
                        <ol className="grid gap-1">
                            {[{ page: 1, title: 'Sampul' }, ...toc.map((entry) => ({ page: entry.page, title: entry.article.title }))].map((entry) => (
                                <li key={entry.page}>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            goTo(entry.page);
                                            setPanel(null);
                                        }}
                                        aria-current={view.includes(entry.page) ? 'page' : undefined}
                                        className="flex w-full gap-3 rounded-md px-2 py-1.5 text-left text-sm hover:bg-soft aria-[current=page]:font-bold aria-[current=page]:text-primary"
                                    >
                                        <span className="w-12 shrink-0 text-muted">Hal. {entry.page}</span>
                                        <span className="line-clamp-2">{entry.title}</span>
                                    </button>
                                </li>
                            ))}
                        </ol>
                    </nav>
                )}

                {panel === 'grid' && pages && (
                    <div className="absolute inset-0 z-10 overflow-y-auto bg-soft p-6">
                        <ul className="mx-auto grid max-w-6xl grid-cols-[repeat(auto-fill,minmax(150px,1fr))] justify-items-center gap-6">
                            {pages.map((page) => (
                                <li key={page.number}>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            goTo(page.number);
                                            setPanel(null);
                                        }}
                                        aria-label={`Hal. ${page.number}`}
                                        aria-current={view.includes(page.number) ? 'page' : undefined}
                                        className="group grid gap-2 text-sm text-muted aria-[current=page]:font-bold aria-[current=page]:text-primary"
                                    >
                                        <span className="shadow-md ring-primary ring-offset-2 group-aria-[current=page]:ring-2">
                                            <Scaled scale={GRID_SCALE}>{renderPage(page)}</Scaled>
                                        </span>
                                        Hal. {page.number}
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </div>

            <footer className="flex h-14 shrink-0 items-center gap-3 border-t border-line bg-surface px-3">
                <button type="button" onClick={previous} disabled={view[0] === 1} className={iconButton} aria-label="Halaman sebelumnya">
                    <ChevronLeft className="size-5" />
                </button>
                <input
                    type="range"
                    min={1}
                    max={total}
                    value={current}
                    onChange={(event) => goTo(Number(event.target.value))}
                    aria-label="Pilih halaman"
                    className="min-w-0 flex-1 accent-primary"
                />
                <span className="shrink-0 text-sm font-semibold tabular-nums">
                    {view.join('–')} <span className="font-normal text-muted">/ {total}</span>
                </span>
                <button type="button" onClick={next} disabled={view[view.length - 1] === total} className={iconButton} aria-label="Halaman berikutnya">
                    <ChevronRight className="size-5" />
                </button>
                <span className="hidden h-6 w-px bg-line sm:block" />
                <div className="flex items-center">
                    <button type="button" onClick={() => setZoomIndex(zoomIndex - 1)} disabled={zoomIndex === 0} className={iconButton} aria-label="Perkecil">
                        <ZoomOut className="size-5" />
                    </button>
                    <button type="button" onClick={() => setZoomIndex(zoomIndex + 1)} disabled={zoomIndex === ZOOM_LEVELS.length - 1} className={iconButton} aria-label="Perbesar">
                        <ZoomIn className="size-5" />
                    </button>
                    <button type="button" onClick={() => setZoomIndex(0)} disabled={zoomIndex === 0} className={iconButton} aria-label="Pas layar">
                        <Scan className="size-5" />
                    </button>
                </div>
            </footer>

            {!pages && (
                <div ref={measure} className="pointer-events-none invisible fixed top-0 left-[-99999px]" aria-hidden>
                    <MagazinePage page={{ kind: 'article', number: 2, html: '', rubric: '', heads: [], leading: null }} issue={issue} site={site} />
                </div>
            )}
        </div>
    );
}
