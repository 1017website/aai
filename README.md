# AAI Officium Nobile

Website Laravel untuk Asosiasi Advokat Indonesia. Tampilan publik menggunakan template PHP AAI yang dipindahkan ke Blade. CSS, gambar dan font disajikan langsung dari public/aai. Composer diperlukan untuk Laravel. Aset frontend tidak memerlukan build Node.js.

## Menjalankan lokal

1. Gunakan PHP 8.2 atau 8.3 dengan ekstensi PDO MySQL, fileinfo, mbstring, dan ekstensi yang diperlukan PhpSpreadsheet untuk ekspor Excel (termasuk ZIP dan GD). Jalankan composer install, lalu salin .env.example ke .env.
2. Buat satu database MySQL atau MariaDB di hosting lalu isi DB_* di .env. Ekspor dan impor database aai_portal lengkap agar tabel portal, akun, pengaturan CMS, data anggota lama dan PPA ikut terbawa. Tabel warisan di dalamnya bernama aaion_all_fields, city_code, ppa, dan ppa_all_fields.
3. Untuk pemasangan baru, buat APP_KEY dengan php artisan key:generate. Jalankan php artisan migrate untuk menerapkan migrasi yang belum berjalan. Pada database kosong, siapkan juga tabel warisan dari ekspor data sebelum memakai portal.
4. Unggah folder arsip member ke storage/app/private/member dan pertahankan subfolder ID anggota. Variabel AAI_LEGACY_PHOTOS dapat dibiarkan kosong untuk menggunakan lokasi itu, atau diisi untuk menunjuk direktori privat lainnya. Unggahan portal disimpan di storage/app/private/members.
5. Jalankan php artisan serve dan buka alamat yang ditampilkan. Sesuaikan APP_URL dengan alamat portal. Untuk menguji unggahan penuh, atur upload_max_filesize setidaknya 8M dan post_max_size setidaknya 40M pada PHP yang menjalankan web.
6. Buat akun petugas pertama dengan php artisan aai:staff. Aplikasi meminta nama, email, dan kata sandi. Gunakan /portal untuk masuk.

## Alur operasional

- Anggota baru mengonfirmasi email, menunggu peninjauan awal, melengkapi profil dan berkas, lalu mengajukan kartu tanpa biaya. Profil memuat dua nama DPC. Berkas profil mencakup KTP, foto, ijazah Sarjana Hukum, ijazah pendidikan terakhir, dan BAS (Berita Acara Sumpah) terbaru dalam format PDF. Berkas yang sudah tersimpan dapat digunakan kembali. Rujukan kota berasal dari city_code.
- Anggota lama meminta aktivasi dengan NIA. Tautan bertanda tangan dikirim ke email lama yang tercatat. Nomor yang ambigu dan data tanpa NIA atau email yang sesuai perlu diperiksa sekretariat. Profil peserta PPA tidak digunakan untuk membuat akun anggota.
- Petugas mengelola persetujuan awal, permintaan revisi, pemeriksaan iuran, penerbitan kartu, dan publikasi.
- Isi nominal dan instruksi transfer iuran perpanjangan melalui Sekretariat → CMS Situs → Pembayaran. Anggota terverifikasi dapat mengirim bukti transfer untuk diperiksa sekretariat.
- QR pada kartu Laravel langsung membuka hasil verifikasi status kartu. Nama tampil jika anggota mengizinkannya. Pencarian manual dengan NIA lengkap tetap mengikuti pilihan privasi anggota dan arsip lama. Direktori nama dan kota tersedia setelah masuk sebagai anggota terverifikasi atau petugas.
- Sekretariat → Anggota → Sebaran & ekspor menyediakan rekap kota/kabupaten dan unduhan Excel (.xlsx) seluruh anggota atau satu wilayah. Data portal dan arsip yang terhubung dihitung sekali. Kode kota arsip diterjemahkan menggunakan city_code.
- Foto profil lama dibaca berdasarkan ID anggota dan nama foto pada arsip. Portal menayangkan foto secara privat. Dokumen dalam folder warisan tetap disimpan di arsip sumber.

### Masa berlaku dan cetak kartu

1. Buka **Sekretariat → Pengajuan** dan pilih pengajuan yang menunggu verifikasi akhir.
2. Pada bagian **Verifikasi akhir**, isi **NIA resmi** dan **Berlaku sejak**. Tanggal mulai dapat diisi dengan hari ini atau tanggal sebelumnya.
3. Isi **Berlaku sampai** untuk menentukan tanggal akhir sendiri atau kosongkan untuk memakai durasi bawaan lima tahun. Jika tanggal mulai adalah 18 September 2026 dan tanggal akhir dikosongkan, sistem menyimpan 18 September 2031 sebagai tanggal akhir.
4. Pilih **Terbitkan kartu**. Tanggal yang dicetak diambil dari data masing-masing anggota. Kartu menampilkan jumlah tahun bila kedua tanggal membentuk masa berlaku dalam hitungan tahun penuh.

- Untuk melengkapi tanggal mulai kartu yang sudah terbit, buka detail akun portal melalui **Sekretariat → Anggota**. Isi **Berlaku sejak** di bagian **Tanggal mulai kartu**, lalu pilih **Simpan tanggal mulai**. Jika tanggal mulai belum tercatat, kartu menampilkan tanggal akhir yang tersimpan.
- Untuk perpanjangan yang diproses di luar portal, buka detail anggota terverifikasi dan isi **Perpanjang masa berlaku**. Kartu dan hasil pemindaian QR memakai tanggal akhir terbaru. Perubahan tanggal perpanjangan dan ID petugas dicatat di log aplikasi.
- Anggota membuka kartu melalui **Keanggotaan saya → Lihat kartu**. Petugas sekretariat memilih **Lihat dan cetak kartu → Cetak kartu** untuk mencetak atau menyimpan PDF melalui dialog cetak browser.

## CMS Situs

Masuk sebagai sekretariat lalu pilih CMS Situs. Tab Halaman mengatur isi sembilan halaman publik, termasuk kontak bersama dan informasi angkatan PPA. Tab Menu navigasi mengatur nama, urutan, dan keterlihatan menu utama. Tab Artikel menampilkan artikel bawaan, draf, dan artikel terbit. Perubahan angkatan PPA disimpan sebagai penyesuaian CMS. Tabel sumber PPA tetap tersedia di database aplikasi.

Di editor artikel, pilih gambar bawaan atau unggah sampul JPG, PNG, atau WebP berukuran hingga 5 MB. Sampul artikel terbit tampil di beranda jika artikel dimuat di sana, daftar publikasi, halaman artikel, dan popup berita jika artikel dipilih. Sertakan folder `storage/app/private/publication-images` dalam cadangan unggahan.

Tab Tampilan umum mengatur logo, header, footer, dan tautan sosial. Tab Popup mengatur artikel terbit, video atau siaran YouTube, serta video dari tautan langsung MP4 atau WebM, dan halaman penayangan. Berita dan video dapat diaktifkan terpisah. Popup berita dapat memuat beberapa artikel yang bisa digeser. Popup tampil sekali per sesi tab dan bisa dibuka kembali dari bagian atas situs. Video tersedia di panel kanan bawah yang dapat diciutkan. Autoplay tanpa suara aktif secara bawaan dan bisa diubah dari tab Popup. Pada ponsel, autoplay dimulai setelah panel dibuka.

## Master User dan pemeliharaan

Akun sekretariat terverifikasi `1017website@gmail.com` mendapat akses Developer. Untuk pemasangan baru, buat akun tersebut dengan `php artisan aai:staff`. Di Sekretariat → Master User, Developer dapat membuat akun admin dan melihat daftar admin. Developer disembunyikan dari daftar tersebut.

Di CMS Situs → Pemeliharaan, Developer dapat menjalankan `php artisan migrate`, `php artisan optimize:clear`, dan `php artisan storage:link`. Atur `AAI_CMS_MAINTENANCE_ENABLED=true` di `.env` hosting untuk mengaktifkan tombol. Jika konfigurasi masih dicache, jalankan `php artisan config:clear` dari terminal hosting agar perubahan `.env` terbaca. Jika Laravel masih dalam mode pemeliharaan, jalankan `php artisan up` dari terminal. Tautan publik menghubungkan `public/storage` dengan `storage/app/public`. Arsip anggota di `storage/app/private` diakses melalui portal.

## Sebelum online

- Atur document root ke public, APP_ENV=production, APP_DEBUG=false, APP_URL=https://aai.id pada domain produksi, dan SESSION_SECURE_COOKIE=true.
- Konfigurasi MAIL_MAILER=smtp beserta kredensial dan alamat pengirim resmi. MAIL_MAILER=log untuk lokal menulis tautan aktivasi, konfirmasi, dan pemulihan ke storage/logs. Gunakan akun uji ketika menguji email dan unggahan.
- Tentukan nominal iuran dan aturan NIA resmi bersama sekretariat. Simpan cadangan database aplikasi dan storage/app/private. Jaga APP_KEY produksi tetap konsisten.
- Periksa ketepatan artikel contoh dari template, informasi sekretariat, dan pengaturan keterlihatan sebelum situs dipublikasikan.
- Pastikan `APP_URL` menunjuk domain utama HTTPS karena tag canonical dan sitemap memakai alamat ini. Judul dan deskripsi bisa diedit di **CMS Situs → Halaman → Info halaman**.
- Saat deployment, jalankan `php artisan migrate --force` untuk menerapkan migrasi yang tertunda, termasuk kolom tanggal mulai kartu dan pembaruan teks bawaan CMS. Migrasi tanggal mulai membiarkan kolom tersebut kosong untuk kartu lama hingga petugas mengisinya.
- Di produksi, `robots.txt` mencantumkan `sitemap.xml`. Sitemap berisi halaman publik dan artikel terbit. Jika deployment hanya menyalin file, hapus `public/robots.txt` lama di hosting agar permintaan diteruskan ke Laravel. Gunakan `AAI_SEO_INDEXABLE=false` di hosting uji untuk menambahkan `noindex` pada halaman publik.

Jalankan php artisan test untuk pengujian. Suite memerlukan PDO SQLite untuk database dalam memori dan data contoh sehingga tidak membaca atau mengubah data anggota lokal.
