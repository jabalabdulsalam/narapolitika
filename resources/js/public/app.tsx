import { createInertiaApp } from '@inertiajs/react';
import { createRoot, hydrateRoot } from 'react-dom/client';
import { resolveThemePage } from './theme';
import type { SharedProps } from '@/types';

createInertiaApp({
    // The server sends the complete title (page name and site name from settings).
    title: (title) => title,
    resolve: (name, page) => resolveThemePage(name, (page?.props as Partial<SharedProps> | undefined)?.theme?.slug),
    setup({ el, App, props }) {
        if (!el) {
            return;
        }

        if (el.dataset.serverRendered === 'true') {
            hydrateRoot(el, <App {...props} />);
        } else {
            createRoot(el).render(<App {...props} />);
        }
    },
});
