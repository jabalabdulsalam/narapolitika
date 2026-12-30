import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import FloatingWhatsApp from '../Components/layout/FloatingWhatsApp';
import SiteFooter from '../Components/layout/SiteFooter';
import NewsTicker from '../Components/layout/NewsTicker';
import Seo from '../Components/layout/Seo';
import SiteHeader from '../Components/layout/SiteHeader';
import { useThemeOption } from '@/theme';
import type { SharedProps } from '@/types';

export default function PublicLayout({ children }: { children: ReactNode }) {
    const { layout, seo } = usePage<SharedProps>().props;
    const showTicker = useThemeOption('show_ticker', true);

    return (
        <div className="flex min-h-screen flex-col overflow-x-clip bg-page">
            <Seo seo={seo} fallbackTitle={layout.site.name} />
            <a href="#konten" className="sr-only z-50 rounded-md bg-surface px-4 py-2 focus:not-sr-only focus:fixed focus:top-2 focus:left-2">
                Langsung ke konten
            </a>
            <SiteHeader layout={layout} />
            {showTicker && <NewsTicker articles={layout.latest} />}
            <main id="konten" className="container-site flex-1 py-6">
                {children}
            </main>
            <SiteFooter layout={layout} />
            <FloatingWhatsApp url={layout.site.socials.whatsapp_channel} />
        </div>
    );
}
