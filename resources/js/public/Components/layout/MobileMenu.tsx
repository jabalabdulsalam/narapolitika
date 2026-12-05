import { X } from 'lucide-react';
import { useEffect } from 'react';
import SmartLink from '@/Components/ui/SmartLink';
import SocialLinks from '@/Components/ui/SocialLinks';
import type { MenuItem, Site } from '@/types';
import SearchForm from './SearchForm';

interface Props {
    open: boolean;
    onClose: () => void;
    site: Site;
    main: MenuItem[];
    secondary: MenuItem[];
}

export default function MobileMenu({ open, onClose, site, main, secondary }: Props) {
    useEffect(() => {
        if (!open) {
            return;
        }

        const onKeyDown = (event: KeyboardEvent) => event.key === 'Escape' && onClose();
        document.addEventListener('keydown', onKeyDown);
        document.body.style.overflow = 'hidden';

        return () => {
            document.removeEventListener('keydown', onKeyDown);
            document.body.style.overflow = '';
        };
    }, [open, onClose]);

    if (!open) {
        return null;
    }

    const linkClass = 'block rounded-md px-3 py-2 font-medium hover:bg-page hover:text-primary';

    return (
        <div className="fixed inset-0 z-50 md:hidden" role="dialog" aria-modal="true" aria-label="Menu">
            <div className="absolute inset-0 bg-black/50" onClick={onClose} aria-hidden />
            <div className="absolute inset-y-0 left-0 flex w-80 max-w-[85vw] flex-col gap-4 overflow-y-auto bg-white p-4 shadow-xl">
                <div className="flex items-center justify-between">
                    <span className="font-bold">{site.name}</span>
                    <button type="button" onClick={onClose} className="rounded-md p-2 hover:bg-page" aria-label="Tutup menu">
                        <X className="size-5" aria-hidden />
                    </button>
                </div>
                <SearchForm action={site.searchUrl} id="mobile-search" onSubmitted={onClose} />
                <nav aria-label="Navigasi utama">
                    <ul className="grid gap-0.5">
                        {main.map((item) => (
                            <li key={item.url + item.label}>
                                <SmartLink href={item.url} external={item.external} className={linkClass} onClick={onClose}>
                                    {item.label}
                                </SmartLink>
                                {item.children.length > 0 && (
                                    <ul className="ml-3 border-l border-line pl-2">
                                        {item.children.map((child) => (
                                            <li key={child.url + child.label}>
                                                <SmartLink href={child.url} external={child.external} className={`${linkClass} text-sm`} onClick={onClose}>
                                                    {child.label}
                                                </SmartLink>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </li>
                        ))}
                    </ul>
                </nav>
                {secondary.length > 0 && (
                    <ul className="grid gap-0.5 border-t border-line pt-3 text-sm text-muted">
                        {secondary.map((item) => (
                            <li key={item.url + item.label}>
                                <SmartLink href={item.url} external={item.external} className={linkClass} onClick={onClose}>
                                    {item.label}
                                </SmartLink>
                            </li>
                        ))}
                    </ul>
                )}
                <div className="mt-auto border-t border-line pt-3 text-muted">
                    <SocialLinks site={site} itemClassName="size-9 bg-page hover:text-primary" />
                </div>
            </div>
        </div>
    );
}
