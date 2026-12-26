import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState, type FormEvent } from 'react';

interface Props {
    action: string;
    id: string;
    autoFocus?: boolean;
    initialQuery?: string;
    onSubmitted?: () => void;
}

export default function SearchForm({ action, id, autoFocus = false, initialQuery = '', onSubmitted }: Props) {
    const [query, setQuery] = useState(initialQuery);

    function submit(event: FormEvent) {
        event.preventDefault();

        if (query.trim() === '') {
            return;
        }

        router.get(action, { q: query.trim() });
        onSubmitted?.();
    }

    return (
        <form role="search" action={action} onSubmit={submit} className="relative w-full">
            <label htmlFor={id} className="sr-only">
                Cari berita
            </label>
            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden />
            <input
                id={id}
                type="search"
                name="q"
                value={query}
                onChange={(event) => setQuery(event.target.value)}
                placeholder="Cari berita…"
                autoFocus={autoFocus}
                className="h-10 w-full rounded-full border border-line bg-soft pr-4 pl-9 text-sm outline-none focus:border-primary focus:bg-surface"
            />
        </form>
    );
}
