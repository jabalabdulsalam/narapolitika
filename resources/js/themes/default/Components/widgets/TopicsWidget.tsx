import { Link } from '@inertiajs/react';
import SectionTitle from '../ui/SectionTitle';
import type { TagLink } from '@/types';

/**
 * "Topik Populer": the most-used tags as chips.
 */
export default function TopicsWidget({ tags }: { tags: TagLink[] }) {
    if (tags.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="topics-widget" className="rounded-lg border border-line bg-surface p-4">
            <SectionTitle as="h2">
                <span id="topics-widget">Topik Populer</span>
            </SectionTitle>
            <ul className="flex flex-wrap gap-2">
                {tags.map((tag) => (
                    <li key={tag.url}>
                        <Link href={tag.url} className="inline-block rounded-full border border-line bg-soft px-3 py-1.5 text-sm font-medium hover:border-primary hover:text-primary">
                            #{tag.name}
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}
