import SocialIcon from '@/Components/ui/SocialIcon';
import type { Site } from '@/types';

export default function FollowWidget({ site }: { site: Site }) {
    const links = [
        { network: 'google_news' as const, url: site.socials.google_news, label: 'Ikuti di Google News', className: 'bg-[#1a73e8]' },
        { network: 'whatsapp_channel' as const, url: site.socials.whatsapp_channel, label: 'Gabung Saluran WhatsApp', className: 'bg-[#25d366]' },
    ].filter((link) => link.url);

    if (links.length === 0) {
        return null;
    }

    return (
        <section aria-label="Ikuti kami" className="grid gap-2">
            {links.map((link) => (
                <a
                    key={link.network}
                    href={link.url as string}
                    target="_blank"
                    rel="noopener noreferrer"
                    className={`flex items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-semibold text-white hover:opacity-90 ${link.className}`}
                >
                    <SocialIcon network={link.network} className="size-5" />
                    {link.label}
                </a>
            ))}
        </section>
    );
}
