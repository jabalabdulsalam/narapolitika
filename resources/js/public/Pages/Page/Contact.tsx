import { Form, Head, usePage } from '@inertiajs/react';
import { CircleCheck, Mail, MapPin, Phone } from 'lucide-react';
import type { ReactNode } from 'react';
import ContentWithSidebar from '@/Components/layout/ContentWithSidebar';
import PageHeading from '@/Components/ui/PageHeading';
import PublicLayout from '@/Layouts/PublicLayout';
import type { PageContent, SharedProps } from '@/types';

const field = 'h-11 w-full rounded-md border border-line bg-white px-3 outline-none focus:border-primary';

function FieldError({ message }: { message?: string }) {
    return message ? <p className="text-sm text-red-600">{message}</p> : null;
}

export default function Contact({ page, action }: { page: PageContent | null; action: string }) {
    const inertiaPage = usePage<SharedProps>();
    const { contact } = inertiaPage.props.layout.site;
    const success = (inertiaPage.flash as { success?: string }).success;

    return (
        <>
            <Head title={page?.title ?? 'Kontak'} />
            <ContentWithSidebar>
                <PageHeading title={page?.title ?? 'Kontak'} />
                {page?.content && <div className="page-body" dangerouslySetInnerHTML={{ __html: page.content }} />}

                <ul className="grid gap-3 rounded-lg bg-white p-6 text-sm sm:grid-cols-2">
                    {contact.address && (
                        <li className="flex gap-2 sm:col-span-2">
                            <MapPin className="size-4 shrink-0 text-primary" aria-hidden />
                            <span className="whitespace-pre-line">{contact.address}</span>
                        </li>
                    )}
                    {contact.editorial_email && (
                        <li className="flex gap-2">
                            <Mail className="size-4 shrink-0 text-primary" aria-hidden />
                            <span>
                                Redaksi: <a href={`mailto:${contact.editorial_email}`} className="hover:text-primary">{contact.editorial_email}</a>
                            </span>
                        </li>
                    )}
                    {contact.editorial_phone && (
                        <li className="flex gap-2">
                            <Phone className="size-4 shrink-0 text-primary" aria-hidden />
                            <span>Redaksi: {contact.editorial_phone}</span>
                        </li>
                    )}
                    {contact.marketing_email && (
                        <li className="flex gap-2">
                            <Mail className="size-4 shrink-0 text-primary" aria-hidden />
                            <span>
                                Marketing: <a href={`mailto:${contact.marketing_email}`} className="hover:text-primary">{contact.marketing_email}</a>
                            </span>
                        </li>
                    )}
                    {contact.marketing_phone && (
                        <li className="flex gap-2">
                            <Phone className="size-4 shrink-0 text-primary" aria-hidden />
                            <span>Marketing: {contact.marketing_phone}</span>
                        </li>
                    )}
                </ul>

                <section aria-labelledby="contact-form" className="grid gap-4 rounded-lg bg-white p-6">
                    <h2 id="contact-form" className="text-xl font-bold">
                        Kirim pesan
                    </h2>
                    {success && (
                        <p role="status" className="flex items-center gap-2 rounded-md bg-green-50 p-3 text-sm text-green-800">
                            <CircleCheck className="size-4" aria-hidden />
                            {success}
                        </p>
                    )}
                    <Form action={action} method="post" resetOnSuccess options={{ preserveScroll: true }} className="grid gap-4">
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <label className="grid gap-1.5 text-sm font-medium">
                                        Nama
                                        <input name="name" required maxLength={100} autoComplete="name" className={field} aria-invalid={!!errors.name} />
                                        <FieldError message={errors.name} />
                                    </label>
                                    <label className="grid gap-1.5 text-sm font-medium">
                                        Email
                                        <input name="email" type="email" required maxLength={255} autoComplete="email" className={field} aria-invalid={!!errors.email} />
                                        <FieldError message={errors.email} />
                                    </label>
                                </div>
                                <label className="grid gap-1.5 text-sm font-medium">
                                    Subjek
                                    <input name="subject" required maxLength={150} className={field} aria-invalid={!!errors.subject} />
                                    <FieldError message={errors.subject} />
                                </label>
                                <label className="grid gap-1.5 text-sm font-medium">
                                    Pesan
                                    <textarea name="message" required maxLength={5000} rows={6} className={`${field} h-auto py-2`} aria-invalid={!!errors.message} />
                                    <FieldError message={errors.message} />
                                </label>
                                {/* Honeypot: hidden from people, often filled by bots. */}
                                <div aria-hidden className="absolute -left-[9999px]">
                                    <label>
                                        Situs web
                                        <input name="website" tabIndex={-1} autoComplete="off" />
                                    </label>
                                </div>
                                <div>
                                    <button type="submit" disabled={processing} className="h-11 rounded-md bg-primary px-6 font-semibold text-white hover:opacity-90 disabled:opacity-60">
                                        {processing ? 'Mengirim…' : 'Kirim pesan'}
                                    </button>
                                </div>
                            </>
                        )}
                    </Form>
                </section>
            </ContentWithSidebar>
        </>
    );
}

Contact.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
