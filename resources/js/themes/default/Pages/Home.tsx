import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ContentWithSidebar from '../Components/layout/ContentWithSidebar';
import CategorySection from '../Components/home/CategorySection';
import RecentNews from '../Components/home/RecentNews';
import TopStories from '../Components/home/TopStories';
import AdSlot from '../Components/ui/AdSlot';
import HomeWidgets from '../Components/widgets/home/HomeWidgets';
import ContributorWidget from '../Components/widgets/ContributorWidget';
import TopicsWidget from '../Components/widgets/TopicsWidget';
import TrendingWidget from '../Components/widgets/TrendingWidget';
import PublicLayout from '../Layouts/PublicLayout';
import type { HomeData, SharedProps } from '@/types';

const SIDE_STORIES = 2;

export default function Home({ home }: { home: HomeData }) {
    const { layout, authenticated } = usePage<SharedProps>().props;
    const side = home.latestNews.slice(0, SIDE_STORIES);
    const recentAll = [...home.latestNews.slice(SIDE_STORIES), ...home.recent];
    // Even count keeps the two Kabar Terkini columns level.
    const recent = recentAll.slice(0, recentAll.length - (recentAll.length % 2));

    return (
        <>
            <h1 className="sr-only">{layout.site.name}</h1>
            <div className="grid gap-10">
                <TopStories headlines={home.headlines} side={side} />
                <HomeWidgets url={home.widgetsUrl} />
                <ContentWithSidebar
                    aside={
                        <>
                            <TrendingWidget articles={home.trending} />
                            <AdSlot ad={layout.sidebarAd} />
                            {!authenticated && <ContributorWidget url={home.contributorUrl} siteName={layout.site.name} />}
                            {/* top-36 clears the sticky site header. */}
                            <div className="lg:sticky lg:top-36">
                                <TopicsWidget tags={home.popularTags} />
                            </div>
                        </>
                    }
                >
                    <RecentNews articles={recent} archiveUrl={home.recentUrl} />
                    {home.sections.map((section) => (
                        <CategorySection key={section.id} section={section} />
                    ))}
                </ContentWithSidebar>
            </div>
        </>
    );
}

Home.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
