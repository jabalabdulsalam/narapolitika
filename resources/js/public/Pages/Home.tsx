import { Head } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

export default function Home() {
    return (
        <PublicLayout>
            <Head title="Beranda" />
            <h1 className="text-2xl font-bold">Beranda</h1>
            <p className="mt-2 text-zinc-600">Halaman publik siap dikembangkan.</p>
        </PublicLayout>
    );
}
