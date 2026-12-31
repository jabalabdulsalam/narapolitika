import { Link } from '@inertiajs/react';
import { ArrowRight, PenLine } from 'lucide-react';

/**
 * Call to action inviting readers to register as contributors.
 */
export default function ContributorWidget({ url, siteName }: { url: string; siteName: string }) {
    return (
        <section aria-labelledby="contributor-widget" className="rounded-lg bg-primary bg-gradient-to-br from-white/10 to-black/25 p-5 text-white">
            <span className="inline-flex size-10 items-center justify-center rounded-full bg-white/15" aria-hidden>
                <PenLine className="size-5" />
            </span>
            <h2 id="contributor-widget" className="mt-3 text-lg font-bold">
                Jadi Kontributor
            </h2>
            <p className="mt-1 text-sm text-white/85">Punya gagasan atau opini? Daftar sebagai kontributor dan kirim tulisanmu ke rubrik Opini {siteName}.</p>
            <Link href={url} className="mt-4 inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-semibold text-primary hover:bg-white/90">
                Daftar sekarang
                <ArrowRight className="size-4" aria-hidden />
            </Link>
        </section>
    );
}
