import { router } from '@inertiajs/react';
import { Menu, Search } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import AdSlot from '@/Components/ui/AdSlot';
import type { LayoutData } from '@/types';
import MainNav from './MainNav';
import MobileMenu from './MobileMenu';
import SearchForm from './SearchForm';
import SiteLogo from './SiteLogo';

/**
 * Logo, search, header ad, and navigation. The whole block sticks to the top while scrolling.
 */
export default function SiteHeader({ layout }: { layout: LayoutData }) {
    const { site, menus, headerAd } = layout;
    const [menuOpen, setMenuOpen] = useState(false);
    const [searchOpen, setSearchOpen] = useState(false);
    const closeMenu = useCallback(() => setMenuOpen(false), []);

    useEffect(() => router.on('navigate', () => setSearchOpen(false)), []);

    return (
        <header className="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur">
            <div className="container-site">
                <div className="flex items-center gap-3 py-3 md:gap-6">
                    <button type="button" onClick={() => setMenuOpen(true)} className="-ml-2 rounded-md p-2 hover:bg-page md:hidden" aria-label="Buka menu">
                        <Menu className="size-6" aria-hidden />
                    </button>
                    <SiteLogo site={site} className="h-9 md:h-11" />
                    <div className="ml-auto hidden w-full max-w-sm lg:block">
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
                    {headerAd && <AdSlot ad={headerAd} className="hidden max-w-[468px] xl:flex" />}
                </div>
                {searchOpen && (
                    <div className="pb-3 lg:hidden">
                        <SearchForm action={site.searchUrl} id="header-search-mobile" autoFocus onSubmitted={() => setSearchOpen(false)} />
                    </div>
                )}
                <MainNav main={menus.main} secondary={menus.secondary} />
            </div>
            <MobileMenu open={menuOpen} onClose={closeMenu} site={site} main={menus.main} secondary={menus.secondary} />
        </header>
    );
}
