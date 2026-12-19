-- ============================================================
-- Database: Web Katalog Baju (versi keranjang + pembayaran)
-- Cara import: phpMyAdmin -> tab Import -> pilih file ini -> Go
-- PERHATIAN: file ini menghapus tabel lama lalu membuat ulang.
-- ============================================================

CREATE DATABASE IF NOT EXISTS db_katalog_baju
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE db_katalog_baju;

DROP TABLE IF EXISTS detail_pesanan;
DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS produk;

-- ------------------------------------------------------------
-- Tabel produk baju
-- ------------------------------------------------------------
CREATE TABLE produk (
  id_produk  INT AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  kategori   ENUM('Kemeja','Kaos','Jaket','Dress') NOT NULL,
  ukuran     VARCHAR(30)  NOT NULL,          -- contoh: S, M, L, XL
  harga      INT          NOT NULL,
  stok       INT          NOT NULL DEFAULT 0,
  foto       VARCHAR(255) NOT NULL,
  deskripsi  VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel pesanan (data pelanggan + pembayaran)
-- ------------------------------------------------------------
CREATE TABLE pesanan (
  id_pesanan        INT AUTO_INCREMENT PRIMARY KEY,
  kode_pesanan      VARCHAR(30)  NOT NULL UNIQUE,
  nama_pelanggan    VARCHAR(100) NOT NULL,
  no_wa             VARCHAR(20)  NOT NULL,
  email             VARCHAR(100) NOT NULL,
  pin               CHAR(4)      NOT NULL DEFAULT '0000',   -- PIN untuk membuka riwayat/invoice
  alamat            VARCHAR(255) NOT NULL,
  metode_pembayaran VARCHAR(20)  NOT NULL,    -- qris, cod, bri, bca, btn
  subtotal          INT          NOT NULL,
  diskon            INT          NOT NULL DEFAULT 0,
  total_bayar       INT          NOT NULL,
  catatan           VARCHAR(255) DEFAULT NULL,
  -- status: Menunggu Pembayaran, Pembayaran Berhasil, Pembayaran Gagal,
  --         Pesanan Diproses (COD), Dibatalkan
  status            VARCHAR(30)  NOT NULL DEFAULT 'Menunggu Pembayaran',
  tgl_bayar         DATETIME     DEFAULT NULL,
  tanggal           TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel detail pesanan (isi keranjang yang dipesan)
-- ------------------------------------------------------------
CREATE TABLE detail_pesanan (
  id_detail   INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan  INT          NOT NULL,
  id_produk   INT          NOT NULL,
  nama_produk VARCHAR(100) NOT NULL,
  harga       INT          NOT NULL,
  ukuran      VARCHAR(10)  NOT NULL,
  jumlah      INT          NOT NULL,
  subtotal    INT          NOT NULL,
  CONSTRAINT fk_detail_pesanan FOREIGN KEY (id_pesanan)
    REFERENCES pesanan(id_pesanan) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_detail_produk FOREIGN KEY (id_produk)
    REFERENCES produk(id_produk) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Data dummy produk (foto memakai URL Unsplash; jika gagal
-- dimuat, halaman otomatis menampilkan gambar pengganti)
-- ------------------------------------------------------------
INSERT INTO produk (nama, kategori, ukuran, harga, stok, foto, deskripsi) VALUES
('Kemeja Flannel Kotak Merah', 'Kemeja', 'S, M, L, XL', 189000, 12,
 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?w=600&q=80',
 'Kemeja flannel kotak bahan katun tebal, nyaman untuk harian.'),
('Kemeja Linen Putih Slim Fit', 'Kemeja', 'M, L, XL', 215000, 4,
 'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=600&q=80',
 'Kemeja linen adem dengan potongan slim fit yang rapi.'),
('Kemeja Denim Biru Washed', 'Kemeja', 'S, M, L', 249000, 0,
 'https://images.unsplash.com/photo-1607345366928-199ea26cfe3e?w=600&q=80',
 'Kemeja denim washed gaya kasual, cocok untuk layering.'),
('Kaos Polos Oversize Hitam', 'Kaos', 'M, L, XL, XXL', 89000, 30,
 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=600&q=80',
 'Kaos cotton combed 24s, potongan oversize tren masa kini.'),
('Kaos Grafis Vintage Putih', 'Kaos', 'S, M, L', 109000, 5,
 'https://images.unsplash.com/photo-1583743814966-8936f5b7be1a?w=600&q=80',
 'Kaos dengan sablon grafis bergaya vintage, bahan lembut.'),
('Kaos Polo Navy Classic', 'Kaos', 'M, L, XL', 135000, 18,
 'https://images.unsplash.com/photo-1586363104862-3a5e2ab60d99?w=600&q=80',
 'Polo shirt pique bernuansa klasik untuk acara semi formal.'),
('Jaket Bomber Hijau Army', 'Jaket', 'M, L, XL', 325000, 8,
 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?w=600&q=80',
 'Jaket bomber water resistant dengan lapisan dalam hangat.'),
('Jaket Denim Hitam Oversize', 'Jaket', 'S, M, L, XL', 349000, 3,
 'https://images.unsplash.com/photo-1551028719-00167b16eac5?w=600&q=80',
 'Jaket denim oversize, tahan lama dan mudah dipadukan.'),
('Hoodie Zipper Abu Misty', 'Jaket', 'M, L, XL', 275000, 15,
 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?w=600&q=80',
 'Hoodie zipper fleece tebal, nyaman untuk cuaca dingin.'),
('Dress Floral Midi Pink', 'Dress', 'S, M, L', 259000, 10,
 'https://images.unsplash.com/photo-1572804013309-59a88b7e92f1?w=600&q=80',
 'Dress midi motif bunga, bahan jatuh dan ringan.'),
('Dress Satin Hitam Elegan', 'Dress', 'S, M, L, XL', 389000, 2,
 'https://images.unsplash.com/photo-1566174053879-31528523f8ae?w=600&q=80',
 'Dress satin untuk pesta, potongan elegan dan mewah.'),
('Dress Kasual Katun Biru', 'Dress', 'S, M, L', 199000, 0,
 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=600&q=80',
 'Dress katun kasual dengan tali pinggang, cocok untuk santai.');

-- ------------------------------------------------------------
-- Satu contoh pesanan dummy
-- ------------------------------------------------------------
INSERT INTO pesanan (kode_pesanan, nama_pelanggan, no_wa, email, pin, alamat, metode_pembayaran, subtotal, diskon, total_bayar, catatan, status, tgl_bayar) VALUES
('INV-20261207-CONTOH', 'Budi Santoso', '081234567890', 'budi@example.com', '1234', 'Jl. Contoh No. 1, Bekasi', 'qris', 267000, 26700, 240300, 'Contoh data awal', 'Pembayaran Berhasil', NOW());

INSERT INTO detail_pesanan (id_pesanan, id_produk, nama_produk, harga, ukuran, jumlah, subtotal) VALUES
(1, 4, 'Kaos Polos Oversize Hitam', 89000, 'L', 3, 267000);
