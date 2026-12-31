import { Form } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';
import ContentWithSidebar from '../../Components/layout/ContentWithSidebar';
import PageHeading from '../../Components/ui/PageHeading';
import PublicLayout from '../../Layouts/PublicLayout';

const field = 'h-11 w-full rounded-md border border-line bg-surface px-3 font-normal outline-none focus:border-primary focus:ring-2 focus:ring-primary/15 aria-invalid:border-red-600';
const label = 'grid content-start gap-1.5 text-sm font-semibold';
const hint = 'text-xs font-normal text-muted';

function FieldError({ message }: { message?: string }) {
    return message ? <p className="text-xs font-normal text-red-600">{message}</p> : null;
}

function Group({ title, children }: { title: string; children: ReactNode }) {
    return (
        <fieldset className="grid gap-4">
            <legend className="mb-4 w-full border-b border-line pb-2 text-xs font-bold tracking-wide text-muted uppercase">{title}</legend>
            {children}
        </fieldset>
    );
}

export default function Register({ action, termsUrl }: { action: string; termsUrl: string }) {
    const [agreed, setAgreed] = useState(false);

    return (
        <ContentWithSidebar>
            <PageHeading title="Daftar Kontributor" />
            <p className="max-w-2xl text-muted">
                Punya gagasan untuk dibagikan? Daftar sebagai kontributor untuk mengirim tulisan ke rubrik Opini. Setiap tulisan ditinjau redaksi sebelum tayang.
            </p>

            <section aria-label="Formulir pendaftaran" className="rounded-lg border border-line bg-surface p-5 sm:p-8">
                <Form action={action} method="post" options={{ preserveScroll: 'errors' }} resetOnError={['password', 'password_confirmation']} className="grid gap-8">
                    {({ errors, processing }) => (
                        <>
                            <Group title="Akun">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <label className={label}>
                                        Nama lengkap
                                        <input name="name" required maxLength={100} autoComplete="name" className={field} aria-invalid={!!errors.name} />
                                        <FieldError message={errors.name} />
                                    </label>
                                    <label className={label}>
                                        Username
                                        <input name="username" required maxLength={50} pattern="[A-Za-z0-9._\-]+" autoComplete="username" className={field} aria-invalid={!!errors.username} />
                                        <span className={hint}>Huruf, angka, titik, garis bawah, atau tanda hubung. Dipakai di alamat profil Anda.</span>
                                        <FieldError message={errors.username} />
                                    </label>
                                </div>
                                <label className={label}>
                                    Email
                                    <input name="email" type="email" required maxLength={255} autoComplete="email" className={field} aria-invalid={!!errors.email} />
                                    <span className={hint}>Tautan verifikasi akan dikirim ke alamat ini.</span>
                                    <FieldError message={errors.email} />
                                </label>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <label className={label}>
                                        Kata sandi
                                        <input name="password" type="password" required minLength={8} autoComplete="new-password" className={field} aria-invalid={!!errors.password} />
                                        <span className={hint}>Minimal 8 karakter.</span>
                                        <FieldError message={errors.password} />
                                    </label>
                                    <label className={label}>
                                        Ulangi kata sandi
                                        <input name="password_confirmation" type="password" required autoComplete="new-password" className={field} />
                                    </label>
                                </div>
                            </Group>

                            <Group title="Profil penulis">
                                <label className={label}>
                                    Bio singkat
                                    <textarea name="bio" required maxLength={500} rows={4} className={`${field} h-auto resize-y py-2`} aria-invalid={!!errors.bio} />
                                    <span className={hint}>Ditampilkan di halaman profil Anda. Maksimal 500 karakter.</span>
                                    <FieldError message={errors.bio} />
                                </label>
                            </Group>

                            {/* Honeypot: hidden from people, often filled by bots. */}
                            <div aria-hidden className="absolute -left-[9999px]">
                                <label>
                                    Situs web
                                    <input name="website" tabIndex={-1} autoComplete="off" />
                                </label>
                            </div>

                            <div className="grid gap-4 border-t border-line pt-6 sm:flex sm:items-center sm:justify-between">
                                <div className="grid gap-1">
                                    <label className="flex items-start gap-2 text-sm">
                                        <input
                                            name="terms"
                                            type="checkbox"
                                            value="1"
                                            required
                                            checked={agreed}
                                            onChange={(event) => setAgreed(event.target.checked)}
                                            className="checkbox mt-0.5"
                                            aria-invalid={!!errors.terms}
                                        />
                                        <span>
                                            Saya setuju dengan{' '}
                                            <a href={termsUrl} target="_blank" rel="noopener" className="text-primary underline underline-offset-2">
                                                ketentuan kiriman tulisan
                                            </a>
                                            .
                                        </span>
                                    </label>
                                    <FieldError message={errors.terms} />
                                </div>
                                <button
                                    type="submit"
                                    disabled={!agreed || processing}
                                    title={agreed ? undefined : 'Centang persetujuan ketentuan terlebih dahulu'}
                                    className="h-11 shrink-0 rounded-full bg-primary px-8 font-semibold text-white hover:brightness-95 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {processing ? 'Mendaftar…' : 'Daftar sebagai kontributor'}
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
