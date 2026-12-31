import { usePage } from '@inertiajs/react';
import { ChevronDown, ChevronLeft, ChevronRight } from 'lucide-react';
import { useCallback, useEffect, useRef, useState, type CSSProperties } from 'react';
import MagazineButton from '../ui/MagazineButton';
import SmartLink from '../ui/SmartLink';
import type { MenuItem } from '@/types';

function isActive(currentUrl: string, item: MenuItem): boolean {
    const path = item.url.replace(/^https?:\/\/[^/]+/, '') || '/';

    if (path === '/') {
        return currentUrl.split('?')[0] === '/';
    }

    return currentUrl.startsWith(path);
}

const itemClass = 'flex h-11 items-center px-2.5 text-[15px] font-bold whitespace-nowrap hover:text-primary';

function Dropdown({ label, items, active }: { label: string; items: MenuItem[]; active: boolean }) {
    const [position, setPosition] = useState<CSSProperties>({});

    // The panel is fixed-positioned so the scrollable menu row does not clip it.
    function place(element: HTMLElement) {
        const rect = element.getBoundingClientRect();
        setPosition({ top: rect.bottom, left: rect.left });
    }

    return (
        <li className="group" onMouseEnter={(event) => place(event.currentTarget)} onFocus={(event) => place(event.currentTarget)}>
            <button type="button" aria-haspopup="true" className={`${itemClass} gap-1 ${active ? 'text-primary' : 'text-ink'}`}>
                {label}
                <ChevronDown className="size-4 text-muted" aria-hidden />
            </button>
            <ul
                style={position}
                className="invisible fixed z-50 min-w-48 rounded-md border border-line bg-surface py-1 opacity-0 shadow-lg transition group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100"
            >
                {items.map((child) => (
                    <li key={child.url + child.label}>
                        <SmartLink href={child.url} external={child.external} className="block px-4 py-2 text-sm hover:bg-soft hover:text-primary">
                            {child.label}
                        </SmartLink>
                    </li>
                ))}
            </ul>
        </li>
    );
}

function ScrollButton({ direction, onClick }: { direction: 'left' | 'right'; onClick: () => void }) {
    const Icon = direction === 'left' ? ChevronLeft : ChevronRight;

    return (
        <button
            type="button"
            onClick={onClick}
            className={`absolute inset-y-0 z-10 flex w-12 items-center from-surface from-50% to-transparent ${direction === 'left' ? 'left-0 justify-start bg-gradient-to-r' : 'right-0 justify-end bg-gradient-to-l'}`}
            aria-label={direction === 'left' ? 'Geser menu ke kanan' : 'Geser menu ke kiri'}
        >
            <span className="flex size-8 items-center justify-center rounded-full border border-line bg-surface text-ink shadow-sm hover:text-primary">
                <Icon className="size-4" aria-hidden />
            </span>
        </button>
    );
}

/**
 * Desktop navigation in a single row; when the items overflow, arrow buttons scroll the row sideways.
 */
export default function MainNav({ main, magazineUrl }: { main: MenuItem[]; magazineUrl: string }) {
    const { url } = usePage();
    const scroller = useRef<HTMLUListElement>(null);
    const [canScroll, setCanScroll] = useState({ left: false, right: false });

    const update = useCallback(() => {
        const element = scroller.current;

        if (!element) {
            return;
        }

        setCanScroll({
            left: element.scrollLeft > 1,
            right: element.scrollLeft + element.clientWidth < element.scrollWidth - 1,
        });
    }, []);

    useEffect(() => {
        const element = scroller.current;

        if (!element) {
            return;
        }

        update();
        const observer = new ResizeObserver(update);
        observer.observe(element);

        return () => observer.disconnect();
    }, [update, main]);

    function scrollBy(direction: 1 | -1) {
        const element = scroller.current;
        element?.scrollBy({ left: direction * element.clientWidth * 0.7, behavior: 'smooth' });
    }

    return (
        <nav aria-label="Navigasi utama" className="-mx-2.5 hidden items-center gap-3 md:flex">
            <div className="relative min-w-0 flex-1">
                {canScroll.left && <ScrollButton direction="left" onClick={() => scrollBy(-1)} />}
                <ul ref={scroller} onScroll={update} className="flex items-center overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    {main.map((item) =>
                        item.children.length > 0 ? (
                            <Dropdown key={item.url + item.label} label={item.label} items={item.children} active={item.children.some((child) => isActive(url, child))} />
                        ) : (
                            <li key={item.url + item.label}>
                                <SmartLink href={item.url} external={item.external} className={`${itemClass} ${isActive(url, item) ? 'text-primary' : 'text-ink'}`}>
                                    {item.label}
                                </SmartLink>
                            </li>
                        ),
                    )}
                </ul>
                {canScroll.right && <ScrollButton direction="right" onClick={() => scrollBy(1)} />}
            </div>
            <span className="h-6 w-px shrink-0 bg-line" aria-hidden />
            <MagazineButton href={magazineUrl} className="mr-2.5" />
        </nav>
    );
}
