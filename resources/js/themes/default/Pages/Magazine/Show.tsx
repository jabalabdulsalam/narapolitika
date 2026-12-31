import { Link, usePage } from '@inertiajs/react';
import { BookOpen, ChevronLeft, ChevronRight, FileText, Maximize, Rows3, Scan, X, ZoomIn, ZoomOut } from 'lucide-react';
import { type ReactNode, useEffect, useRef, useState } from 'react';
import MagazinePage, { PAGE_HEIGHT, PAGE_WIDTH, type PageSpec } from '../../Components/magazine/MagazinePage';
import { usePaginatedIssue } from '../../Components/magazine/usePaginatedIssue';
import Seo from '../../Components/layout/Seo';
import type { MagazineIssue, SeoData, SharedProps } from '@/types';

type Mode = 'spread' | 'single' | 'scroll';

const ZOOM_LEVELS = [1, 1.25, 1.5, 2, 3];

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

function Scaled({ scale, children }: { scale: number; children: ReactNode }) {
    return (
        <div className="relative shrink-0 overflow-hidden" style={{ width: PAGE_WIDTH * scale, height: PAGE_HEIGHT * scale }}>
            <div style={{ width: PAGE_WIDTH, transform: `scale(${scale})`, transformOrigin: '0 0' }}>{children}</div>
        </div>
    );
}

export default function Show({ issue, seo, closeUrl }: { issue: MagazineIssue; seo: SeoData; closeUrl: string }) {
    const { site } = usePage<SharedProps>().props.layout;
    const viewport = useRef<HTMLDivElement>(null);
    const { pages, measurer } = usePaginatedIssue(issue);
    const [requested, setRequested] = useState(1);
    const [mode, setMode] = useState<Mode>('spread');
    const [zoomIndex, setZoomIndex] = useState(0);
    const [area, setArea] = useState({ width: 0, height: 0 });

    const total = pages?.length ?? 1;
    const current = Math.min(Math.max(requested, 1), total);
    const view = pagesInView(current, mode, total);

    useEffect(() => {
        // "#artikel-{id}" from the issue page: open where that article starts, once its page number is known.
        const articleId = Number(/^#artikel-(\d+)$/.exec(window.location.hash)?.[1]);
        const start = articleId ? pages?.find((page) => page.kind === 'article' && page.heads.some((article) => article.id === articleId)) : undefined;

        if (start) {
            window.history.replaceState(window.history.state, '', `#hal-${start.number}`);
            setRequested(start.number);
        }
    }, [pages]);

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

            {measurer}
        </div>
    );
}
