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
    contact: Partial<Record<'address' | 'editorial_email' | 'editorial_phone' | 'marketing_email' | 'marketing_phone', string | null>>;
    socials: Partial<Record<'facebook' | 'x' | 'instagram' | 'youtube' | 'tiktok' | 'google_news' | 'whatsapp_channel', string | null>>;
    publisher: Partial<Record<'company_name' | 'legal_info' | 'address', string | null>>;
    footerTitles: Record<'footer_info' | 'footer_service' | 'footer_network', string>;
    today: string;
    year: number;
    homeUrl: string;
    searchUrl: string;
    magazineUrl: string;
    feedUrl: string;
    dashboardUrl: string;
}

export interface LayoutData {
    site: Site;
    menus: Record<MenuLocation, MenuItem[]>;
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
    popularTags: TagLink[];
    contributorUrl: string;
    widgetsUrl: string;
}

export interface SeoData {
    title: string;
    description: string;
    canonical: string;
    siteName: string;
    type: 'website' | 'article' | 'profile';
    image: string;
    robots: string | null;
    publishedTime: string | null;
    modifiedTime: string | null;
    jsonLd: Record<string, unknown>[];
}

export type ThemeOptionValue = string | boolean;

export interface ActiveTheme {
    slug: string;
    options: Record<string, ThemeOptionValue>;
}

export interface SharedProps {
    layout: LayoutData;
    theme: ActiveTheme;
    seo?: SeoData | null;
    authenticated: boolean;
    [key: string]: unknown;
}

export interface PaginationLink {
    label: string;
    url: string | null;
    active: boolean;
}

export interface ArticleList {
    items: ArticleCard[];
    currentPage: number;
    lastPage: number;
    total: number;
    links: PaginationLink[];
}

export interface TagLink {
    name: string;
    url: string;
}

export interface Author {
    name: string;
    url: string;
    avatarUrl: string | null;
    position: string | null;
    bio: string | null;
    socials: Partial<Record<'website' | 'facebook' | 'x' | 'instagram' | 'linkedin', string>>;
    articleCount: number | null;
    roleLabel: string | null;
}

export interface TocEntry {
    id: string;
    text: string;
    level: number;
}

export interface ArticleDetail {
    id: number;
    title: string;
    url: string;
    excerpt: string | null;
    content: string;
    category: CategoryLink | null;
    breadcrumb: CategoryLink[];
    tags: TagLink[];
    author: Author | null;
    image: ImageData | null;
    imageCaption: string | null;
    imageCredit: string | null;
    publishedAt: string;
    publishedLabel: string;
    toc: TocEntry[];
}

export interface PageContent {
    title: string;
    content: string;
    updatedLabel: string;
    metaDescription: string | null;
}

export interface EditorialGroup {
    name: string;
    members: { name: string; position: string; photoUrl: string | null; authorUrl: string | null }[];
}

export interface PrayerSchedule {
    dateLabel: string;
    hijriLabel: string;
    times: Record<string, string>;
}

export interface WeatherSlot {
    time: string;
    temperature: number;
    description: string;
    iconUrl: string;
}

export interface Weather extends WeatherSlot {
    location: string;
    upcoming: WeatherSlot[];
}

export interface CurrencyRate {
    code: string;
    rate: number;
    changePercent: number;
    history: number[];
}

export interface GoldPrice {
    pricePerMayam: number;
    pricePerGram: number;
    dayChangePercent: number;
    monthChange: number;
    monthChangePercent: number;
    date: string;
    history: Record<string, number[]>;
}

export interface WidgetsData {
    cities: { slug: string; name: string }[];
    city: string;
    prayer: PrayerSchedule | null;
    weather: Weather | null;
    currencies: Record<string, CurrencyRate[]>;
    currencyDate: string | null;
    gold: GoldPrice | null;
}

export interface MagazineIssueCard {
    title: string;
    headline: string | null;
    url: string;
    readUrl: string;
    edition: number;
    year: number;
    period: string;
    publishedDate: string;
    articleCount: number;
    cover: ImageData | null;
}

export interface MagazineIssueDetail {
    issue: MagazineIssueCard;
    contents: { id: number; title: string; category: string | null }[];
    others: MagazineIssueCard[];
}

export type MagazineLayout =
    | 'photo_1'
    | 'photo_1_col2'
    | 'photo_1_col3'
    | 'photo_1_col4'
    | 'photo_2_left'
    | 'photo_2'
    | 'photo_3_left'
    | 'photo_3'
    | 'photo_top'
    | 'text';

export interface MagazineIssue {
    title: string;
    period: string;
    cover: ImageData | null;
    pages: { number: number; article: ArticleCard; content: string; layout: MagazineLayout }[];
}
