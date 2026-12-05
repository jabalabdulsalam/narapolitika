import { usePage } from '@inertiajs/react';
import AdSlot from '@/Components/ui/AdSlot';
import FollowWidget from '@/Components/widgets/FollowWidget';
import LatestWidget from '@/Components/widgets/LatestWidget';
import TrendingWidget from '@/Components/widgets/TrendingWidget';
import type { SharedProps } from '@/types';

/**
 * Default sidebar: Trending, Terkini, ad, and follow buttons.
 */
export default function Sidebar() {
    const { layout } = usePage<SharedProps>().props;

    return (
        <>
            <TrendingWidget articles={layout.trending} />
            <AdSlot ad={layout.sidebarAd} />
            <LatestWidget articles={layout.latest} />
            <FollowWidget site={layout.site} />
        </>
    );
}
