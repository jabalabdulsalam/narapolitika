import type { ArticleCard, MagazineIssue, MagazineLayout, Site } from '@/types';

export const PAGE_WIDTH = 800;
export const PAGE_HEIGHT = 1170;
const PAGE_PADDING_X = 40;
export const MAGAZINE_FONTS_URL = 'https://fonts.bunny.net/css?family=libre-caslon-text:400,700|pt-serif:400,400i,700,700i|roboto-condensed:400,700&display=block';

/** Article pages hold a slice of the issue-wide column flow; `heads` are the articles whose headline appears on the page. */
export type PageSpec = { kind: 'cover'; number: 1 } | { kind: 'article'; number: number; html: string; rubric: string; heads: ArticleCard[]; leading: number | null };

/** Base body line height (matches .magazine-body) and the loosest one vertical justification may use to fill a page. */
const BASE_LEADING = 112;
const MAX_LEADING = 130;

export interface TocEntry {
    page: number;
    article: ArticleCard;
}

export interface FlowArticle {
    article: ArticleCard;
    content: string;
    layout: MagazineLayout;
}

interface Props {
    page: PageSpec;
    issue: MagazineIssue;
    site: Site;
}

/**
 * One tabloid page at its fixed design size; the reader scales it to fit the screen.
 */
export default function MagazinePage({ page, issue, site }: Props) {
    // Without an uploaded cover the first page stays blank and the articles start on page 2.
    if (page.kind === 'cover') {
        return issue.cover ? (
            <img src={issue.cover.large} alt={issue.cover.alt} className="bg-white object-cover" style={{ width: PAGE_WIDTH, height: PAGE_HEIGHT }} />
        ) : (
            <div className="bg-white" style={{ width: PAGE_WIDTH, height: PAGE_HEIGHT }} />
        );
    }

    const isEven = page.number % 2 === 0;

    return (
        <div className="flex flex-col bg-white pt-10 pb-9 text-neutral-900" style={{ width: PAGE_WIDTH, height: PAGE_HEIGHT, paddingInline: PAGE_PADDING_X }}>
            {/* Bleeds to the outer page edge like a printed running head; the logo keeps the normal margin. */}
            <header
                className={`flex h-8 shrink-0 items-stretch gap-3 border-b-[3px] border-primary ${isEven ? '' : 'flex-row-reverse'}`}
                style={{ marginInline: -PAGE_PADDING_X, [isEven ? 'paddingRight' : 'paddingLeft']: PAGE_PADDING_X }}
            >
                <span className="flex w-10 items-center justify-center bg-primary font-display text-xl font-bold text-white">{page.number}</span>
                <span className="self-center font-display text-[19px] tracking-[0.04em] uppercase">{page.rubric}</span>
                <span className={`self-center text-xl ${isEven ? 'ml-auto' : 'mr-auto'}`}>
                    {site.logoUrl ? <img src={site.logoUrl} alt={site.name} className="h-6 w-auto" /> : <span className="font-display text-primary">{site.name}</span>}
                </span>
            </header>
            <div
                data-body
                className="magazine-body mt-4 mb-3 min-h-0 flex-1 columns-4"
                style={page.leading ? { lineHeight: page.leading } : undefined}
                dangerouslySetInnerHTML={{ __html: page.html }}
            />
            <footer className="mt-auto flex items-center justify-between border-t-2 border-primary pt-1.5 font-caption text-[10px] text-neutral-600">
                <span>{site.name}</span>
                <span className="size-1 rounded-full bg-neutral-400" />
                <span>{issue.period}</span>
            </footer>
        </div>
    );
}

/** Long headlines get a smaller size so they never need truncating. */
function headlineSize(title: string): number {
    return title.length > 110 ? 32 : title.length > 75 ? 36 : 40;
}

function element<K extends keyof HTMLElementTagNameMap>(tag: K, className: string, text?: string): HTMLElementTagNameMap[K] {
    const node = document.createElement(tag);
    node.className = className;

    if (text !== undefined) {
        node.textContent = text;
    }

    return node;
}

function photo(article: ArticleCard, className: string, variant: 'large' | 'landscape' | 'portrait'): HTMLElement {
    const figure = element('figure', className);
    const image = element('img', '');
    image.src = article.image![variant];
    image.alt = article.image!.alt;
    figure.append(image);

    if (article.image!.alt !== article.title) {
        figure.append(element('figcaption', '', article.image!.alt));
    }

    return figure;
}

/**
 * The article's opening block spanning all four columns, and the column-flow nodes after it. Side-photo layouts carry
 * fixed-height text regions (`data-side`) beside the photo that the paginator fills in order before returning to the main columns.
 * Built with DOM APIs so titles and captions are always escaped.
 */
function articleNodes({ article, content, layout }: FlowArticle, index: number): ChildNode[] {
    const deck = article.excerpt && article.excerpt !== article.title ? article.excerpt : null;
    const wide = /^photo_([23])(_left)?$/.exec(layout);
    const placed = /^photo_1_col([234])$/.exec(layout);
    const head = element('header', `magazine-head ${wide ? `magazine-head--photo_${wide[1]}` : `magazine-head--${layout}`}`);
    head.dataset.head = String(index);
    const title = element('h2', '', article.title);
    title.style.setProperty('--headline', `${headlineSize(article.title)}px`);
    head.append(title);

    if (wide) {
        const media = element('div', `magazine-head__media ${wide[2] ? 'magazine-head__media--left' : ''}`);
        media.append(sideText(), photo(article, 'magazine-head__photo', 'landscape'));
        head.append(media);
    } else if (placed) {
        // A one-column photo at column 2–4: text beside it on either side, filled left to right.
        const column = Number(placed[1]);
        const media = element('div', 'magazine-head__media magazine-head__media--column');
        const figure = photo(article, 'magazine-head__photo', 'portrait');
        figure.style.gridColumn = String(column);
        media.append(sideText(1, column - 1), figure);

        if (column < 4) {
            media.append(sideText(column + 1, 4 - column));
        }

        head.append(media);
    } else {
        if (deck) {
            head.append(element('p', 'magazine-head__deck', deck));
        }

        if (layout === 'photo_top') {
            head.append(photo(article, 'magazine-head__photo', 'large'));
        }
    }

    const template = document.createElement('template');
    template.innerHTML = content;
    const body = [...template.content.childNodes].filter((node) => node instanceof Element || node.textContent?.trim());

    return [head, ...(layout === 'photo_1' ? [photo(article, 'magazine-column-photo', 'portrait')] : []), ...body];
}

/** A fixed-height text region beside a head photo; `start`/`span` place it in the four-column grid of a column-photo layout. */
function sideText(start?: number, span?: number): HTMLElement {
    const side = element('div', 'magazine-head__side');
    side.dataset.side = '';

    if (start && span) {
        side.style.gridColumn = `${start} / span ${span}`;
        side.style.columns = String(span);
    }

    return side;
}

function fits(target: HTMLElement): boolean {
    return target.scrollWidth <= target.clientWidth + 1 && target.scrollHeight <= target.clientHeight + 1;
}

function isHead(node: ChildNode): node is HTMLElement {
    return node instanceof HTMLElement && node.dataset.head !== undefined;
}

/** Largest count in 1..max for which `fitsWith(count)` holds (fits shrink monotonically as count grows); 0 when none does. */
function largestFitting(max: number, fitsWith: (count: number) => boolean): number {
    let best = 0;

    for (let low = 1, high = max; low <= high; ) {
        const middle = (low + high) >> 1;

        if (fitsWith(middle)) {
            best = middle;
            low = middle + 1;
        } else {
            high = middle - 1;
        }
    }

    return best;
}

function sliceParagraph(paragraph: HTMLElement, cut: [Text, number], head: boolean): HTMLElement {
    const range = document.createRange();

    if (head) {
        range.setStart(paragraph, 0);
        range.setEnd(...cut);
    } else {
        range.setStart(...cut);
        range.setEnd(paragraph, paragraph.childNodes.length);
    }

    const part = paragraph.cloneNode(false) as HTMLElement;
    part.append(range.cloneContents());

    if (!head) {
        part.dataset.continued = '';
    }

    return part;
}

function tryFit(target: HTMLElement, part: HTMLElement): boolean {
    target.append(part);
    const ok = fits(target);
    part.remove();

    return ok;
}

/**
 * Splits a paragraph at the last word that still fits (keeping inline markup), or a list/quote between its children.
 * `force` takes at least one word or child so an empty page always makes progress; null when nothing fits.
 */
function splitBlock(block: ChildNode, target: HTMLElement, force: boolean): [HTMLElement, HTMLElement] | null {
    if (block instanceof HTMLParagraphElement) {
        const cuts: [Text, number][] = [];
        const walker = document.createTreeWalker(block, NodeFilter.SHOW_TEXT);

        for (let text = walker.nextNode() as Text | null; text; text = walker.nextNode() as Text | null) {
            for (const match of text.data.matchAll(/\s+/g)) {
                if (match.index > 0) {
                    cuts.push([text, match.index]);
                }
            }
        }

        const count = largestFitting(cuts.length, (taken) => tryFit(target, sliceParagraph(block, cuts[taken - 1], true))) || (force && cuts.length > 0 ? 1 : 0);

        return count === 0 ? null : [sliceParagraph(block, cuts[count - 1], true), sliceParagraph(block, cuts[count - 1], false)];
    }

    if (block instanceof HTMLElement && block.matches('ul, ol, blockquote') && block.children.length > 1) {
        const children = [...block.children];
        const part = (from: number, to: number) => {
            const clone = block.cloneNode(false) as HTMLElement;
            clone.append(...children.slice(from, to).map((child) => child.cloneNode(true)));

            return clone;
        };
        const count = largestFitting(children.length - 1, (taken) => tryFit(target, part(0, taken))) || (force ? 1 : 0);

        if (count === 0) {
            return null;
        }

        const rest = part(count, children.length);

        if (block instanceof HTMLOListElement) {
            rest.setAttribute('start', String((block.start || 1) + count));
        }

        return [part(0, count), rest];
    }

    return null;
}

/**
 * Flows every article through fixed-size pages one after another, so a new article starts right where the previous one ends
 * and only the last page can be partly empty. `body` must be a page body rendered off-screen at design size.
 */
export function paginateIssue(articles: FlowArticle[], body: HTMLElement, firstPageNumber: number): Extract<PageSpec, { kind: 'article' }>[] {
    const queue = articles.flatMap((entry, index) => articleNodes(entry, index).map((node) => ({ node, article: index })));
    const pages: Extract<PageSpec, { kind: 'article' }>[] = [];
    let pageArticle = 0;
    let contentCount = 0;
    let sides: HTMLElement[] = [];
    type QueueItem = { node: ChildNode; article: number };
    const compactOriginals = new Map<HTMLElement, { head: QueueItem; photo: QueueItem | null; inserted: ChildNode | null }>();

    /** Swaps a full opening for a small headline, with the photo (if any) pushed after the first paragraph, to fill a page's last gap. */
    const queueCompact = (item: QueueItem) => {
        const entry = articles[item.article];
        const next = queue[0]?.node;
        const originalPhoto = next instanceof HTMLElement && next.matches('.magazine-column-photo') ? queue.shift()! : null;
        const head = element('header', 'magazine-head magazine-head--compact');
        head.dataset.head = String(item.article);
        head.dataset.compact = '';
        const title = element('h2', '', entry.article.title);
        title.style.setProperty('--headline', '28px');
        head.append(title);

        const columnPhoto = entry.article.image && entry.layout !== 'text' ? (originalPhoto?.node ?? photo(entry.article, 'magazine-column-photo', 'portrait')) : null;
        compactOriginals.set(head, { head: item, photo: originalPhoto, inserted: columnPhoto });
        queue.unshift({ node: head, article: item.article });

        if (columnPhoto) {
            queue.splice(queue[1]?.article === item.article ? 2 : 1, 0, { node: columnPhoto, article: item.article });
        }
    };

    /** Puts the article's chosen opening back at the front of the queue in place of its compact one. */
    const restoreOriginal = (compactHead: HTMLElement) => {
        const original = compactOriginals.get(compactHead)!;
        const inserted = queue.findIndex((queued) => queued.node === original.inserted);

        if (inserted >= 0) {
            queue.splice(inserted, 1);
        }

        queue.unshift(...(original.photo ? [original.head, original.photo] : [original.head]));
    };

    const startPage = (item: { node: ChildNode; article: number }) => {
        body.replaceChildren();
        body.style.lineHeight = '';
        contentCount = 0;
        pageArticle = item.article;

        if (!isHead(item.node)) {
            body.append(element('p', 'magazine-continued', `Sambungan: ${articles[item.article].article.title}`));
        }
    };

    /** Loosens the line height until the columns reach the bottom, like vertical justification in print; null when already full. */
    const justify = (): number | null => {
        const leading = BASE_LEADING + largestFitting(MAX_LEADING - BASE_LEADING, (extra) => {
            body.style.lineHeight = String((BASE_LEADING + extra) / 100);

            return fits(body);
        });
        body.style.lineHeight = '';

        return leading === BASE_LEADING ? null : leading / 100;
    };

    const closePage = (isLast = false) => {
        const heads = [...body.querySelectorAll<HTMLElement>('[data-head]')].map((head) => articles[Number(head.dataset.head)].article);
        pages.push({
            kind: 'article',
            number: firstPageNumber + pages.length,
            html: body.innerHTML,
            rubric: articles[pageArticle].article.category?.name ?? 'Berita',
            heads,
            leading: isLast ? null : justify(),
        });
        contentCount = 0;
        sides = [];
    };

    while (queue.length > 0) {
        const item = queue.shift()!;

        if (isHead(item.node)) {
            sides = [];
        }

        if (contentCount === 0) {
            startPage(item);
        }

        const side: HTMLElement | undefined = sides[0];
        const target: HTMLElement = side ?? body;
        target.append(item.node);

        if (fits(target) && fits(body)) {
            contentCount++;

            if (isHead(item.node)) {
                sides = [...item.node.querySelectorAll<HTMLElement>('[data-side]')];
            }

            continue;
        }

        item.node.remove();

        if (side) {
            // This region beside the photo is full: fill it to the last word, then continue in the next region or the columns below.
            const split = splitBlock(item.node, side, false);
            queue.unshift(...(split ? [{ node: split[1] as ChildNode, article: item.article }] : [item]));

            if (split) {
                side.append(split[0]);
            }

            sides.shift();
            continue;
        }

        const isEmpty = contentCount === 0;

        if (isHead(item.node) && !isEmpty) {
            if (item.node.dataset.compact === undefined) {
                queueCompact(item);
            } else {
                // Even the compact opening does not fit: start the article on the next page with its chosen layout.
                restoreOriginal(item.node);
                closePage();
            }

            continue;
        }

        const split = splitBlock(item.node, body, isEmpty);

        if (split) {
            body.append(split[0]);
            queue.unshift({ node: split[1], article: item.article });
        } else if (isEmpty) {
            // shortcut: a block taller than a whole page (huge table/image) is clipped; split it if that ever shows up.
            body.append(item.node);
        } else {
            queue.unshift(item);

            // Keep an article's opening block (and its column photo) with at least some of its text.
            for (
                let last = body.lastElementChild;
                last && contentCount > 1 && ((isHead(last) && !last.querySelector('[data-side] > *')) || last.matches('.magazine-column-photo'));
                last = body.lastElementChild
            ) {
                last.remove();
                contentCount--;

                if (isHead(last) && last.dataset.compact !== undefined) {
                    restoreOriginal(last);
                } else {
                    queue.unshift({ node: last, article: isHead(last) ? Number(last.dataset.head) : item.article });
                }
            }
        }

        closePage();
    }

    if (contentCount > 0) {
        closePage(true);
    }

    body.replaceChildren();

    return pages;
}
