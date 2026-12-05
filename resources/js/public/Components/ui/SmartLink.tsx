import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

interface Props {
    href: string;
    external?: boolean;
    className?: string;
    children: ReactNode;
    onClick?: () => void;
}

const nonInertiaPaths = /\/(feed|sitemap\.xml|news-sitemap\.xml|robots\.txt)$/;

/**
 * Inertia link for internal pages; plain anchor for external sites and XML/text endpoints.
 */
export default function SmartLink({ href, external = false, className, children, onClick }: Props) {
    if (external) {
        return (
            <a href={href} target="_blank" rel="noopener noreferrer" className={className} onClick={onClick}>
                {children}
            </a>
        );
    }

    if (nonInertiaPaths.test(href)) {
        return (
            <a href={href} className={className} onClick={onClick}>
                {children}
            </a>
        );
    }

    return (
        <Link href={href} className={className} onClick={onClick}>
            {children}
        </Link>
    );
}
