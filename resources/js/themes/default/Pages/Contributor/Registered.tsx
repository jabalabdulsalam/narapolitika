import { Form, usePage } from '@inertiajs/react';
import { CircleCheck, MailCheck } from 'lucide-react';
import type { ReactNode } from 'react';
import ContentWithSidebar from '../../Components/layout/ContentWithSidebar';
import PageHeading from '../../Components/ui/PageHeading';
import PublicLayout from '../../Layouts/PublicLayout';

const field = 'h-11 w-full rounded-md border border-line bg-surface px-3 outline-none focus:border-primary';

export default function Registered({ action }: { action: string }) {
    const success = (usePage().flash as { success?: string }).success;

    return (
        <ContentWithSidebar>
            <PageHeading title="Cek Email Anda" />
            <div className="flex gap-3 rounded-lg bg-surface p-6">
                <MailCheck className="size-6 shrink-0 text-primary" aria-hidden />
                <p>Cek email untuk verifikasi. Setelah itu akun ditinjau admin. Kami akan mengabari Anda lewat email begitu akun disetujui.</p>
            </div>

            <section aria-labelledby="resend-heading" className="grid gap-4 rounded-lg bg-surface p-6">
                <h2 id="resend-heading" className="text-lg font-bold">
                    Belum menerima email?
                </h2>
                {success && (
                    <p role="status" className="flex items-center gap-2 rounded-md bg-green-50 p-3 text-sm text-green-800">
                        <CircleCheck className="size-4" aria-hidden />
                        {success}
                    </p>
                )}
                <Form action={action} method="post" resetOnSuccess options={{ preserveScroll: true }} className="flex flex-wrap items-end gap-3">
                    {({ errors, processing }) => (
                        <>
                            <label className="grid flex-1 gap-1.5 text-sm font-medium">
                                Email pendaftaran
                                <input name="email" type="email" required maxLength={255} autoComplete="email" className={field} aria-invalid={!!errors.email} />
                                {errors.email && <p className="text-sm text-red-600">{errors.email}</p>}
                            </label>
                            <button type="submit" disabled={processing} className="h-11 rounded-md bg-primary px-6 font-semibold text-white hover:opacity-90 disabled:opacity-60">
                                {processing ? 'Mengirim…' : 'Kirim ulang tautan'}
                            </button>
                        </>
                    )}
                </Form>
            </section>
        </ContentWithSidebar>
    );
}

Registered.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
