-- =========================================================================
-- DATABASE: kasira_pos_db
-- Rancangan: KASIRA POS (Transaction Flow, Database, & Integrasi Sistem)
-- =========================================================================

CREATE DATABASE IF NOT EXISTS `kasira_pos_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `kasira_pos_db`;

-- Nonaktifkan pengecekan Foreign Key sementara untuk proses reset tabel
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `PAYMENT`;
DROP TABLE IF EXISTS `TRANSACTION_DETAIL`;
DROP TABLE IF EXISTS `TRANSACTION`;
DROP TABLE IF EXISTS `PRODUCT`;
DROP TABLE IF EXISTS `KASIR`;

-- -------------------------------------------------------------------------
-- 1. TABEL KASIR
-- Menyimpan identitas dan informasi akun pengguna (Kasir & Owner)
-- -------------------------------------------------------------------------
CREATE TABLE `KASIR` (
  `kasir_id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`kasir_id`),
  UNIQUE KEY `uq_kasir_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- 2. TABEL PRODUCT
-- Menyimpan katalog produk dan jumlah stok persediaan toko UMKM
-- -------------------------------------------------------------------------
CREATE TABLE `PRODUCT` (
  `product_id` INT(11) NOT NULL AUTO_INCREMENT,
  `product_name` VARCHAR(120) NOT NULL,
  `category` VARCHAR(60) NOT NULL,
  `price` DECIMAL(12,2) NOT NULL,
  `stock` INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- 3. TABEL TRANSACTION
-- Menyimpan informasi header setiap transaksi penjualan
-- Cardinality: KASIR (1) -> TRANSACTION (N)
-- -------------------------------------------------------------------------
CREATE TABLE `TRANSACTION` (
  `transaction_id` INT(11) NOT NULL AUTO_INCREMENT,
  `kasir_id` INT(11) NOT NULL,
  `transaction_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `payment_method` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`transaction_id`),
  KEY `idx_transaction_kasir` (`kasir_id`),
  CONSTRAINT `fk_transaction_kasir`
    FOREIGN KEY (`kasir_id`) REFERENCES `KASIR` (`kasir_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- 4. TABEL TRANSACTION_DETAIL
-- Memecah relasi Many-to-Many antara TRANSACTION dan PRODUCT
-- Cardinality: TRANSACTION (1) -> TRANSACTION_DETAIL (N)
--              PRODUCT (1)     -> TRANSACTION_DETAIL (N)
-- -------------------------------------------------------------------------
CREATE TABLE `TRANSACTION_DETAIL` (
  `detail_id` INT(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` INT(11) NOT NULL,
  `product_id` INT(11) NOT NULL,
  `quantity` INT(11) NOT NULL,
  `unit_price` DECIMAL(12,2) NOT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`detail_id`),
  KEY `idx_detail_transaction` (`transaction_id`),
  KEY `idx_detail_product` (`product_id`),
  CONSTRAINT `fk_detail_transaction`
    FOREIGN KEY (`transaction_id`) REFERENCES `TRANSACTION` (`transaction_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_detail_product`
    FOREIGN KEY (`product_id`) REFERENCES `PRODUCT` (`product_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------------------
-- 5. TABEL PAYMENT
-- Menyimpan catatan pembayaran setiap transaksi
-- Cardinality: TRANSACTION (1) -> PAYMENT (1) [UNIQUE Foreign Key]
-- -------------------------------------------------------------------------
CREATE TABLE `PAYMENT` (
  `payment_id` INT(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` INT(11) NOT NULL,
  `payment_method` VARCHAR(30) NOT NULL,
  `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `amount_paid` DECIMAL(12,2) NOT NULL,
  `change_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uq_payment_transaction` (`transaction_id`),
  CONSTRAINT `fk_payment_transaction`
    FOREIGN KEY (`transaction_id`) REFERENCES `TRANSACTION` (`transaction_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =========================================================================
-- DATA AWAL (SEED DATA) UNTUK PENGUJIAN SISTEM
-- =========================================================================

-- 1. Akun Pengguna (Langsung siap dipakai login)
INSERT INTO `KASIR` (`kasir_id`, `name`, `username`, `password`, `phone`) VALUES
(1, 'Bos', 'owner', 'owner123', '081244001122'),
(2, 'Kasir', 'kasir', 'kasir123', '085299887766');

-- 2. Katalog Produk UMKM
INSERT INTO `PRODUCT` (`product_id`, `product_name`, `category`, `price`, `stock`) VALUES
(1, 'Kopi Susu Gula Aren', 'Minuman', 18000.00, 35),
(2, 'Es Teh Lemon Madu', 'Minuman', 12000.00, 42),
(3, 'Nasi Goreng Spesial UMKM', 'Makanan', 25000.00, 20),
(4, 'Pisang Goreng Sambal Roa', 'Makanan', 15000.00, 18),
(5, 'Roti Bakar Cokelat Keju', 'Makanan', 16000.00, 25),
(6, 'Air Mineral Botol 600ml', 'Minuman', 5000.00, 60),
(7, 'Keripik Singkong Balado', 'Snack', 10000.00, 4),
(8, 'Matcha Latte Iced', 'Minuman', 22000.00, 15);

-- 3. Contoh 1 Transaksi Awal beserta Rincian & Pembayarannya
INSERT INTO `TRANSACTION` (`transaction_id`, `kasir_id`, `transaction_date`, `total_amount`, `payment_method`) VALUES
(1, 2, NOW(), 51000.00, 'Tunai');

INSERT INTO `TRANSACTION_DETAIL` (`detail_id`, `transaction_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 1, 2, 18000.00, 36000.00),
(2, 1, 4, 1, 15000.00, 15000.00);

INSERT INTO `PAYMENT` (`payment_id`, `transaction_id`, `payment_method`, `payment_date`, `amount_paid`, `change_amount`) VALUES
(1, 1, 'Tunai', NOW(), 60000.00, 9000.00);