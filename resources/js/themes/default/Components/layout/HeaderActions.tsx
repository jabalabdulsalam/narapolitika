import { usePage } from '@inertiajs/react';
import { Check, ChevronDown, Crown, Globe, LayoutDashboard, Moon, Sun, User } from 'lucide-react';
import { useEffect, useRef, useState, type ReactNode } from 'react';
import SocialIcon, { type SocialNetwork } from '../ui/SocialIcon';
import type { SharedProps, Site } from '@/types';

function Dropdown({ button, buttonClass, label, children }: { button: ReactNode; buttonClass: string; label: string; children: ReactNode }) {
    const [open, setOpen] = useState(false);
    const root = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        const close = (event: MouseEvent | KeyboardEvent) => {
            if (event instanceof KeyboardEvent ? event.key === 'Escape' : !root.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', close);
        document.addEventListener('keydown', close);

        return () => {
            document.removeEventListener('mousedown', close);
            document.removeEventListener('keydown', close);
        };
    }, [open]);

    return (
        <div ref={root} className="relative">
            <button type="button" onClick={() => setOpen((value) => !value)} className={buttonClass} aria-expanded={open} aria-haspopup="true" aria-label={label}>
                {button}
            </button>
            {open && <div className="absolute top-full right-0 z-50 mt-2 min-w-56 rounded-lg border border-line bg-surface p-1.5 shadow-lg">{children}</div>}
        </div>
    );
}

const menuItemClass = 'flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm hover:bg-soft hover:text-primary';

/**
 * Indonesian is the source language; English opens the current page through Google Translate.
 */
export function LanguageMenu() {
    function translate() {
        window.location.href = `https://translate.google.com/translate?sl=id&tl=en&u=${encodeURIComponent(window.location.href)}`;
    }

    return (
        <Dropdown label="Ganti bahasa" buttonClass="flex items-center gap-1.5 rounded-full px-2.5 py-2 text-sm font-semibold hover:bg-soft" button={<><Globe className="size-5" aria-hidden />ID<ChevronDown className="size-4 text-muted" aria-hidden /></>}>
            <span className={`${menuItemClass} justify-between font-semibold text-primary hover:bg-transparent`}>
                Bahasa Indonesia
                <Check className="size-4" aria-hidden />
            </span>
            <button type="button" onClick={translate} className={menuItemClass}>
                English
            </button>
        </Dropdown>
    );
}

/**
 * Shares the "theme" localStorage key with the dashboard, so both follow the same choice.
 */
export function ThemeToggle({ className = '' }: { className?: string }) {
    const [dark, setDark] = useState(false);

    useEffect(() => setDark(document.documentElement.classList.contains('dark')), []);

    function toggle() {
        const next = !dark;
        document.documentElement.classList.toggle('dark', next);
        localStorage.setItem('theme', next ? 'dark' : 'light');
        setDark(next);
    }

    return (
        <button type="button" onClick={toggle} className={`rounded-full p-2 hover:bg-soft ${className}`} aria-label={dark ? 'Mode terang' : 'Mode gelap'} aria-pressed={dark}>
            {dark ? <Sun className="size-5" aria-hidden /> : <Moon className="size-5" aria-hidden />}
        </button>
    );
}

export function subscribeChannels(site: Site): { network: SocialNetwork; label: string; url: string }[] {
    const channels: { network: SocialNetwork; label: string; url: string | null | undefined }[] = [
        { network: 'whatsapp_channel', label: 'Saluran WhatsApp', url: site.socials.whatsapp_channel },
        { network: 'google_news', label: 'Google News', url: site.socials.google_news },
        { network: 'youtube', label: 'YouTube', url: site.socials.youtube },
        { network: 'rss', label: 'RSS Feed', url: site.feedUrl },
    ];

    return channels.filter((channel): channel is { network: SocialNetwork; label: string; url: string } => Boolean(channel.url));
}

export function SubscribeMenu({ site }: { site: Site }) {
    return (
        <Dropdown
            label="Langganan berita"
            buttonClass="flex items-center gap-2 rounded-full bg-primary px-4 py-2 text-sm font-semibold text-white hover:opacity-90"
            button={<><Crown className="size-4" aria-hidden />Langganan</>}
        >
            <p className="px-3 pt-1.5 pb-2 text-xs text-muted">Dapatkan berita terbaru {site.name} lewat:</p>
            {subscribeChannels(site).map((channel) => (
                <a key={channel.network} href={channel.url} target="_blank" rel="noopener noreferrer" className={menuItemClass}>
                    <SocialIcon network={channel.network} className="size-4" />
                    {channel.label}
                </a>
            ))}
        </Dropdown>
    );
}

/**
 * The dashboard sends guests to the login page and signed-in users straight in. It is not an Inertia page, so this is a plain link.
 */
export function LoginButton({ site, className = '' }: { site: Site; className?: string }) {
    const { authenticated } = usePage<SharedProps>().props;
    const Icon = authenticated ? LayoutDashboard : User;

    return (
        <a href={site.dashboardUrl} className={`flex items-center gap-2 rounded-full border border-line px-4 py-2 text-sm font-semibold hover:border-primary hover:text-primary ${className}`}>
            <Icon className="size-4" aria-hidden />
            {authenticated ? 'Dasbor' : 'Masuk'}
        </a>
    );
}
