-- ============================================================================
--  Database  : tiket_kereta
--  Aplikasi  : Sistem Tiket Kereta (PHP + MySQLi)
--  Kompatibel: MariaDB 10.4+ (XAMPP) dan MySQL 8
--
--  CARA PAKAI
--  1. Buat database kosong bernama `tiket_kereta` (collation utf8mb4_unicode_ci).
--  2. Pilih database itu di phpMyAdmin, lalu Import file ini.
--
--  File ini sengaja memakai CREATE TABLE biasa (tanpa DROP). Jika tabel lama
--  masih ada, import akan berhenti dengan error, sehingga data lama tidak
--  tertimpa diam-diam. Ekspor dulu data lama jika ingin dipertahankan.
--
--  RELASI
--    customer_users 1 ──< ticket >── 1 train
--    admin berdiri sendiri (login admin).
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- Admin
-- ----------------------------------------------------------------------------
CREATE TABLE `admin` (
  `id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `email`    VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admin` (`id`, `username`, `password`, `email`) VALUES
(1, 'putri', '$2y$12$mQI6sQg6655vH7rNCRgdAu9KAZIZoTPLkovdf8ylSZYG4uNdtoxt.', 'putryjae30@gmail.com');

-- ----------------------------------------------------------------------------
-- Pelanggan (diisi lewat halaman registrasi.php)
-- ----------------------------------------------------------------------------
CREATE TABLE `customer_users` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100)  NOT NULL,
  `username`   VARCHAR(100)  NOT NULL,
  `email`      VARCHAR(255)  NOT NULL,
  `password`   VARCHAR(255)  NOT NULL,
  `no_hp`      VARCHAR(20)   DEFAULT NULL,
  `id_number`  INT UNSIGNED  DEFAULT NULL,
  `deposit`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customer_email` (`email`),
  CONSTRAINT `chk_customer_deposit` CHECK (`deposit` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Jadwal kereta (satu baris = satu keberangkatan pada satu tanggal)
-- `jumlah` = total tiket terpesan, `status` = Habis bila jumlah >= 30.
-- Keduanya dihitung ulang otomatis oleh booking.php setiap ada pemesanan.
-- ----------------------------------------------------------------------------
CREATE TABLE `train` (
  `id`                INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `kodeKai`           VARCHAR(20)       NOT NULL,
  `namaKai`           VARCHAR(100)      NOT NULL,
  `asal`              VARCHAR(50)       NOT NULL,
  `tujuan`            VARCHAR(50)       NOT NULL,
  `harga`             DECIMAL(12,2)     NOT NULL,
  `tanggal_berangkat` DATE              NOT NULL,
  `jam_berangkat`     TIME              NOT NULL,
  `jam_tiba`          TIME              NOT NULL,
  `status`            ENUM('Tersedia','Habis') NOT NULL DEFAULT 'Tersedia',
  `jumlah`            SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_train_pencarian` (`asal`, `tujuan`, `tanggal_berangkat`),
  CONSTRAINT `chk_train_harga` CHECK (`harga` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tiket / pemesanan
-- Kolom asal, tujuan, harga, tanggal dan jam adalah salinan saat pemesanan
-- (riwayat harga tidak berubah walau jadwal diedit atau dihapus).
-- Kursi tidak boleh dobel: satu kursi hanya bisa dipesan sekali per jadwal.
-- ----------------------------------------------------------------------------
CREATE TABLE `ticket` (
  `id`                INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `booking_code`      INT UNSIGNED      NOT NULL,
  `customer_id`       INT UNSIGNED      DEFAULT NULL,
  `train_id`          INT UNSIGNED      DEFAULT NULL,
  `kodeKai`           VARCHAR(20)       NOT NULL,
  `nama_penumpang`    VARCHAR(100)      NOT NULL,
  `kursi`             VARCHAR(5)        NOT NULL,
  `asal`              VARCHAR(50)       NOT NULL,
  `tujuan`            VARCHAR(50)       NOT NULL,
  `harga`             DECIMAL(12,2)     NOT NULL,
  `tanggal_berangkat` DATE              NOT NULL,
  `jam_berangkat`     TIME              NOT NULL,
  `jam_tiba`          TIME              NOT NULL,
  `jumlah_tiket`      SMALLINT UNSIGNED NOT NULL,
  `status_pembayaran` ENUM('BELUM BAYAR','LUNAS') NOT NULL DEFAULT 'BELUM BAYAR',
  `tanggal_pemesanan` DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ticket_booking_code` (`booking_code`),
  UNIQUE KEY `uq_ticket_kursi` (`train_id`, `kursi`),
  KEY `idx_ticket_customer` (`customer_id`, `status_pembayaran`),
  KEY `idx_ticket_laporan` (`status_pembayaran`, `tanggal_pemesanan`),
  CONSTRAINT `fk_ticket_customer` FOREIGN KEY (`customer_id`)
    REFERENCES `customer_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ticket_train` FOREIGN KEY (`train_id`)
    REFERENCES `train` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_ticket_jumlah` CHECK (`jumlah_tiket` > 0),
  CONSTRAINT `chk_ticket_harga`  CHECK (`harga` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- (Opsional) contoh jadwal untuk percobaan. Hapus tanda komentar jika perlu;
-- jadwal normalnya ditambahkan admin lewat halaman Tambah Jadwal.
-- ----------------------------------------------------------------------------
-- INSERT INTO `train` (`kodeKai`, `namaKai`, `asal`, `tujuan`, `harga`, `tanggal_berangkat`, `jam_berangkat`, `jam_tiba`) VALUES
-- ('KA101', 'Commuter Line Surabaya', 'Surabaya', 'Pasuruan', 15000.00, '2026-12-20', '08:00:00', '09:30:00'),
-- ('KA102', 'Commuter Line Pasuruan', 'Pasuruan', 'Surabaya', 15000.00, '2026-12-20', '10:00:00', '11:30:00');

-- ============================================================================
-- TABEL FITUR LANJUTAN: booking, penumpang, pembayaran, dompet, promo
-- Semua tabel ini digabung agar instalasi baru cukup mengimpor SATU file SQL.
-- ============================================================================

CREATE TABLE IF NOT EXISTS bookings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, booking_code VARCHAR(24) NOT NULL UNIQUE,
 customer_id INT UNSIGNED NOT NULL, train_id INT UNSIGNED NOT NULL,
 passenger_count SMALLINT UNSIGNED NOT NULL, subtotal DECIMAL(12,2) NOT NULL,
 discount DECIMAL(12,2) NOT NULL DEFAULT 0, total DECIMAL(12,2) NOT NULL,
 promo_code VARCHAR(40) NULL, status ENUM('PENDING','PAID','CANCELLED','EXPIRED') NOT NULL DEFAULT 'PENDING',
 expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_booking_customer(customer_id,created_at), INDEX idx_booking_train(train_id),
 CONSTRAINT fk_booking_customer FOREIGN KEY(customer_id) REFERENCES customer_users(id),
 CONSTRAINT fk_booking_train FOREIGN KEY(train_id) REFERENCES train(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS booking_passengers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, booking_id BIGINT UNSIGNED NOT NULL,
 passenger_name VARCHAR(120) NOT NULL, identity_number VARCHAR(40) NULL, seat_code VARCHAR(5) NOT NULL,
 UNIQUE KEY uq_train_seat (booking_id,seat_code), INDEX idx_seat(seat_code),
 CONSTRAINT fk_passenger_booking FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, booking_id BIGINT UNSIGNED NOT NULL,
 customer_id INT UNSIGNED NOT NULL, amount DECIMAL(12,2) NOT NULL,
 method ENUM('WALLET','TRANSFER_MANUAL') NOT NULL DEFAULT 'WALLET',
 status ENUM('PENDING','SUCCESS','REJECTED') NOT NULL DEFAULT 'PENDING', reference_code VARCHAR(60) NOT NULL UNIQUE,
 proof_path VARCHAR(255) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_payment_booking FOREIGN KEY(booking_id) REFERENCES bookings(id),
 CONSTRAINT fk_payment_customer FOREIGN KEY(customer_id) REFERENCES customer_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS wallet_transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, customer_id INT UNSIGNED NOT NULL,
 type ENUM('TOPUP','PAYMENT','REFUND','ADJUSTMENT') NOT NULL, amount DECIMAL(12,2) NOT NULL,
 status ENUM('PENDING','SUCCESS','REJECTED') NOT NULL DEFAULT 'PENDING', reference_code VARCHAR(60) NOT NULL UNIQUE,
 note VARCHAR(255) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_wallet_customer(customer_id,created_at),
 CONSTRAINT fk_wallet_customer FOREIGN KEY(customer_id) REFERENCES customer_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS promo_codes (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40) NOT NULL UNIQUE,
 discount_type ENUM('PERCENT','FIXED') NOT NULL, discount_value DECIMAL(12,2) NOT NULL,
 min_purchase DECIMAL(12,2) NOT NULL DEFAULT 0, max_discount DECIMAL(12,2) NULL,
 quota INT UNSIGNED NOT NULL DEFAULT 100, used_count INT UNSIGNED NOT NULL DEFAULT 0,
 starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
