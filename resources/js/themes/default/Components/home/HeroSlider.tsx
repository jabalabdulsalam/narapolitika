import Autoplay from 'embla-carousel-autoplay';
import useEmblaCarousel from 'embla-carousel-react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import ArticleOverlayCard from '../article/ArticleOverlayCard';
import type { ArticleCard } from '@/types';

/**
 * Headline slider: autoplay pauses on hover, swipe works on touch screens.
 */
export default function HeroSlider({ articles }: { articles: ArticleCard[] }) {
    const [emblaRef, emblaApi] = useEmblaCarousel({ loop: true }, [Autoplay({ delay: 5000, stopOnMouseEnter: true, stopOnInteraction: false })]);
    const [selected, setSelected] = useState(0);

    const onSelect = useCallback(() => setSelected(emblaApi?.selectedScrollSnap() ?? 0), [emblaApi]);

    useEffect(() => {
        emblaApi?.on('select', onSelect);

        return () => {
            emblaApi?.off('select', onSelect);
        };
    }, [emblaApi, onSelect]);

    if (articles.length === 0) {
        return null;
    }

    return (
        <section aria-roledescription="carousel" aria-label="Berita utama" className="relative">
            <div ref={emblaRef} className="overflow-hidden rounded-lg">
                <div className="flex">
                    {articles.map((article, index) => (
                        <div
                            key={article.id}
                            className="min-w-0 shrink-0 grow-0 basis-full"
                            role="group"
                            aria-roledescription="slide"
                            aria-label={`${index + 1} dari ${articles.length}`}
                        >
                            <ArticleOverlayCard article={article} variant="large" titleSize="xl" priority={index === 0} tint="primary" className="rounded-none" />
                        </div>
                    ))}
                </div>
            </div>
            {articles.length > 1 && (
                <>
                    <button
                        type="button"
                        onClick={() => emblaApi?.scrollPrev()}
                        className="absolute top-1/2 left-2 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/40 text-white hover:bg-black/60 sm:flex"
                        aria-label="Berita sebelumnya"
                    >
                        <ChevronLeft className="size-5" aria-hidden />
                    </button>
                    <button
                        type="button"
                        onClick={() => emblaApi?.scrollNext()}
                        className="absolute top-1/2 right-2 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/40 text-white hover:bg-black/60 sm:flex"
                        aria-label="Berita berikutnya"
                    >
                        <ChevronRight className="size-5" aria-hidden />
                    </button>
                    <div className="absolute top-3 right-3 flex gap-1.5">
                        {articles.map((article, index) => (
                            <button
                                key={article.id}
                                type="button"
                                onClick={() => emblaApi?.scrollTo(index)}
                                className={`h-1.5 rounded-full transition-all ${index === selected ? 'w-6 bg-white' : 'w-1.5 bg-white/60'}`}
                                aria-label={`Tampilkan berita ${index + 1}`}
                                aria-current={index === selected}
                            />
                        ))}
                    </div>
                </>
            )}
        </section>
    );
}
