TIKETKERETA — PROYEK PHP + MYSQL DENGAN REDESAIN UI/UX
====================================================

DESKRIPSI
- Antarmuka mengikuti proposal Desain UI TiketKereta: identitas navy–emas,
  tipografi Anton dan DM Sans, komponen berbentuk tiket, papan keberangkatan,
  denah kursi, boarding pass, mode gelap, dan navigasi responsif.
- Halaman pelanggan: masuk/daftar, beranda, pencarian, pilih kursi, pembayaran,
  dompet, tiket saya, boarding pass, dan profil.
- Halaman admin: dashboard, verifikasi top up/transfer, jadwal, kode promo,
  daftar pelanggan, dan laporan.
- File PHP tetap berada di root agar tautan lama/include yang masih dipakai tidak
  rusak. Berkas percobaan lama dipindahkan ke legacy_archive/ dan tidak aktif.

PERSYARATAN
- XAMPP dengan PHP 8.1 atau lebih baru.
- MySQL/MariaDB dan ekstensi PHP mysqli, mbstring, fileinfo.
- Browser modern. Koneksi internet diperlukan untuk mengambil font Google dan
  pustaka QR Code dari CDN; tanpa akses internet, halaman tetap dapat digunakan
  dan area QR menampilkan petunjuk kode booking sebagai fallback.

INSTALASI DATABASE BARU
1. Ekstrak folder tiket_kereta ke C:\xampp\htdocs\.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buat database kosong bernama tiket_kereta dengan charset utf8mb4.
4. Pilih database tersebut di phpMyAdmin, lalu impor
   database/tiket_kereta.sql satu kali. File ini berisi tabel dasar dan tabel
   fitur booking, penumpang, pembayaran, transaksi dompet, serta promo.
5. Buka config.php dan sesuaikan DB_HOST, DB_USER, DB_PASS, DB_NAME, dan DB_PORT.
   Nilai bawaan DB_PORT adalah 3307. Jika MySQL XAMPP berjalan pada port 3306,
   ubah DB_PORT menjadi 3306.
6. Buka http://localhost/tiket_kereta/.

MIGRASI DATABASE LAMA
- Buat backup database terlebih dahulu.
- Jika database tiket_kereta sudah memiliki tabel customer_users dan train,
  impor HANYA database/perbaikan_database.sql untuk menambahkan tabel fitur
  lanjutan yang belum tersedia.
- Jangan mengimpor database/tiket_kereta.sql ke database berisi data lama;
  file instalasi baru berisi CREATE TABLE untuk skema dasar.
- File database/perbaikan_database.sql sama dengan migrasi yang disediakan
  terpisah, yaitu perbaikan_database_tiket_kereta.sql.

CATATAN DATA DAN FITUR
- Data jadwal, harga, rute, kursi terpakai, saldo, dan status transaksi diambil
  dari database. Tidak ada jadwal atau harga demo yang ditanam sebagai data asli.
- Skema saat ini belum memiliki atribut peron/platform atau kelas kereta. Karena
  itu kedua informasi tersebut tidak ditampilkan sebagai data faktual.
- Pembayaran tersedia melalui saldo dompet atau transfer manual dengan unggah
  bukti (JPG, PNG, PDF; maksimum 5 MB). Transfer manual menunggu persetujuan admin.
- Skema instalasi awal menyediakan satu record admin. Setelah impor, periksa email
  admin pada tabel admin dan setel kata sandi baru melalui password_hash; jangan
  mengandalkan kata sandi lama yang mungkin tidak diketahui. Contoh langkah ada
  di docs/PANDUAN_XAMPP.txt.
- QR pada boarding pass berisi ringkasan kode tiket. QR bukan gateway pembayaran
  dan belum terhubung ke layanan verifikasi tiket eksternal.
- Pustaka QR dimuat dari CDN. Ketika CDN tidak dapat dijangkau, kode booking tetap
  ditampilkan agar tiket masih dapat dikenali secara manual.
- Upload bukti pembayaran disimpan di uploads/payment_proofs/. Folder ini diblokir
  dari akses langsung; admin hanya dapat melihat bukti melalui view_payment_proof.php.

PENGUJIAN
- Gunakan docs/CHECKLIST_PENGUJIAN.txt dan docs/CHECKLIST_UJI_XAMPP.txt.
- Pemeriksaan sintaks PHP dan JavaScript dilakukan saat penyiapan paket.
- Uji transaksi, session, upload, dan query tetap perlu dilakukan pada XAMPP
  milik pengguna dengan database aktual karena paket ini tidak menyertakan
  server MySQL/MariaDB aktif maupun data produksi.
