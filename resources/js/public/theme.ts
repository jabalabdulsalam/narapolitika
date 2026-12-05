import { usePage } from '@inertiajs/react';
import type { ComponentType } from 'react';
import type { SharedProps, ThemeOptionValue } from '@/types';

export const DEFAULT_THEME = 'default';

const pages = import.meta.glob<{ default: ComponentType }>('../themes/*/Pages/**/*.tsx');

/**
 * Load a page from the active theme, falling back to the default theme for pages it does not override.
 */
export async function resolveThemePage(name: string, theme: string | undefined): Promise<ComponentType> {
    const load = pages[`../themes/${theme}/Pages/${name}.tsx`] ?? pages[`../themes/${DEFAULT_THEME}/Pages/${name}.tsx`];

    if (!load) {
        throw new Error(`Page not found: ${name}`);
    }

    return (await load()).default;
}

export function useThemeOption<T extends ThemeOptionValue>(key: string, fallback: T): T {
    const { theme } = usePage<SharedProps>().props;

    return (theme.options[key] as T | undefined) ?? fallback;
}
