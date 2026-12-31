import { Link, usePage } from '@inertiajs/react';
import { ClipboardCheck } from 'lucide-react';
import type { ReactNode } from 'react';
import ContentWithSidebar from '../../Components/layout/ContentWithSidebar';
import PageHeading from '../../Components/ui/PageHeading';
import PublicLayout from '../../Layouts/PublicLayout';
import type { SharedProps } from '@/types';

export default function Registered() {
    const { site } = usePage<SharedProps>().props.layout;

    return (
        <ContentWithSidebar>
            <PageHeading title="Pendaftaran Diterima" />
            <div className="flex gap-4 rounded-lg border border-line bg-surface p-6">
                <ClipboardCheck className="size-6 shrink-0 text-primary" aria-hidden />
                <div className="grid gap-3">
                    <p>Terima kasih telah mendaftar sebagai kontributor. Akun Anda sedang ditinjau oleh redaksi.</p>
                    <p className="text-muted">Setelah disetujui, Anda bisa masuk dengan email dan kata sandi yang tadi didaftarkan, lalu mulai menulis untuk rubrik Opini.</p>
                    <div>
                        <Link href={site.homeUrl} className="inline-flex h-10 items-center rounded-full bg-primary px-5 text-sm font-semibold text-white hover:brightness-95">
                            Kembali ke beranda
                        </Link>
                    </div>
                </div>
            </div>
        </ContentWithSidebar>
    );
}

Registered.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
