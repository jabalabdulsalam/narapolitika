import { Check, Link2, Send } from 'lucide-react';
import { useState } from 'react';
import SocialIcon from '../ui/SocialIcon';

interface Props {
    url: string;
    title: string;
    extended?: boolean;
    vertical?: boolean;
}

/**
 * Share links (Facebook, X, WhatsApp); the extended set adds Telegram and copy link.
 */
export default function ShareButtons({ url, title, extended = false, vertical = false }: Props) {
    const [copied, setCopied] = useState(false);
    const encodedUrl = encodeURIComponent(url);
    const encodedTitle = encodeURIComponent(title);
    const button = 'inline-flex size-10 items-center justify-center rounded-lg text-white transition-opacity hover:opacity-85';

    async function copy() {
        await navigator.clipboard.writeText(url);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 2000);
    }

    return (
        <ul className={`flex items-center gap-2 ${vertical ? 'flex-col' : 'flex-wrap'}`} aria-label="Bagikan berita">
            <li>
                <a href={`https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`} target="_blank" rel="noopener noreferrer" className={`${button} bg-[#1877f2]`} aria-label="Bagikan ke Facebook">
                    <SocialIcon network="facebook" />
                </a>
            </li>
            <li>
                <a href={`https://x.com/intent/post?url=${encodedUrl}&text=${encodedTitle}`} target="_blank" rel="noopener noreferrer" className={`${button} bg-black`} aria-label="Bagikan ke X">
                    <SocialIcon network="x" />
                </a>
            </li>
            <li>
                <a href={`https://wa.me/?text=${encodedTitle}%20${encodedUrl}`} target="_blank" rel="noopener noreferrer" className={`${button} bg-[#25d366]`} aria-label="Bagikan ke WhatsApp">
                    <SocialIcon network="whatsapp_channel" />
                </a>
            </li>
            {extended && (
                <>
                    <li>
                        <a href={`https://t.me/share/url?url=${encodedUrl}&text=${encodedTitle}`} target="_blank" rel="noopener noreferrer" className={`${button} bg-[#229ed9]`} aria-label="Bagikan ke Telegram">
                            <Send className="size-4" aria-hidden />
                        </a>
                    </li>
                    <li>
                        <button type="button" onClick={copy} className={`${button} bg-ink`} aria-label="Salin tautan">
                            {copied ? <Check className="size-4" aria-hidden /> : <Link2 className="size-4" aria-hidden />}
                        </button>
                    </li>
                    <li aria-live="polite" className={vertical ? 'sr-only' : 'text-sm text-muted'}>
                        {copied && 'Tautan disalin'}
                    </li>
                </>
            )}
        </ul>
    );
}
