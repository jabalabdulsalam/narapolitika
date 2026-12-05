import type { ReactNode } from 'react';

export default function PublicLayout({ children }: { children: ReactNode }) {
    return (
        <div className="min-h-screen bg-white text-zinc-900">
            <main className="mx-auto max-w-[1140px] px-4 py-8">{children}</main>
        </div>
    );
}
