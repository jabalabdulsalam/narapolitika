import type { Site } from '@/types';
import SocialIcon, { socialLabels, type SocialNetwork } from './SocialIcon';

const networks: SocialNetwork[] = ['facebook', 'x', 'instagram', 'youtube', 'tiktok'];

interface Props {
    site: Site;
    withRss?: boolean;
    itemClassName?: string;
    iconClassName?: string;
}

export default function SocialLinks({ site, withRss = false, itemClassName = '', iconClassName = 'size-4' }: Props) {
    const links: { network: SocialNetwork; url: string }[] = networks
        .filter((network) => site.socials[network as keyof Site['socials']])
        .map((network) => ({ network, url: site.socials[network as keyof Site['socials']] as string }));

    if (withRss) {
        links.push({ network: 'rss', url: site.feedUrl });
    }

    return (
        <ul className="flex flex-wrap items-center gap-2">
            {links.map(({ network, url }) => (
                <li key={network}>
                    <a
                        href={url}
                        target={network === 'rss' ? undefined : '_blank'}
                        rel={network === 'rss' ? undefined : 'noopener noreferrer'}
                        aria-label={socialLabels[network]}
                        className={`inline-flex items-center justify-center rounded-full transition-colors ${itemClassName}`}
                    >
                        <SocialIcon network={network} className={iconClassName} />
                    </a>
                </li>
            ))}
        </ul>
    );
}
