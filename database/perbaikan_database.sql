-- MIGRASI DATABASE TIKET_KERETA
-- Jalankan pada database tiket_kereta melalui phpMyAdmin > Import.
-- Tidak menghapus tabel maupun data lama. Aman dijalankan berulang kali.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS bookings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_code VARCHAR(24) NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  train_id INT UNSIGNED NOT NULL,
  passenger_count SMALLINT UNSIGNED NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(12,2) NOT NULL,
  promo_code VARCHAR(40) DEFAULT NULL,
  status ENUM('PENDING','PAID','CANCELLED','EXPIRED') NOT NULL DEFAULT 'PENDING',
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_booking_code (booking_code),
  KEY idx_booking_customer (customer_id, created_at), KEY idx_booking_train (train_id),
  CONSTRAINT fk_booking_customer FOREIGN KEY (customer_id) REFERENCES customer_users(id),
  CONSTRAINT fk_booking_train FOREIGN KEY (train_id) REFERENCES train(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_passengers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id BIGINT UNSIGNED NOT NULL,
  passenger_name VARCHAR(120) NOT NULL,
  identity_number VARCHAR(40) DEFAULT NULL,
  seat_code VARCHAR(5) NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_booking_seat (booking_id, seat_code), KEY idx_passenger_seat (seat_code),
  CONSTRAINT fk_passenger_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id BIGINT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  method ENUM('WALLET','TRANSFER_MANUAL') NOT NULL DEFAULT 'WALLET',
  status ENUM('PENDING','SUCCESS','REJECTED') NOT NULL DEFAULT 'PENDING',
  reference_code VARCHAR(60) NOT NULL,
  proof_path VARCHAR(255) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_payment_reference (reference_code),
  CONSTRAINT fk_payment_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
  CONSTRAINT fk_payment_customer FOREIGN KEY (customer_id) REFERENCES customer_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wallet_transactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NOT NULL,
  type ENUM('TOPUP','PAYMENT','REFUND','ADJUSTMENT') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  status ENUM('PENDING','SUCCESS','REJECTED') NOT NULL DEFAULT 'PENDING',
  reference_code VARCHAR(60) NOT NULL,
  note VARCHAR(255) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_wallet_reference (reference_code),
  KEY idx_wallet_customer (customer_id, created_at),
  CONSTRAINT fk_wallet_customer FOREIGN KEY (customer_id) REFERENCES customer_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promo_codes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(40) NOT NULL,
  discount_type ENUM('PERCENT','FIXED') NOT NULL,
  discount_value DECIMAL(12,2) NOT NULL,
  min_purchase DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  max_discount DECIMAL(12,2) DEFAULT NULL,
  quota INT UNSIGNED NOT NULL DEFAULT 100,
  used_count INT UNSIGNED NOT NULL DEFAULT 0,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id), UNIQUE KEY uq_promo_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
