import { router } from '@inertiajs/react';
import { Menu, Search } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import type { LayoutData } from '@/types';
import { LanguageMenu, LoginButton, SubscribeMenu, ThemeToggle } from './HeaderActions';
import MainNav from './MainNav';
import MobileMenu from './MobileMenu';
import SearchForm from './SearchForm';
import SiteLogo from './SiteLogo';

/**
 * Logo, search, language, dark mode, subscribe and login, then navigation. The whole block sticks to the top while scrolling.
 */
export default function SiteHeader({ layout }: { layout: LayoutData }) {
    const { site, menus } = layout;
    const [menuOpen, setMenuOpen] = useState(false);
    const [searchOpen, setSearchOpen] = useState(false);
    const closeMenu = useCallback(() => setMenuOpen(false), []);
    const mainMenu = [{ label: 'Beranda', url: site.homeUrl, external: false, children: [] }, ...menus.main];

    useEffect(() => router.on('navigate', () => setSearchOpen(false)), []);

    return (
        <header className="sticky top-0 z-40 border-b border-line bg-surface">
            <div className="container-site">
                <div className="flex items-center gap-3 py-3 md:gap-6">
                    <button type="button" onClick={() => setMenuOpen(true)} className="-ml-2 rounded-md p-2 hover:bg-soft md:hidden" aria-label="Buka menu">
                        <Menu className="size-6" aria-hidden />
                    </button>
                    <SiteLogo site={site} className="h-9 md:h-12 dark:max-md:brightness-0 dark:max-md:invert dark:md:rounded-md dark:md:bg-white dark:md:p-1" />
                    <div className="mx-auto hidden w-full max-w-xl lg:block">
                        <SearchForm action={site.searchUrl} id="header-search" />
                    </div>
                    <div className="ml-auto flex shrink-0 items-center gap-1 lg:ml-0">
                        <button
                            type="button"
                            onClick={() => setSearchOpen((open) => !open)}
                            className="rounded-full p-2 hover:bg-soft lg:hidden"
                            aria-label="Cari berita"
                            aria-expanded={searchOpen}
                        >
                            <Search className="size-5" aria-hidden />
                        </button>
                        <div className="hidden md:block">
                            <LanguageMenu />
                        </div>
                        <ThemeToggle />
                        <div className="ml-2 hidden items-center gap-2 border-l border-line pl-3 md:flex">
                            <SubscribeMenu site={site} />
                            <LoginButton site={site} />
                        </div>
                    </div>
                </div>
                {searchOpen && (
                    <div className="pb-3 lg:hidden">
                        <SearchForm action={site.searchUrl} id="header-search-mobile" autoFocus onSubmitted={() => setSearchOpen(false)} />
                    </div>
                )}
                <MainNav main={mainMenu} magazineUrl={site.magazineUrl} />
            </div>
            <MobileMenu open={menuOpen} onClose={closeMenu} site={site} main={mainMenu} secondary={[...menus.secondary, ...menus.topbar]} />
        </header>
    );
}
