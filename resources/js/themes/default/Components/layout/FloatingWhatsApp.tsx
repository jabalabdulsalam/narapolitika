import { X } from 'lucide-react';
import { useEffect, useState } from 'react';
import SocialIcon from '../ui/SocialIcon';

const COLLAPSED_KEY = 'whatsapp_float_collapsed';

/**
 * Floating "join the WhatsApp channel" button. Closing it folds the label away for the browser session; the icon stays.
 */
export default function FloatingWhatsApp({ url }: { url: string | null | undefined }) {
    const [collapsed, setCollapsed] = useState(false);

    useEffect(() => setCollapsed(sessionStorage.getItem(COLLAPSED_KEY) !== null), []);

    if (!url) {
        return null;
    }

    function collapse() {
        sessionStorage.setItem(COLLAPSED_KEY, '1');
        setCollapsed(true);
    }

    return (
        <div className="fixed right-4 bottom-4 z-40 md:right-6 md:bottom-6">
            <a
                href={url}
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Gabung Saluran WhatsApp"
                className={`flex items-center gap-3 rounded-full bg-surface p-2 shadow-lg ring-1 ring-line transition hover:shadow-xl ${collapsed ? '' : 'md:pr-5'}`}
            >
                <span className="flex size-11 items-center justify-center rounded-full bg-[#25d366] text-white">
                    <SocialIcon network="whatsapp_channel" className="size-6" />
                </span>
                {!collapsed && <span className="hidden text-sm font-semibold md:inline">Gabung Saluran WhatsApp</span>}
            </a>
            {!collapsed && (
                <button
                    type="button"
                    onClick={collapse}
                    aria-label="Sembunyikan tulisan"
                    className="absolute -top-2 -left-2 hidden size-6 items-center justify-center rounded-full bg-surface text-muted shadow ring-1 ring-line hover:text-ink md:flex"
                >
                    <X className="size-3.5" aria-hidden />
                </button>
            )}
        </div>
    );
}
