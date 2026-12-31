<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the contributor submission terms as an editable CMS page, linked from the contributor sign-up form.
 */
return new class extends Migration
{
    private const SLUG = 'ketentuan-kiriman-tulisan';

    public function up(): void
    {
        if (DB::table('pages')->where('slug', self::SLUG)->exists()) {
            return;
        }

        DB::table('pages')->insert([
            'title' => 'Ketentuan Kiriman Tulisan',
            'slug' => self::SLUG,
            'template' => 'default',
            'is_published' => true,
            'meta_title' => 'Ketentuan Kiriman Tulisan Opini',
            'meta_description' => 'Syarat dan ketentuan bagi kontributor yang mengirim tulisan opini: keaslian, format, penyuntingan, hak publikasi, dan tanggung jawab isi.',
            'content' => <<<'HTML'
<p>Rubrik Opini terbuka bagi siapa saja yang ingin berbagi gagasan, analisis, dan pandangan tentang politik, pemerintahan, hukum, dan persoalan publik. Dengan mendaftar sebagai kontributor dan mengirim tulisan, Anda dianggap telah membaca dan menyetujui ketentuan berikut.</p>

<h2>1. Keaslian tulisan</h2>
<ul>
<li>Tulisan merupakan karya asli penulis, bukan hasil plagiasi, dan tidak melanggar hak cipta pihak lain.</li>
<li>Tulisan belum pernah dimuat dan tidak sedang dikirim ke media lain, baik cetak maupun daring, termasuk blog pribadi.</li>
<li>Kutipan, data, dan pendapat pihak lain wajib mencantumkan sumbernya dengan jelas.</li>
<li>Tulisan yang seluruhnya atau sebagian besar dihasilkan oleh kecerdasan buatan tanpa olahan penulis tidak akan dimuat.</li>
</ul>

<h2>2. Isi tulisan</h2>
<ul>
<li>Tulisan membahas isu yang relevan dan aktual, disertai argumen yang jelas dan dapat dipertanggungjawabkan.</li>
<li>Tulisan tidak mengandung ujaran kebencian, unsur SARA, pornografi, kekerasan, hasutan, fitnah, maupun informasi bohong.</li>
<li>Tulisan tidak menyerang pribadi seseorang dan tidak memuat tuduhan tanpa dasar.</li>
<li>Tulisan bukan materi promosi, iklan terselubung, atau kampanye untuk kepentingan politik praktis tertentu.</li>
</ul>

<h2>3. Format tulisan</h2>
<ul>
<li>Panjang tulisan sekitar 700–1.500 kata, ditulis dalam bahasa Indonesia yang baik dan mudah dipahami.</li>
<li>Sertakan judul yang mencerminkan isi tulisan.</li>
<li>Foto pendukung, bila ada, harus milik penulis atau berlisensi bebas, dengan keterangan dan sumber yang jelas.</li>
<li>Lengkapi profil kontributor dengan nama asli, foto, dan bio singkat yang menjelaskan latar belakang penulis.</li>
</ul>

<h2>4. Proses peninjauan dan penyuntingan</h2>
<ul>
<li>Setiap tulisan ditinjau redaksi sebelum tayang. Redaksi berhak menerima atau menolak tulisan tanpa wajib menyertakan alasan.</li>
<li>Redaksi berhak menyunting judul, isi, dan panjang tulisan tanpa mengubah substansi gagasan penulis.</li>
<li>Tulisan yang belum ditayangkan dalam 14 hari sejak dikirim dapat dianggap tidak dimuat.</li>
</ul>

<h2>5. Tanggung jawab isi</h2>
<ul>
<li>Isi tulisan sepenuhnya menjadi tanggung jawab penulis dan tidak mencerminkan sikap redaksi.</li>
<li>Pihak yang merasa dirugikan oleh sebuah tulisan dapat menggunakan hak jawab atau hak koreksi sesuai Undang-Undang Nomor 40 Tahun 1999 tentang Pers dan Pedoman Pemberitaan Media Siber.</li>
<li>Redaksi berhak menurunkan, mengoreksi, atau menyunting ulang tulisan yang terbukti melanggar ketentuan ini, kode etik, atau peraturan perundang-undangan.</li>
</ul>

<h2>6. Hak publikasi</h2>
<ul>
<li>Hak cipta tetap milik penulis. Dengan mengirim tulisan, penulis memberikan izin kepada redaksi untuk menayangkan, mengarsipkan, dan menyebarluaskan tulisan melalui situs, e-tabloid, dan akun media sosial resmi.</li>
<li>Tulisan yang telah tayang boleh dimuat ulang oleh penulis di tempat lain dengan mencantumkan tautan ke tulisan asli.</li>
<li>Honorarium, bila ada, diinformasikan secara terpisah oleh redaksi.</li>
</ul>

<h2>7. Akun kontributor</h2>
<ul>
<li>Setiap kontributor wajib menggunakan identitas asli dan alamat email yang aktif.</li>
<li>Kontributor bertanggung jawab menjaga kerahasiaan kata sandi akunnya.</li>
<li>Redaksi berhak menonaktifkan akun yang berulang kali melanggar ketentuan ini.</li>
</ul>

<h2>8. Perubahan ketentuan</h2>
<p>Redaksi dapat memperbarui ketentuan ini sewaktu-waktu. Ketentuan terbaru berlaku sejak dimuat di halaman ini.</p>

<p>Pertanyaan seputar kiriman tulisan dapat disampaikan melalui halaman <a href="/kontak">Kontak</a>.</p>
HTML,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', self::SLUG)->delete();
    }
};
