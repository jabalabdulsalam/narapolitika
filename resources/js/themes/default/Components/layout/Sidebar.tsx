import { usePage } from '@inertiajs/react';
import AdSlot from '../ui/AdSlot';
import FollowWidget from '../widgets/FollowWidget';
import LatestWidget from '../widgets/LatestWidget';
import TrendingWidget from '../widgets/TrendingWidget';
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
