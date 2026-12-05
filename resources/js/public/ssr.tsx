import { createInertiaApp } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import { renderToString } from 'react-dom/server';
import { resolveThemePage } from './theme';
import type { SharedProps } from '@/types';

createServer((page) =>
    createInertiaApp({
        page,
        render: renderToString,
        title: (title) => title,
        resolve: (name, page) => resolveThemePage(name, (page?.props as Partial<SharedProps> | undefined)?.theme?.slug),
        setup: ({ App, props }) => <App {...props} />,
    }),
);
