import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ArticleListItem from '@/Components/article/ArticleListItem';
import SearchForm from '@/Components/layout/SearchForm';
import SectionTitle from '@/Components/ui/SectionTitle';
import PublicLayout from '@/Layouts/PublicLayout';
import type { ArticleCard, SharedProps } from '@/types';

const messages: Record<number, { title: string; description: string }> = {
    403: { title: 'Akses ditolak', description: 'Anda tidak memiliki izin untuk membuka halaman ini.' },
    404: { title: 'Halaman tidak ditemukan', description: 'Halaman yang Anda cari mungkin sudah dipindahkan atau tidak pernah ada.' },
    500: { title: 'Terjadi kesalahan', description: 'Server sedang mengalami gangguan. Silakan coba beberapa saat lagi.' },
    503: { title: 'Sedang dalam perawatan', description: 'Situs sedang diperbarui. Silakan kembali beberapa saat lagi.' },
};

export default function Error({ status, latest }: { status: number; latest: ArticleCard[] }) {
    const { layout } = usePage<SharedProps>().props;
    const message = messages[status] ?? messages[500];

    return (
        <>
            <Head title={message.title} />
            <div className="mx-auto grid max-w-3xl gap-10 py-6">
                <section className="grid justify-items-center gap-4 text-center">
                    <p className="text-6xl font-extrabold text-primary">{status}</p>
                    <h1 className="text-2xl font-bold">{message.title}</h1>
                    <p className="text-muted">{message.description}</p>
                    <div className="w-full max-w-md">
                        <SearchForm action={layout.site.searchUrl} id="error-search" />
                    </div>
                </section>
                {latest.length > 0 && (
                    <section aria-labelledby="error-latest">
                        <SectionTitle>
                            <span id="error-latest">Berita Terbaru</span>
                        </SectionTitle>
                        <ul className="grid gap-4 sm:grid-cols-2">
                            {latest.map((article) => (
                                <li key={article.id} className="rounded-lg bg-white p-3">
                                    <ArticleListItem article={article} size="sm" />
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

Error.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
