import { CircleCheck } from 'lucide-react';
import type { ReactNode } from 'react';
import ContentWithSidebar from '../../Components/layout/ContentWithSidebar';
import PageHeading from '../../Components/ui/PageHeading';
import PublicLayout from '../../Layouts/PublicLayout';

export default function Verified() {
    return (
        <ContentWithSidebar>
            <PageHeading title="Email Terverifikasi" />
            <div className="flex gap-3 rounded-lg bg-surface p-6">
                <CircleCheck className="size-6 shrink-0 text-green-600" aria-hidden />
                <p>Email terverifikasi, menunggu persetujuan admin. Kami akan mengabari Anda lewat email begitu akun disetujui.</p>
            </div>
        </ContentWithSidebar>
    );
}

Verified.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
