import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import SiteFooter from '@/Components/layout/SiteFooter';
import SiteHeader from '@/Components/layout/SiteHeader';
import Topbar from '@/Components/layout/Topbar';
import type { SharedProps } from '@/types';

export default function PublicLayout({ children }: { children: ReactNode }) {
    const { layout } = usePage<SharedProps>().props;

    return (
        <div className="flex min-h-screen flex-col">
            <a href="#konten" className="sr-only z-50 rounded-md bg-white px-4 py-2 focus:not-sr-only focus:fixed focus:top-2 focus:left-2">
                Langsung ke konten
            </a>
            <Topbar site={layout.site} links={layout.menus.topbar} />
            <SiteHeader layout={layout} />
            <main id="konten" className="container-site flex-1 py-6">
                {children}
            </main>
            <SiteFooter layout={layout} />
        </div>
    );
}
