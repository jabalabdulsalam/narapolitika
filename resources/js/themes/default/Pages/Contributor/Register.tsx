import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import ContentWithSidebar from '../../Components/layout/ContentWithSidebar';
import PageHeading from '../../Components/ui/PageHeading';
import PublicLayout from '../../Layouts/PublicLayout';

const field = 'h-11 w-full rounded-md border border-line bg-surface px-3 outline-none focus:border-primary';

function FieldError({ message }: { message?: string }) {
    return message ? <p className="text-sm text-red-600">{message}</p> : null;
}

export default function Register({ action, termsUrl }: { action: string; termsUrl: string }) {
    return (
        <ContentWithSidebar>
            <PageHeading title="Daftar Kontributor" />
            <p className="text-gray-700">
                Punya gagasan untuk dibagikan? Daftar sebagai kontributor untuk mengirim tulisan ke rubrik Opini. Setiap tulisan ditinjau redaksi sebelum tayang.
            </p>

            <section aria-label="Formulir pendaftaran" className="grid gap-4 rounded-lg bg-surface p-6">
                <Form action={action} method="post" options={{ preserveScroll: true }} resetOnError={['password', 'password_confirmation']} className="grid gap-4">
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <label className="grid gap-1.5 text-sm font-medium">
                                    Nama lengkap
                                    <input name="name" required maxLength={100} autoComplete="name" className={field} aria-invalid={!!errors.name} />
                                    <FieldError message={errors.name} />
                                </label>
                                <label className="grid gap-1.5 text-sm font-medium">
                                    Username
                                    <input name="username" required maxLength={50} pattern="[A-Za-z0-9._\-]+" autoComplete="username" className={field} aria-invalid={!!errors.username} />
                                    <span className="text-xs font-normal text-gray-500">Huruf, angka, titik, garis bawah, atau tanda hubung. Dipakai di alamat profil Anda.</span>
                                    <FieldError message={errors.username} />
                                </label>
                            </div>
                            <label className="grid gap-1.5 text-sm font-medium">
                                Email
                                <input name="email" type="email" required maxLength={255} autoComplete="email" className={field} aria-invalid={!!errors.email} />
                                <FieldError message={errors.email} />
                            </label>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <label className="grid gap-1.5 text-sm font-medium">
                                    Kata sandi
                                    <input name="password" type="password" required autoComplete="new-password" className={field} aria-invalid={!!errors.password} />
                                    <FieldError message={errors.password} />
                                </label>
                                <label className="grid gap-1.5 text-sm font-medium">
                                    Ulangi kata sandi
                                    <input name="password_confirmation" type="password" required autoComplete="new-password" className={field} />
                                </label>
                            </div>
                            <label className="grid gap-1.5 text-sm font-medium">
                                Bio singkat
                                <textarea name="bio" required maxLength={500} rows={4} className={`${field} h-auto py-2`} aria-invalid={!!errors.bio} />
                                <span className="text-xs font-normal text-gray-500">Ditampilkan di halaman profil Anda. Maksimal 500 karakter.</span>
                                <FieldError message={errors.bio} />
                            </label>
                            <label className="flex items-start gap-2 text-sm">
                                <input name="terms" type="checkbox" value="1" required className="checkbox mt-0.5" aria-invalid={!!errors.terms} />
                                <span>
                                    Saya setuju dengan{' '}
                                    <a href={termsUrl} target="_blank" rel="noopener" className="text-primary underline underline-offset-2">
                                        ketentuan kiriman tulisan
                                    </a>
                                    .
                                </span>
                            </label>
                            <FieldError message={errors.terms} />
                            {/* Honeypot: hidden from people, often filled by bots. */}
                            <div aria-hidden className="absolute -left-[9999px]">
                                <label>
                                    Situs web
                                    <input name="website" tabIndex={-1} autoComplete="off" />
                                </label>
                            </div>
                            <div>
                                <button type="submit" disabled={processing} className="h-11 rounded-md bg-primary px-6 font-semibold text-white hover:opacity-90 disabled:opacity-60">
                                    {processing ? 'Mendaftar…' : 'Daftar'}
                                </button>
                            </div>
                        </>
                    )}
                </Form>
            </section>
        </ContentWithSidebar>
    );
}

Register.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
