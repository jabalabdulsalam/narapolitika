import { router } from '@inertiajs/react';
import { Menu, Search } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import type { LayoutData } from '@/types';
import MainNav from './MainNav';
import MobileMenu from './MobileMenu';
import SearchForm from './SearchForm';
import SiteLogo from './SiteLogo';

/**
 * Logo, search, TV channel link, and navigation. The whole block sticks to the top while scrolling.
 */
export default function SiteHeader({ layout }: { layout: LayoutData }) {
    const { site, menus } = layout;
    const [menuOpen, setMenuOpen] = useState(false);
    const [searchOpen, setSearchOpen] = useState(false);
    const closeMenu = useCallback(() => setMenuOpen(false), []);
    const mainMenu = [{ label: 'Beranda', url: site.homeUrl, external: false, children: [] }, ...menus.main];

    useEffect(() => router.on('navigate', () => setSearchOpen(false)), []);

    return (
        <header className="sticky top-0 z-40 border-b border-line bg-white">
            <div className="container-site">
                <div className="flex items-center gap-3 py-3 md:gap-8">
                    <button type="button" onClick={() => setMenuOpen(true)} className="-ml-2 rounded-md p-2 hover:bg-page md:hidden" aria-label="Buka menu">
                        <Menu className="size-6" aria-hidden />
                    </button>
                    <SiteLogo site={site} className="h-9 md:h-12" />
                    <div className="mx-auto hidden w-full max-w-xl lg:block">
                        <SearchForm action={site.searchUrl} id="header-search" />
                    </div>
                    <button
                        type="button"
                        onClick={() => setSearchOpen((open) => !open)}
                        className="ml-auto rounded-md p-2 hover:bg-page lg:hidden"
                        aria-label="Cari berita"
                        aria-expanded={searchOpen}
                    >
                        <Search className="size-5" aria-hidden />
                    </button>
                    {site.socials.youtube && (
                        <a
                            href={site.socials.youtube}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="hidden shrink-0 rounded-md bg-primary px-4 py-2 text-sm font-semibold whitespace-nowrap text-white hover:opacity-90 md:inline-flex"
                        >
                            {site.name} TV
                        </a>
                    )}
                </div>
                {searchOpen && (
                    <div className="pb-3 lg:hidden">
                        <SearchForm action={site.searchUrl} id="header-search-mobile" autoFocus onSubmitted={() => setSearchOpen(false)} />
                    </div>
                )}
                <MainNav main={mainMenu} />
            </div>
            <MobileMenu open={menuOpen} onClose={closeMenu} site={site} main={mainMenu} secondary={[...menus.secondary, ...menus.topbar]} />
        </header>
    );
}
