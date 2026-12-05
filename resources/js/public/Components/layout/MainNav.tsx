import { usePage } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import SmartLink from '@/Components/ui/SmartLink';
import type { MenuItem } from '@/types';

const VISIBLE_ITEMS = 10;

function isActive(currentUrl: string, item: MenuItem): boolean {
    const path = item.url.replace(/^https?:\/\/[^/]+/, '') || '/';

    return path !== '/' && currentUrl.startsWith(path);
}

function Dropdown({ label, items, active }: { label: string; items: MenuItem[]; active: boolean }) {
    return (
        <li className="group relative">
            <button
                type="button"
                aria-haspopup="true"
                className={`flex h-11 items-center gap-1 px-2.5 text-[17px] font-bold whitespace-nowrap hover:text-primary ${active ? 'text-primary' : 'text-ink'}`}
            >
                {label}
                <ChevronDown className="size-4 text-muted" aria-hidden />
            </button>
            <ul className="invisible absolute top-full left-0 z-30 min-w-48 rounded-md border border-line bg-white py-1 opacity-0 shadow-lg transition group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                {items.map((child) => (
                    <li key={child.url + child.label}>
                        <SmartLink href={child.url} external={child.external} className="block px-4 py-2 text-sm hover:bg-page hover:text-primary">
                            {child.label}
                        </SmartLink>
                    </li>
                ))}
            </ul>
        </li>
    );
}

function SecondaryLink({ item }: { item: MenuItem }) {
    return (
        <li>
            <SmartLink href={item.url} external={item.external} className="flex h-9 items-center px-2.5 text-[15px] font-semibold whitespace-nowrap text-muted hover:text-primary">
                {item.label}
            </SmartLink>
        </li>
    );
}

/**
 * Desktop navigation: main menu (overflow goes to "Lainnya") and a lighter second row with extra links on the right.
 */
export default function MainNav({ main, secondary, extra }: { main: MenuItem[]; secondary: MenuItem[]; extra: MenuItem[] }) {
    const { url } = usePage();
    const visible = main.slice(0, VISIBLE_ITEMS);
    const overflow = main.slice(VISIBLE_ITEMS);

    return (
        <nav aria-label="Navigasi utama" className="hidden md:block">
            <ul className="-mx-2.5 flex flex-wrap items-center">
                {visible.map((item) =>
                    item.children.length > 0 ? (
                        <Dropdown key={item.url + item.label} label={item.label} items={item.children} active={isActive(url, item)} />
                    ) : (
                        <li key={item.url + item.label}>
                            <SmartLink
                                href={item.url}
                                external={item.external}
                                className={`flex h-11 items-center px-2.5 text-[17px] font-bold whitespace-nowrap hover:text-primary ${isActive(url, item) ? 'text-primary' : 'text-ink'}`}
                            >
                                {item.label}
                            </SmartLink>
                        </li>
                    ),
                )}
                {overflow.length > 0 && <Dropdown label="Lainnya" items={overflow.flatMap((item) => [item, ...item.children])} active={false} />}
            </ul>
            {secondary.length + extra.length > 0 && (
                <div className="-mx-2.5 flex items-center justify-between gap-4 pb-1">
                    <ul className="flex flex-wrap items-center gap-x-3">
                        {secondary.map((item) => (
                            <SecondaryLink key={item.url + item.label} item={item} />
                        ))}
                    </ul>
                    <ul className="flex flex-wrap items-center justify-end gap-x-3">
                        {extra.map((item) => (
                            <SecondaryLink key={item.url + item.label} item={item} />
                        ))}
                    </ul>
                </div>
            )}
        </nav>
    );
}
