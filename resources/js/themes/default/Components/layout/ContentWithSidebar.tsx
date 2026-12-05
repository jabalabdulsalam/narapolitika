import type { ReactNode } from 'react';
import { useThemeOption } from '@/theme';
import Sidebar from './Sidebar';

/**
 * Main column plus a 320px sidebar on desktop (left or right per theme option); the sidebar drops below the content on mobile.
 */
export default function ContentWithSidebar({ children, aside }: { children: ReactNode; aside?: ReactNode }) {
    const sidebarLeft = useThemeOption<string>('sidebar_position', 'right') === 'left';

    return (
        <div className={`grid gap-6 ${sidebarLeft ? 'lg:grid-cols-[320px_minmax(0,1fr)]' : 'lg:grid-cols-[minmax(0,1fr)_320px]'}`}>
            <div className={`grid min-w-0 content-start gap-8 ${sidebarLeft ? 'lg:order-2' : ''}`}>{children}</div>
            <aside aria-label="Sidebar" className={`grid content-start gap-6 ${sidebarLeft ? 'lg:order-1' : ''}`}>
                {aside ?? <Sidebar />}
            </aside>
        </div>
    );
}
