import type { TocEntry } from '@/types';

export default function TableOfContents({ entries }: { entries: TocEntry[] }) {
    return (
        <details open className="rounded-lg border border-line bg-surface p-4 font-sans">
            <summary className="cursor-pointer font-bold">Daftar Isi</summary>
            <nav aria-label="Daftar isi">
                <ol className="mt-3 grid gap-1.5 text-sm">
                    {entries.map((entry) => (
                        <li key={entry.id} className={entry.level === 3 ? 'pl-4' : undefined}>
                            <a href={`#${entry.id}`} className="hover:text-primary hover:underline">
                                {entry.text}
                            </a>
                        </li>
                    ))}
                </ol>
            </nav>
        </details>
    );
}
