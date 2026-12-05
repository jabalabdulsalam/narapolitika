import { Head } from '@inertiajs/react';
import type { SeoData } from '@/types';

/**
 * Head tags for the current page. The head-key values match resources/views/partials/seo.blade.php.
 */
export default function Seo({ seo, fallbackTitle }: { seo?: SeoData | null; fallbackTitle: string }) {
    if (!seo) {
        return (
            <Head>
                <title>{fallbackTitle}</title>
            </Head>
        );
    }

    const jsonLd = seo.jsonLd.length === 1 ? seo.jsonLd[0] : seo.jsonLd;

    return (
        <Head>
            <title>{seo.title}</title>
            <meta head-key="description" name="description" content={seo.description} />
            <link head-key="canonical" rel="canonical" href={seo.canonical} />
            {seo.robots && <meta head-key="robots" name="robots" content={seo.robots} />}
            <meta head-key="og:type" property="og:type" content={seo.type} />
            <meta head-key="og:site_name" property="og:site_name" content={seo.siteName} />
            <meta head-key="og:title" property="og:title" content={seo.title} />
            <meta head-key="og:description" property="og:description" content={seo.description} />
            <meta head-key="og:url" property="og:url" content={seo.canonical} />
            <meta head-key="og:locale" property="og:locale" content="id_ID" />
            <meta head-key="twitter:card" name="twitter:card" content={seo.image ? 'summary_large_image' : 'summary'} />
            <meta head-key="twitter:title" name="twitter:title" content={seo.title} />
            <meta head-key="twitter:description" name="twitter:description" content={seo.description} />
            {seo.image && <meta head-key="og:image" property="og:image" content={seo.image} />}
            {seo.image && <meta head-key="twitter:image" name="twitter:image" content={seo.image} />}
            {seo.publishedTime && <meta head-key="article:published_time" property="article:published_time" content={seo.publishedTime} />}
            {seo.modifiedTime && <meta head-key="article:modified_time" property="article:modified_time" content={seo.modifiedTime} />}
            {seo.jsonLd.length > 0 && (
                <script
                    head-key="jsonld"
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd).replace(/</g, '\\u003c') }}
                />
            )}
        </Head>
    );
}
