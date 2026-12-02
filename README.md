# AAI Officium Nobile

Website Laravel untuk Asosiasi Advokat Indonesia. Tampilan publik menggunakan template PHP AAI yang dipindahkan ke Blade. CSS, gambar dan font disajikan langsung dari public/aai. Composer diperlukan untuk Laravel. Aset frontend tidak memerlukan build Node.js.

## Menjalankan lokal

1. Gunakan PHP 8.2 atau 8.3 dengan ekstensi PDO MySQL, fileinfo, dan mbstring. Jalankan composer install, lalu salin .env.example ke .env.
2. Siapkan database warisan MariaDB. Untuk proyek ini, database yang tersedia bernama aaion dan berisi aaion_all_fields, city_code, ppa, serta arsip peserta ppa_all_fields. Aplikasi membaca tiga tabel pertama melalui koneksi legacy. Isi variabel AAI_LEGACY_* di .env. Saat menyiapkan server baru, gunakan akun database khusus yang memiliki izin SELECT untuk ketiga tabel tersebut.
3. Buat database MySQL aplikasi yang terpisah, misalnya aai_portal, lalu isi DB_* di .env. Jalankan php artisan key:generate sekali pada pemasangan baru, lalu php artisan migrate. Untuk memindahkan instalasi yang sudah berisi data, ekspor dan impor database aplikasi agar akun dan pengaturan CMS ikut terbawa.
4. Unggah folder arsip member ke storage/app/private/member dan pertahankan subfolder ID anggota. Variabel AAI_LEGACY_PHOTOS dapat dibiarkan kosong untuk menggunakan lokasi itu, atau diisi untuk menunjuk direktori privat lainnya. Unggahan portal disimpan di storage/app/private/members.
5. Jalankan php artisan serve dan buka alamat yang ditampilkan. Sesuaikan APP_URL dengan alamat portal. Untuk menguji unggahan penuh, atur upload_max_filesize setidaknya 8M dan post_max_size setidaknya 32M pada PHP yang menjalankan web.
6. Buat akun petugas pertama dengan php artisan aai:staff. Aplikasi meminta nama, email, dan kata sandi. Gunakan /portal untuk masuk.

## Alur operasional

- Anggota baru mengonfirmasi email, menunggu peninjauan awal, melengkapi profil dan berkas, mengirim bukti iuran, lalu mengajukan kartu. Rujukan kota berasal dari city_code.
- Anggota lama meminta aktivasi dengan NIA. Tautan bertanda tangan dikirim ke email lama yang tercatat. Nomor yang ambigu dan data tanpa NIA atau email yang sesuai perlu diperiksa sekretariat. Profil peserta PPA tidak digunakan untuk membuat akun anggota.
- Petugas mengelola persetujuan awal, permintaan revisi, pemeriksaan iuran, penerbitan kartu, dan publikasi. Petugas memasukkan NIA resmi dan tanggal berlaku saat menerbitkan kartu, serta tanggal berlaku baru saat menyetujui perpanjangan.
- Pembayaran ditangani lewat pemeriksaan bukti transfer. Isi AAI_PAYMENT_INSTRUCTIONS untuk menampilkan nominal dan instruksi transfer yang sudah disetujui.
- Verifikasi publik menerima NIA lengkap atau QR kartu Laravel. Hasil terbatas pada nama dan status. Pilihan penyembunyian pada arsip lama dihormati, dan anggota baru memilih apakah akan ditampilkan. Direktori nama dan kota tersedia setelah masuk sebagai anggota terverifikasi atau petugas.
- Foto profil lama dibaca berdasarkan ID anggota dan nama foto pada arsip. Portal menayangkan foto secara privat. Dokumen dalam folder warisan tetap disimpan di arsip sumber.

## CMS Situs

Masuk sebagai sekretariat lalu pilih CMS Situs. Tab Halaman mengatur isi sembilan halaman publik, termasuk kontak bersama dan informasi angkatan PPA. Tab Menu navigasi mengatur nama, urutan, dan keterlihatan menu utama. Tab Artikel menampilkan artikel bawaan, draf, dan artikel terbit. Perubahan angkatan PPA disimpan di database aplikasi, sedangkan data sumber MariaDB tetap tersedia.

Tab Tampilan umum mengatur logo, header, footer, dan tautan sosial. Tab Popup mengatur artikel terbit, video YouTube Live, dan halaman penayangan. Berita dan siaran dapat diaktifkan terpisah. Popup berita tampil sekali per sesi tab dan bisa dibuka kembali dari bagian atas situs. YouTube Live tersedia di panel kanan bawah yang dapat diciutkan. Autoplay tanpa suara aktif secara bawaan dan bisa diubah dari tab Popup.

## Pemeliharaan dari CMS

Di CMS Situs → Pemeliharaan, petugas dapat menjalankan php artisan migrate, php artisan optimize:clear, dan php artisan storage:link. Atur AAI_CMS_MAINTENANCE_ENABLED=true di .env hosting jika ingin menjalankan ketiganya dari panel. Jika konfigurasi masih dicache, bersihkan cache konfigurasi dari terminal panel hosting agar perubahan .env terbaca. Tautan penyimpanan hanya menghubungkan public/storage dengan storage/app/public. Arsip di storage/app/private tetap diakses melalui portal.

## Sebelum online

- Atur document root ke public, APP_ENV=production, APP_DEBUG=false, APP_URL ke alamat HTTPS, dan SESSION_SECURE_COOKIE=true.
- Konfigurasi MAIL_MAILER=smtp beserta kredensial dan alamat pengirim resmi. MAIL_MAILER=log untuk lokal menulis tautan aktivasi, konfirmasi, dan pemulihan ke storage/logs. Gunakan akun uji ketika menguji email dan unggahan.
- Tentukan nominal iuran dan aturan NIA resmi bersama sekretariat. Simpan cadangan database aplikasi dan storage/app/private. Jaga APP_KEY produksi tetap konsisten.
- Periksa ketepatan artikel contoh dari template, informasi sekretariat, dan pengaturan keterlihatan sebelum situs dipublikasikan.

Jalankan php artisan test untuk pengujian. Suite memerlukan PDO SQLite untuk database dalam memori dan data contoh sehingga tidak membaca atau mengubah data anggota lokal.
