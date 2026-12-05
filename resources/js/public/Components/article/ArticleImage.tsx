import { ImageIcon } from 'lucide-react';
import type { ImageData } from '@/types';

type Variant = 'landscape' | 'square' | 'portrait' | 'large';

const ratios: Record<Variant, string> = {
    landscape: 'aspect-[320/222]',
    square: 'aspect-square',
    portrait: 'aspect-[320/450]',
    large: 'aspect-[16/9]',
};

interface Props {
    image: ImageData | null;
    variant: Variant;
    className?: string;
    priority?: boolean;
}

/**
 * Article thumbnail with a fixed ratio; shows a neutral placeholder when the article has no image.
 */
export default function ArticleImage({ image, variant, className = '', priority = false }: Props) {
    const base = `${ratios[variant]} w-full overflow-hidden bg-line ${className}`;

    if (!image) {
        return (
            <div className={`${base} flex items-center justify-center text-muted`} aria-hidden>
                <ImageIcon className="size-8 opacity-50" />
            </div>
        );
    }

    return (
        <img
            src={image[variant]}
            alt={image.alt}
            loading={priority ? 'eager' : 'lazy'}
            fetchPriority={priority ? 'high' : undefined}
            decoding="async"
            className={`${base} object-cover`}
        />
    );
}
