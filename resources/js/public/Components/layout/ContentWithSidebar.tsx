import type { ReactNode } from 'react';
import Sidebar from './Sidebar';

/**
 * Main column plus a 320px sidebar on desktop; the sidebar drops below the content on mobile.
 */
export default function ContentWithSidebar({ children, aside }: { children: ReactNode; aside?: ReactNode }) {
    return (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div className="grid min-w-0 content-start gap-8">{children}</div>
            <aside aria-label="Sidebar" className="grid content-start gap-6">
                {aside ?? <Sidebar />}
            </aside>
        </div>
    );
}
