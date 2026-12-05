export interface ImageData {
    alt: string;
    large: string;
    landscape: string;
    square: string;
    portrait: string;
}

export interface CategoryLink {
    name: string;
    url: string;
    color: string | null;
}

export interface ArticleCard {
    id: number;
    title: string;
    url: string;
    excerpt: string | null;
    category: CategoryLink | null;
    image: ImageData | null;
    publishedAt: string;
    publishedHuman: string;
    publishedDate: string;
}

export interface MenuItem {
    label: string;
    url: string;
    external: boolean;
    children: MenuItem[];
}

export type MenuLocation = 'topbar' | 'main' | 'secondary' | 'footer_info' | 'footer_service' | 'footer_network';

export interface AdSlot {
    name: string;
    html: string | null;
    imageUrl: string | null;
    targetUrl: string | null;
}

export interface Site {
    name: string;
    tagline: string | null;
    logoUrl: string | null;
    primaryColor: string;
    contact: Partial<Record<'address' | 'editorial_email' | 'editorial_phone' | 'marketing_email' | 'marketing_phone', string | null>>;
    socials: Partial<Record<'facebook' | 'x' | 'instagram' | 'youtube' | 'tiktok' | 'google_news' | 'whatsapp_channel', string | null>>;
    publisher: Partial<Record<'company_name' | 'legal_info' | 'address', string | null>>;
    today: string;
    year: number;
    homeUrl: string;
    searchUrl: string;
    feedUrl: string;
}

export interface LayoutData {
    site: Site;
    menus: Record<MenuLocation, MenuItem[]>;
    headerAd: AdSlot | null;
    sidebarAd: AdSlot | null;
    trending: ArticleCard[];
    latest: ArticleCard[];
}

export type SectionLayout = 'triple' | 'feature' | 'portrait_grid';

export interface HomeSection {
    id: number;
    title: string;
    url: string;
    layout: SectionLayout;
    items: ArticleCard[];
    trending: ArticleCard[];
}

export interface HomeData {
    headlines: ArticleCard[];
    latestNews: ArticleCard[];
    trending: ArticleCard[];
    recent: ArticleCard[];
    recentUrl: string;
    sections: HomeSection[];
}

export interface SharedProps {
    layout: LayoutData;
    [key: string]: unknown;
}
