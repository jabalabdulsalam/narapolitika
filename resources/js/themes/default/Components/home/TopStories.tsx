import ArticleOverlayCard from '../article/ArticleOverlayCard';
import SectionTitle from '../ui/SectionTitle';
import type { ArticleCard } from '@/types';
import HeroSlider from './HeroSlider';

/**
 * "Berita Utama": the headline slider with two stacked stories beside it on wide screens.
 */
export default function TopStories({ headlines, side }: { headlines: ArticleCard[]; side: ArticleCard[] }) {
    if (headlines.length === 0 && side.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="berita-utama">
            <SectionTitle>
                <span id="berita-utama">Berita Utama</span>
            </SectionTitle>
            <div className="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <HeroSlider articles={headlines} />
                {side.length > 0 && (
                    // On wide screens the slider sets the row height; the stacked stories fill it instead of growing it.
                    <div className="lg:relative">
                        <div className="grid gap-4 sm:grid-cols-2 lg:absolute lg:inset-0 lg:grid-cols-1 lg:grid-rows-2">
                            {side.map((article) => (
                                <ArticleOverlayCard key={article.id} article={article} variant="landscape" tint="primary" className="lg:h-full lg:grid-rows-[minmax(0,1fr)]" />
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </section>
    );
}
