import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ContentWithSidebar from '@/Components/layout/ContentWithSidebar';
import CategorySection from '@/Components/home/CategorySection';
import HeroSlider from '@/Components/home/HeroSlider';
import LatestNews from '@/Components/home/LatestNews';
import RecentNews from '@/Components/home/RecentNews';
import AdSlot from '@/Components/ui/AdSlot';
import FollowWidget from '@/Components/widgets/FollowWidget';
import LatestWidget from '@/Components/widgets/LatestWidget';
import PublicLayout from '@/Layouts/PublicLayout';
import type { HomeData, SharedProps } from '@/types';

export default function Home({ home }: { home: HomeData }) {
    const { layout } = usePage<SharedProps>().props;

    return (
        <>
            <Head title={layout.site.tagline ?? 'Beranda'} />
            <h1 className="sr-only">{layout.site.name}</h1>
            <div className="grid gap-10">
                <ContentWithSidebar
                    aside={
                        <>
                            <LatestWidget articles={home.trending} title="Trending" />
                            <AdSlot ad={layout.sidebarAd} />
                            <FollowWidget site={layout.site} />
                        </>
                    }
                >
                    <HeroSlider articles={home.headlines} />
                    <LatestNews articles={home.latestNews} />
                    <RecentNews articles={home.recent} archiveUrl={home.recentUrl} />
                </ContentWithSidebar>
                {home.sections.map((section) => (
                    <CategorySection key={section.id} section={section} />
                ))}
            </div>
        </>
    );
}

Home.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
