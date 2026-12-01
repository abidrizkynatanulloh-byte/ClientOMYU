-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 01, 2026 at 04:06 AM
-- Server version: 13.0.2-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `omyu`
--

-- --------------------------------------------------------

--
-- Table structure for table `akun`
--

CREATE TABLE `akun` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kode` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `golongan` enum('aset_lancar','aset_tetap','pengurang_aset','kewajiban','ekuitas','pengurang_ekuitas','pendapatan','pengurang_pendapatan','harga_pokok','beban_operasional','pendapatan_lain','beban_pajak') NOT NULL,
  `saldo_normal` enum('debit','kredit') NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `akun`
--

INSERT INTO `akun` (`id`, `kode`, `nama`, `golongan`, `saldo_normal`, `aktif`, `created_at`, `updated_at`) VALUES
(1, '1101', 'Kas Laci Kasir', 'aset_lancar', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(2, '1102', 'Bank', 'aset_lancar', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(3, '1103', 'Dompet Digital dan QRIS', 'aset_lancar', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(4, '1201', 'Persediaan Bahan Baku', 'aset_lancar', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(5, '1202', 'Persediaan Kemasan', 'aset_lancar', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(6, '1501', 'Peralatan', 'aset_tetap', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(7, '1502', 'Akumulasi Penyusutan Peralatan', 'pengurang_aset', 'kredit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(8, '2101', 'Utang Usaha', 'kewajiban', 'kredit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(9, '2102', 'Uang Muka Pelanggan', 'kewajiban', 'kredit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(10, '2103', 'Utang Pajak Penghasilan', 'kewajiban', 'kredit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(11, '2104', 'Utang Pajak Daerah', 'kewajiban', 'kredit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(12, '3101', 'Modal Pemilik', 'ekuitas', 'kredit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(13, '3102', 'Prive', 'pengurang_ekuitas', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(14, '3103', 'Laba Ditahan', 'ekuitas', 'kredit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(15, '4101', 'Penjualan Minuman', 'pendapatan', 'kredit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(16, '4102', 'Penjualan Makanan dan Snack', 'pendapatan', 'kredit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(17, '4201', 'Diskon Penjualan', 'pengurang_pendapatan', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(18, '5101', 'HPP Bahan Baku', 'harga_pokok', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(19, '5102', 'HPP Kemasan', 'harga_pokok', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(20, '6101', 'Beban Gaji dan Upah', 'beban_operasional', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(21, '6102', 'Beban Sewa', 'beban_operasional', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(22, '6103', 'Beban Listrik, Air, dan Gas', 'beban_operasional', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(23, '6104', 'Beban Biaya Transaksi Pembayaran Digital', 'beban_operasional', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(24, '6105', 'Beban Bahan Rusak dan Terbuang', 'beban_operasional', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(25, '6106', 'Beban Selisih Persediaan', 'beban_operasional', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(26, '6107', 'Beban Selisih Kas', 'beban_operasional', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(27, '6108', 'Beban Penyusutan', 'beban_operasional', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(28, '6109', 'Beban Pemasaran', 'beban_operasional', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(29, '6110', 'Beban Lain-lain', 'beban_operasional', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(30, '7101', 'Pendapatan Lain', 'pendapatan_lain', 'kredit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(31, '7201', 'Beban Pajak Penghasilan Final', 'beban_pajak', 'debit', 1, '2026-11-10 01:51:33', '2026-11-10 01:51:33');

-- --------------------------------------------------------

--
-- Table structure for table `bahan`
--

CREATE TABLE `bahan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jenis` enum('buah','bahan_lain','kemasan') NOT NULL DEFAULT 'bahan_lain',
  `satuan_dasar` enum('g','ml','pcs') NOT NULL,
  `satuan_beli` varchar(20) NOT NULL,
  `konversi` decimal(14,3) NOT NULL DEFAULT 1.000,
  `rendemen_standar` decimal(5,2) NOT NULL DEFAULT 100.00,
  `batas_minimum` decimal(14,3) NOT NULL DEFAULT 0.000,
  `stok` decimal(14,3) NOT NULL DEFAULT 0.000,
  `stok_dicadangkan` decimal(14,3) NOT NULL DEFAULT 0.000,
  `biaya_rata_rata` decimal(14,4) NOT NULL DEFAULT 0.0000,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bahan`
--

INSERT INTO `bahan` (`id`, `nama`, `jenis`, `satuan_dasar`, `satuan_beli`, `konversi`, `rendemen_standar`, `batas_minimum`, `stok`, `stok_dicadangkan`, `biaya_rata_rata`, `aktif`, `created_at`, `updated_at`, `deleted_at`) VALUES
(14, 'gula', 'bahan_lain', 'g', 'kg', 1000.000, 100.00, 500.000, 10000.000, 0.000, 20.0000, 1, '2026-11-26 03:04:44', '2026-11-26 03:04:44', NULL),
(15, 'cup', 'kemasan', 'pcs', 'pack', 50.000, 100.00, 20.000, 197.000, 0.000, 200.0000, 1, '2026-11-26 03:06:35', '2026-12-01 03:54:47', NULL),
(16, 'es batu', 'bahan_lain', 'g', 'kg', 1000.000, 100.00, 1000.000, 4970.000, 0.000, 5.0000, 1, '2026-11-26 03:07:44', '2026-12-01 03:54:47', NULL),
(30, 'semangka', 'buah', 'g', 'kg', 1000.000, 60.00, 500.000, 14910.000, 0.000, 15.0000, 1, '2026-11-26 03:09:24', '2026-12-01 03:54:47', NULL),
(44, 'sedotan', 'kemasan', 'pcs', 'pack', 250.000, 100.00, 50.000, 247.000, 0.000, 80.0000, 1, '2026-11-26 03:11:25', '2026-12-01 03:54:47', NULL),
(105, 'nanas', 'buah', 'g', 'kg', 1000.000, 50.00, 500.000, 5000.000, 0.000, 15.0000, 1, '2026-11-30 03:20:14', '2026-11-30 03:20:14', NULL),
(109, 'jambu biji', 'buah', 'g', 'kg', 1000.000, 60.00, 500.000, 4000.000, 0.000, 20.0000, 1, '2026-11-30 03:21:05', '2026-11-30 03:21:05', NULL),
(113, 'jeruk nipis', 'buah', 'g', 'kg', 1000.000, 45.00, 500.000, 4000.000, 0.000, 12.0000, 1, '2026-11-30 03:22:13', '2026-11-30 03:22:13', NULL),
(114, 'tomat', 'buah', 'g', 'kg', 1000.000, 65.00, 500.000, 4000.000, 0.000, 10.0000, 1, '2026-11-30 03:25:29', '2026-11-30 03:25:29', NULL),
(115, 'sirsak', 'buah', 'g', 'kg', 1000.000, 45.00, 500.000, 3000.000, 0.000, 20.0000, 1, '2026-11-30 03:26:17', '2026-11-30 03:26:17', NULL),
(120, 'wortel', 'buah', 'g', 'kg', 1000.000, 55.00, 500.000, 4000.000, 0.000, 15.0000, 1, '2026-11-30 03:27:36', '2026-11-30 03:27:36', NULL),
(121, 'timun', 'buah', 'g', 'kg', 1000.000, 65.00, 500.000, 3000.000, 0.000, 10.0000, 1, '2026-11-30 03:28:30', '2026-11-30 03:28:30', NULL),
(122, 'buah naga', 'buah', 'g', 'kg', 1000.000, 65.00, 500.000, 4000.000, 0.000, 25.0000, 1, '2026-11-30 03:29:17', '2026-11-30 03:29:17', NULL),
(123, 'melon', 'buah', 'g', 'kg', 1000.000, 45.00, 500.000, 4000.000, 0.000, 25.0000, 1, '2026-11-30 03:41:16', '2026-11-30 03:41:16', NULL),
(155, 'mangga', 'buah', 'g', 'kg', 1000.000, 50.00, 500.000, 3820.000, 0.000, 20.0000, 1, '2026-11-30 03:42:23', '2026-12-01 03:54:47', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1796097213),
('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1796097213;', 1796097213);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cadangan_bahan`
--

CREATE TABLE `cadangan_bahan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pesanan_id` bigint(20) UNSIGNED NOT NULL,
  `bahan_id` bigint(20) UNSIGNED NOT NULL,
  `jumlah` decimal(14,3) NOT NULL,
  `status` enum('aktif','dilepas','terpakai') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `cadangan_bahan`
--

INSERT INTO `cadangan_bahan` (`id`, `pesanan_id`, `bahan_id`, `jumlah`, `status`, `created_at`, `updated_at`) VALUES
(357, 728, 15, 1.000, 'terpakai', '2026-11-30 12:20:20', '2026-11-30 12:24:54'),
(358, 728, 16, 10.000, 'terpakai', '2026-11-30 12:20:20', '2026-11-30 12:24:54'),
(359, 728, 44, 1.000, 'terpakai', '2026-11-30 12:20:20', '2026-11-30 12:24:54'),
(360, 728, 155, 90.000, 'terpakai', '2026-11-30 12:20:20', '2026-11-30 12:24:54'),
(361, 729, 15, 1.000, 'terpakai', '2026-12-01 03:53:42', '2026-12-01 03:54:47'),
(362, 729, 16, 10.000, 'terpakai', '2026-12-01 03:53:42', '2026-12-01 03:54:47'),
(363, 729, 44, 1.000, 'terpakai', '2026-12-01 03:53:42', '2026-12-01 03:54:47'),
(364, 729, 155, 90.000, 'terpakai', '2026-12-01 03:53:42', '2026-12-01 03:54:47'),
(365, 729, 15, 1.000, 'terpakai', '2026-12-01 03:53:42', '2026-12-01 03:54:47'),
(366, 729, 16, 10.000, 'terpakai', '2026-12-01 03:53:42', '2026-12-01 03:54:47'),
(367, 729, 30, 90.000, 'terpakai', '2026-12-01 03:53:42', '2026-12-01 03:54:47'),
(368, 729, 44, 1.000, 'terpakai', '2026-12-01 03:53:42', '2026-12-01 03:54:47');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gaji_karyawan`
--

CREATE TABLE `gaji_karyawan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `bulan` tinyint(3) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `jumlah` bigint(20) UNSIGNED NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `dicatat_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gaji_karyawan`
--

INSERT INTO `gaji_karyawan` (`id`, `bulan`, `tahun`, `jumlah`, `keterangan`, `dicatat_oleh`, `created_at`, `updated_at`) VALUES
(62, 12, 2026, 2000000, 'Gaji karyawan December 2026', 1, '2026-12-01 04:01:00', '2026-12-01 04:01:00');

-- --------------------------------------------------------

--
-- Table structure for table `gambar_produk`
--

CREATE TABLE `gambar_produk` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `produk_id` bigint(20) UNSIGNED NOT NULL,
  `path` varchar(255) NOT NULL,
  `urutan` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `item_pesanan`
--

CREATE TABLE `item_pesanan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pesanan_id` bigint(20) UNSIGNED NOT NULL,
  `produk_id` bigint(20) UNSIGNED DEFAULT NULL,
  `varian_id` bigint(20) UNSIGNED DEFAULT NULL,
  `nama_produk` varchar(150) NOT NULL,
  `nama_varian` varchar(50) DEFAULT NULL,
  `harga` bigint(20) UNSIGNED NOT NULL,
  `jumlah` int(10) UNSIGNED NOT NULL,
  `subtotal` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `resep_id` bigint(20) UNSIGNED DEFAULT NULL,
  `hpp_bahan` decimal(14,2) DEFAULT NULL,
  `hpp_kemasan` decimal(14,2) DEFAULT NULL,
  `detail_mix` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`detail_mix`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `item_pesanan`
--

INSERT INTO `item_pesanan` (`id`, `pesanan_id`, `produk_id`, `varian_id`, `nama_produk`, `nama_varian`, `harga`, `jumlah`, `subtotal`, `created_at`, `updated_at`, `deleted_at`, `resep_id`, `hpp_bahan`, `hpp_kemasan`, `detail_mix`) VALUES
(318, 728, 1237, 1238, 'jus mangga', 'Reguler', 8000, 1, 8000, '2026-11-30 12:20:20', '2026-11-30 12:20:20', NULL, 1268, 1850.00, 280.00, NULL),
(319, 729, 1237, 1238, 'jus mangga', 'Reguler', 8000, 1, 8000, '2026-12-01 03:53:42', '2026-12-01 03:53:42', NULL, 1268, 1850.00, 280.00, NULL),
(320, 729, 1238, 1239, 'jus semangka', 'Reguler', 7000, 1, 7000, '2026-12-01 03:53:42', '2026-12-01 03:53:42', NULL, 1269, 1400.00, 280.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jurnal`
--

CREATE TABLE `jurnal` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nomor` varchar(30) NOT NULL,
  `tanggal` date NOT NULL,
  `periode` char(7) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `rujukan_tipe` varchar(30) DEFAULT NULL,
  `rujukan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `koreksi_dari_id` bigint(20) UNSIGNED DEFAULT NULL,
  `dibuat_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jurnal_baris`
--

CREATE TABLE `jurnal_baris` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `jurnal_id` bigint(20) UNSIGNED NOT NULL,
  `akun_id` bigint(20) UNSIGNED NOT NULL,
  `debit` decimal(16,2) NOT NULL DEFAULT 0.00,
  `kredit` decimal(16,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kas_transaksi`
--

CREATE TABLE `kas_transaksi` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `shift_id` bigint(20) UNSIGNED NOT NULL,
  `jenis` enum('masuk','keluar') NOT NULL,
  `jumlah` bigint(20) UNSIGNED NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `pengguna_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id`, `nama`, `slug`, `aktif`, `created_at`, `updated_at`, `deleted_at`) VALUES
(180, 'jus buah', 'jus-buah', 1, '2026-11-24 07:56:32', '2026-11-24 07:56:32', NULL),
(216, 'jus', 'jus', 1, '2026-11-24 08:37:11', '2026-11-24 08:37:11', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pengguna_id` bigint(20) UNSIGNED DEFAULT NULL,
  `aksi` varchar(50) NOT NULL,
  `tipe_objek` varchar(50) DEFAULT NULL,
  `id_objek` bigint(20) UNSIGNED DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `nilai_sebelum` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`nilai_sebelum`)),
  `nilai_sesudah` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`nilai_sesudah`)),
  `alasan` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id`, `pengguna_id`, `aksi`, `tipe_objek`, `id_objek`, `deskripsi`, `nilai_sebelum`, `nilai_sesudah`, `alasan`, `ip_address`, `created_at`) VALUES
(302, NULL, 'pesanan_online_baru', 'pesanan', 728, 'Pesanan online baru dibuat: OMYU-ORD-20261130-TZC1 oleh abid total Rp 8.000', NULL, NULL, NULL, NULL, '2026-11-30 12:20:20'),
(303, NULL, 'konfirmasi_pembayaran_pembeli', 'pesanan', 728, 'Pembeli abid mengonfirmasi pembayaran untuk OMYU-ORD-20261130-TZC1.', NULL, NULL, NULL, NULL, '2026-11-30 12:20:31'),
(304, 2, 'verifikasi_pembayaran', 'pesanan', 728, 'Staf Budi mengonfirmasi pembayaran pesanan OMYU-ORD-20261130-TZC1', '{\"status_pembayaran\":\"menunggu\",\"status_pesanan\":\"menunggu_verifikasi\"}', '{\"status_pembayaran\":\"lunas\",\"status_pesanan\":\"dikonfirmasi\"}', NULL, '127.0.0.1', '2026-11-30 12:24:41'),
(305, 2, 'update_status_pesanan', 'pesanan', 728, 'Mengubah status pesanan OMYU-ORD-20261130-TZC1 dari dikonfirmasi ke diproses', '{\"status_pesanan\":\"dikonfirmasi\"}', '{\"status_pesanan\":\"diproses\"}', NULL, '127.0.0.1', '2026-11-30 12:24:45'),
(306, 2, 'update_status_pesanan', 'pesanan', 728, 'Mengubah status pesanan OMYU-ORD-20261130-TZC1 dari diproses ke siap_diambil', '{\"status_pesanan\":\"diproses\"}', '{\"status_pesanan\":\"siap_diambil\"}', NULL, '127.0.0.1', '2026-11-30 12:24:49'),
(307, 2, 'penyelesaian_pesanan', 'pesanan', 728, 'Mengubah status pesanan OMYU-ORD-20261130-TZC1 dari siap_diambil ke selesai', '{\"status_pesanan\":\"siap_diambil\"}', '{\"status_pesanan\":\"selesai\"}', NULL, '127.0.0.1', '2026-11-30 12:24:54'),
(308, NULL, 'pesanan_online_baru', 'pesanan', 729, 'Pesanan online baru dibuat: OMYU-ORD-20261201-ENVF oleh abid total Rp 15.000', NULL, NULL, NULL, NULL, '2026-12-01 03:53:42'),
(309, NULL, 'konfirmasi_pembayaran_pembeli', 'pesanan', 729, 'Pembeli abid mengonfirmasi pembayaran untuk OMYU-ORD-20261201-ENVF.', NULL, NULL, NULL, NULL, '2026-12-01 03:53:49'),
(310, 2, 'verifikasi_pembayaran', 'pesanan', 729, 'Staf Budi mengonfirmasi pembayaran pesanan OMYU-ORD-20261201-ENVF', '{\"status_pembayaran\":\"menunggu\",\"status_pesanan\":\"menunggu_verifikasi\"}', '{\"status_pembayaran\":\"lunas\",\"status_pesanan\":\"dikonfirmasi\"}', NULL, '127.0.0.1', '2026-12-01 03:54:25'),
(311, 2, 'update_status_pesanan', 'pesanan', 729, 'Mengubah status pesanan OMYU-ORD-20261201-ENVF dari dikonfirmasi ke diproses', '{\"status_pesanan\":\"dikonfirmasi\"}', '{\"status_pesanan\":\"diproses\"}', NULL, '127.0.0.1', '2026-12-01 03:54:35'),
(312, 2, 'update_status_pesanan', 'pesanan', 729, 'Mengubah status pesanan OMYU-ORD-20261201-ENVF dari diproses ke siap_diambil', '{\"status_pesanan\":\"diproses\"}', '{\"status_pesanan\":\"siap_diambil\"}', NULL, '127.0.0.1', '2026-12-01 03:54:40'),
(313, 2, 'penyelesaian_pesanan', 'pesanan', 729, 'Mengubah status pesanan OMYU-ORD-20261201-ENVF dari siap_diambil ke selesai', '{\"status_pesanan\":\"siap_diambil\"}', '{\"status_pesanan\":\"selesai\"}', NULL, '127.0.0.1', '2026-12-01 03:54:47'),
(314, 1, 'gaji_karyawan_input', 'gaji_karyawan', 61, 'Admin Admin OMYU mencatat gaji karyawan December 2026 sebesar Rp 2.000', NULL, NULL, NULL, '127.0.0.1', '2026-12-01 04:00:02'),
(315, 1, 'gaji_karyawan_input', 'gaji_karyawan', 62, 'Admin Admin OMYU mencatat gaji karyawan December 2026 sebesar Rp 2.000.000', NULL, NULL, NULL, '127.0.0.1', '2026-12-01 04:01:00');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_18_085815_add_barcode_to_produk_table', 1),
(5, '2026_11_18_085901_backfill_barcode_produk', 1),
(6, '2026_11_21_130000_add_foto_to_pengguna_table', 2),
(7, '2026_11_23_124048_add_device_token_to_pesanan_table', 2),
(8, '2026_11_23_124834_create_pelanggans_table', 3),
(9, '2026_11_23_124845_add_pelanggan_id_to_pesanan_table', 3),
(10, '2026_11_23_125511_add_password_to_pelanggan_table', 4),
(11, '2026_11_26_100511_create_ulasan_table', 5),
(12, '2026_11_29_065952_create_gaji_karyawan_table', 6),
(13, '2026_11_30_103402_add_flags_to_produk_table', 7),
(14, '2026_11_30_103403_add_detail_mix_to_item_pesanan_table', 7),
(15, '2026_11_30_105413_add_mode_buah_to_varian_produk_table', 8);

-- --------------------------------------------------------

--
-- Table structure for table `opname`
--

CREATE TABLE `opname` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `petugas_id` bigint(20) UNSIGNED DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `opname_item`
--

CREATE TABLE `opname_item` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `opname_id` bigint(20) UNSIGNED NOT NULL,
  `bahan_id` bigint(20) UNSIGNED NOT NULL,
  `stok_sistem` decimal(14,3) NOT NULL,
  `stok_fisik` decimal(14,3) NOT NULL,
  `selisih` decimal(14,3) NOT NULL,
  `nilai_selisih` decimal(16,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `telepon` varchar(20) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pemasok`
--

CREATE TABLE `pemasok` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pesanan_id` bigint(20) UNSIGNED NOT NULL,
  `gerbang` varchar(30) NOT NULL DEFAULT 'manual',
  `referensi_gerbang` varchar(100) DEFAULT NULL,
  `metode` varchar(50) DEFAULT NULL,
  `bukti_path` varchar(255) DEFAULT NULL,
  `jumlah` bigint(20) UNSIGNED NOT NULL,
  `status` enum('menunggu','menunggu_verifikasi','lunas','ditolak','kedaluwarsa','gagal','dikembalikan') NOT NULL DEFAULT 'menunggu',
  `dibayar_pada` datetime DEFAULT NULL,
  `data_mentah` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data_mentah`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `biaya_transaksi` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `diverifikasi_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `diverifikasi_pada` datetime DEFAULT NULL,
  `catatan_verifikasi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id`, `pesanan_id`, `gerbang`, `referensi_gerbang`, `metode`, `bukti_path`, `jumlah`, `status`, `dibayar_pada`, `data_mentah`, `created_at`, `updated_at`, `deleted_at`, `biaya_transaksi`, `diverifikasi_oleh`, `diverifikasi_pada`, `catatan_verifikasi`) VALUES
(259, 728, 'manual', NULL, 'qris', 'bukti_bayar/BSFupxjHgA8nfqS12DtoopBQt4mf6VijWa6uKVG0.jpg', 8000, 'lunas', '2026-11-30 19:24:41', NULL, '2026-11-30 12:20:20', '2026-11-30 12:24:41', NULL, 0, 2, '2026-11-30 19:24:41', 'Diverifikasi oleh staf'),
(260, 729, 'manual', NULL, 'qris', 'bukti_bayar/RMSoquur7T5cC7z6tg8UaC4BBimB2l53BddpzM4s.jpg', 15000, 'lunas', '2026-12-01 10:54:25', NULL, '2026-12-01 03:53:42', '2026-12-01 03:54:25', NULL, 0, 2, '2026-12-01 10:54:25', 'Diverifikasi oleh staf');

-- --------------------------------------------------------

--
-- Table structure for table `pembelian_bahan`
--

CREATE TABLE `pembelian_bahan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tanggal_beli` date NOT NULL,
  `bahan_id` bigint(20) UNSIGNED NOT NULL,
  `pemasok_id` bigint(20) UNSIGNED DEFAULT NULL,
  `jumlah_beli` decimal(14,3) NOT NULL,
  `satuan_beli` varchar(20) NOT NULL,
  `total_harga` bigint(20) UNSIGNED NOT NULL,
  `rendemen_dipakai` decimal(5,2) NOT NULL DEFAULT 100.00,
  `jumlah_bersih` decimal(14,3) NOT NULL,
  `biaya_per_satuan` decimal(14,4) NOT NULL,
  `cara_bayar` enum('tunai','bank','utang') NOT NULL DEFAULT 'tunai',
  `kedaluwarsa_pada` date DEFAULT NULL,
  `dicatat_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan`
--

CREATE TABLE `pengaturan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kunci` varchar(60) NOT NULL,
  `nilai` text DEFAULT NULL,
  `keterangan` varchar(150) DEFAULT NULL,
  `diubah_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengaturan`
--

INSERT INTO `pengaturan` (`id`, `kunci`, `nilai`, `keterangan`, `diubah_oleh`, `created_at`, `updated_at`) VALUES
(1, 'nama_usaha', 'OMYU', 'Nama usaha', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(2, 'jam_buka', NULL, 'Jam buka (HH:MM)', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(3, 'jam_tutup', NULL, 'Jam tutup (HH:MM)', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(4, 'persiapan_menit', NULL, 'Waktu persiapan minimum sebelum jam ambil', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(5, 'durasi_rentang_menit', NULL, 'Lebar satu rentang jam pengambilan', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(6, 'kapasitas_cup_per_rentang', NULL, 'Kapasitas pesanan (cup) per rentang jam', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(7, 'batas_bayar_menit', NULL, 'Batas waktu pembayaran pesanan online', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(8, 'ambang_stok_cup', NULL, 'Peringatan stok menipis (dalam cup)', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(9, 'tarif_biaya_qris_persen', NULL, 'Tarif biaya transaksi QRIS/dompet digital (%)', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(10, 'pakai_kode_unik', '0', '1 = tambah kode unik 3 digit pada nominal', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(11, 'qris_gambar', NULL, 'Path gambar QRIS yang diunggah owner', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(12, 'bank_nama', NULL, 'Nama bank untuk transfer', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(13, 'bank_rekening', NULL, 'Nomor rekening', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(14, 'bank_atas_nama', NULL, 'Nama pemilik rekening', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(15, 'mekanisme_persetujuan', 'langsung', 'langsung | persetujuan_owner (perubahan harga/resep)', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(16, 'pajak_daerah_aktif', '0', '1 = pajak daerah berlaku', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33'),
(17, 'harga_termasuk_pajak', '1', '1 = harga tampil sudah termasuk pajak', NULL, '2026-11-10 01:51:33', '2026-11-10 01:51:33');

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `peran` enum('admin','karyawan') NOT NULL DEFAULT 'karyawan',
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `bisa_lihat_hpp` tinyint(1) NOT NULL DEFAULT 0,
  `telepon` varchar(20) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id`, `nama`, `email`, `password`, `peran`, `aktif`, `bisa_lihat_hpp`, `telepon`, `foto`, `remember_token`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Admin OMYU', 'admin@omyu.test', '$2y$12$4z5vlWXSeBm9gDIqsL71N.zCH9rXsAG0zHj0Mne/vPXL8ZBuSAb9e', 'admin', 1, 0, '085807106570', NULL, 'HXRpBKYS8V07XabZ2JNf2PI2Oge50Smt1L8fFMq1NgoXJbEMd9Jidg3evGv5', '2026-11-01 07:54:03', '2026-11-22 02:06:00', NULL),
(2, 'Budi', 'budi@omyu.test', '$2y$12$YM87AsU/W4VyrM/ljLEgxeaxu62Q8oWs7bwTvt3tUaSp8LBsvZ9XS', 'karyawan', 1, 0, '081234567890', NULL, '4RVnfYEc3L7LXF588afZAe16s5BUf0Bs0Xw1xZKvuReEDKSk5T3bZrBzML5n', '2026-11-09 03:23:35', '2026-11-09 03:23:35', NULL),
(3, 'Siti', 'siti@omyu.test', '$2y$12$Eg63F494Cnwtc/q1FnDqCOiKeSIA/cEyG2MydxiFjd20KFA4JMyK6', 'karyawan', 1, 0, NULL, NULL, NULL, '2026-11-09 03:23:35', '2026-11-09 03:23:35', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pergerakan_stok`
--

CREATE TABLE `pergerakan_stok` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `bahan_id` bigint(20) UNSIGNED NOT NULL,
  `jenis` enum('pembelian','pemakaian_resep','pemakaian_lain','rusak','opname','penyesuaian') NOT NULL,
  `jumlah` decimal(14,3) NOT NULL,
  `nilai` decimal(16,2) NOT NULL DEFAULT 0.00,
  `stok_setelah` decimal(14,3) NOT NULL,
  `biaya_rata_rata_setelah` decimal(14,4) NOT NULL,
  `rujukan_tipe` varchar(30) DEFAULT NULL,
  `rujukan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pengguna_id` bigint(20) UNSIGNED DEFAULT NULL,
  `alasan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pergerakan_stok`
--

INSERT INTO `pergerakan_stok` (`id`, `bahan_id`, `jenis`, `jumlah`, `nilai`, `stok_setelah`, `biaya_rata_rata_setelah`, `rujukan_tipe`, `rujukan_id`, `pengguna_id`, `alasan`, `created_at`) VALUES
(305, 15, 'pemakaian_resep', -1.000, 200.00, 199.000, 200.0000, 'pesanan', 728, 2, 'Resep pesanan OMYU-ORD-20261130-TZC1', NULL),
(306, 16, 'pemakaian_resep', -10.000, 50.00, 4990.000, 5.0000, 'pesanan', 728, 2, 'Resep pesanan OMYU-ORD-20261130-TZC1', NULL),
(307, 44, 'pemakaian_resep', -1.000, 80.00, 249.000, 80.0000, 'pesanan', 728, 2, 'Resep pesanan OMYU-ORD-20261130-TZC1', NULL),
(308, 155, 'pemakaian_resep', -90.000, 1800.00, 3910.000, 20.0000, 'pesanan', 728, 2, 'Resep pesanan OMYU-ORD-20261130-TZC1', NULL),
(309, 15, 'pemakaian_resep', -1.000, 200.00, 198.000, 200.0000, 'pesanan', 729, 2, 'Resep pesanan OMYU-ORD-20261201-ENVF', NULL),
(310, 16, 'pemakaian_resep', -10.000, 50.00, 4980.000, 5.0000, 'pesanan', 729, 2, 'Resep pesanan OMYU-ORD-20261201-ENVF', NULL),
(311, 44, 'pemakaian_resep', -1.000, 80.00, 248.000, 80.0000, 'pesanan', 729, 2, 'Resep pesanan OMYU-ORD-20261201-ENVF', NULL),
(312, 155, 'pemakaian_resep', -90.000, 1800.00, 3820.000, 20.0000, 'pesanan', 729, 2, 'Resep pesanan OMYU-ORD-20261201-ENVF', NULL),
(313, 15, 'pemakaian_resep', -1.000, 200.00, 197.000, 200.0000, 'pesanan', 729, 2, 'Resep pesanan OMYU-ORD-20261201-ENVF', NULL),
(314, 16, 'pemakaian_resep', -10.000, 50.00, 4970.000, 5.0000, 'pesanan', 729, 2, 'Resep pesanan OMYU-ORD-20261201-ENVF', NULL),
(315, 30, 'pemakaian_resep', -90.000, 1350.00, 14910.000, 15.0000, 'pesanan', 729, 2, 'Resep pesanan OMYU-ORD-20261201-ENVF', NULL),
(316, 44, 'pemakaian_resep', -1.000, 80.00, 247.000, 80.0000, 'pesanan', 729, 2, 'Resep pesanan OMYU-ORD-20261201-ENVF', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `periode_akuntansi`
--

CREATE TABLE `periode_akuntansi` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `periode` char(7) NOT NULL,
  `status` enum('buka','kunci') NOT NULL DEFAULT 'buka',
  `dikunci_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `dikunci_pada` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kode_pesanan` varchar(30) NOT NULL,
  `token_akses` char(64) NOT NULL,
  `device_token` varchar(80) DEFAULT NULL,
  `pelanggan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `jenis` enum('online','langsung') NOT NULL DEFAULT 'online',
  `nama_pembeli` varchar(100) DEFAULT NULL,
  `telepon_pembeli` varchar(20) DEFAULT NULL,
  `email_pembeli` varchar(150) DEFAULT NULL,
  `alamat_pengiriman` text DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `subtotal` bigint(20) UNSIGNED NOT NULL,
  `ongkir` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `total` bigint(20) UNSIGNED NOT NULL,
  `metode_bayar` enum('qris','transfer','tunai','bayar_ditempat') DEFAULT NULL,
  `kode_unik` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `status_pembayaran` enum('menunggu','lunas','kedaluwarsa','gagal','dikembalikan') NOT NULL DEFAULT 'menunggu',
  `status_pesanan` enum('menunggu_pembayaran','menunggu_verifikasi','dikonfirmasi','diproses','siap_diambil','selesai','dibatalkan','kedaluwarsa') NOT NULL DEFAULT 'menunggu_pembayaran',
  `kedaluwarsa_pada` datetime DEFAULT NULL,
  `dibayar_pada` datetime DEFAULT NULL,
  `ditangani_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `nomor_resi` varchar(60) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `jadwal_ambil_mulai` datetime DEFAULT NULL,
  `jadwal_ambil_selesai` datetime DEFAULT NULL,
  `uang_diterima` bigint(20) UNSIGNED DEFAULT NULL,
  `kembalian` bigint(20) UNSIGNED DEFAULT NULL,
  `shift_id` bigint(20) UNSIGNED DEFAULT NULL,
  `alasan_batal` varchar(255) DEFAULT NULL,
  `diselesaikan_pada` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id`, `kode_pesanan`, `token_akses`, `device_token`, `pelanggan_id`, `jenis`, `nama_pembeli`, `telepon_pembeli`, `email_pembeli`, `alamat_pengiriman`, `catatan`, `subtotal`, `ongkir`, `total`, `metode_bayar`, `kode_unik`, `status_pembayaran`, `status_pesanan`, `kedaluwarsa_pada`, `dibayar_pada`, `ditangani_oleh`, `nomor_resi`, `created_at`, `updated_at`, `deleted_at`, `jadwal_ambil_mulai`, `jadwal_ambil_selesai`, `uang_diterima`, `kembalian`, `shift_id`, `alasan_batal`, `diselesaikan_pada`) VALUES
(728, 'OMYU-ORD-20261130-TZC1', '78b8bf99a9e0ba1c5849ef3869beeb52201d4f7a095127d05798d6634754923e', '0ca857aeaa6f19c673b93ef58aad1a4882f7ca65c2c13dc37ebe4af0757e66bd', NULL, 'online', 'abid', '0979', NULL, 'Ambil Sendiri di Outlet (Self Pickup)', 'Jadwal Ambil: 2026-11-30 pukul 15.30-16.00 WIB', 8000, 0, 8000, 'qris', 0, 'lunas', 'selesai', '2026-11-30 21:20:20', '2026-11-30 19:24:41', 2, NULL, '2026-11-30 12:20:20', '2026-11-30 12:24:54', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-30 19:24:54'),
(729, 'OMYU-ORD-20261201-ENVF', 'a59e1d4411ff1e0edea172c8f9c16fb0f8e39f2a58d82a34cb4802fee54a6596', '91af36f991835c5b3bf6941156ce77aba7ec00af72af5eba6f119c1e2c41a788', NULL, 'online', 'abid', '080181', NULL, 'Ambil Sendiri di Outlet (Self Pickup)', 'Jadwal Ambil: 2026-12-01 pukul 15.30-16.00 WIB', 15000, 0, 15000, 'qris', 0, 'lunas', 'selesai', '2026-12-01 12:53:42', '2026-12-01 10:54:25', 2, NULL, '2026-12-01 03:53:42', '2026-12-01 03:54:47', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-01 10:54:47');

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

CREATE TABLE `produk` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kategori_id` bigint(20) UNSIGNED DEFAULT NULL,
  `nama` varchar(150) NOT NULL,
  `slug` varchar(170) NOT NULL,
  `barcode` varchar(64) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` bigint(20) UNSIGNED NOT NULL,
  `stok` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `berat_gram` int(10) UNSIGNED DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `bisa_dicampur` tinyint(1) NOT NULL DEFAULT 0,
  `mix_dinamis` tinyint(1) NOT NULL DEFAULT 0,
  `dibuat_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `diubah_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`id`, `kategori_id`, `nama`, `slug`, `barcode`, `deskripsi`, `harga`, `stok`, `berat_gram`, `gambar`, `aktif`, `bisa_dicampur`, `mix_dinamis`, `dibuat_oleh`, `diubah_oleh`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1237, 216, 'jus mangga', 'jus-mangga-gn6yqq', NULL, NULL, 8000, 39, 100, 'menu/jus-mangga-gn6yqq-1ixxih6yhd.webp', 1, 0, 0, 1, 1, '2026-11-30 12:19:16', '2026-12-01 03:54:47', NULL),
(1238, 216, 'jus semangka', 'jus-semangka-di6npj', NULL, NULL, 7000, 157, 100, 'menu/jus-semangka-di6npj-azejkhrsyr.webp', 1, 0, 0, 1, 1, '2026-11-30 12:22:12', '2026-12-01 03:54:47', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `resep`
--

CREATE TABLE `resep` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `varian_id` bigint(20) UNSIGNED NOT NULL,
  `versi` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `berlaku_mulai` datetime NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `alasan_perubahan` varchar(255) DEFAULT NULL,
  `dibuat_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `resep`
--

INSERT INTO `resep` (`id`, `varian_id`, `versi`, `berlaku_mulai`, `aktif`, `alasan_perubahan`, `dibuat_oleh`, `created_at`, `updated_at`) VALUES
(1268, 1238, 1, '2026-11-30 19:19:17', 1, 'Resep diperbarui dari panel admin', 1, '2026-11-30 12:19:17', '2026-11-30 12:19:17'),
(1269, 1239, 1, '2026-11-30 19:22:12', 1, 'Resep diperbarui dari panel admin', 1, '2026-11-30 12:22:12', '2026-11-30 12:22:12');

-- --------------------------------------------------------

--
-- Table structure for table `resep_bahan`
--

CREATE TABLE `resep_bahan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `resep_id` bigint(20) UNSIGNED NOT NULL,
  `bahan_id` bigint(20) UNSIGNED NOT NULL,
  `takaran` decimal(14,3) NOT NULL,
  `keterangan` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resep_bahan`
--

INSERT INTO `resep_bahan` (`id`, `resep_id`, `bahan_id`, `takaran`, `keterangan`) VALUES
(1284, 1268, 15, 1.000, NULL),
(1285, 1268, 16, 10.000, NULL),
(1286, 1268, 44, 1.000, NULL),
(1287, 1268, 155, 90.000, NULL),
(1288, 1269, 15, 1.000, NULL),
(1289, 1269, 16, 10.000, NULL),
(1290, 1269, 44, 1.000, NULL),
(1291, 1269, 30, 90.000, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_stok`
--

CREATE TABLE `riwayat_stok` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `produk_id` bigint(20) UNSIGNED NOT NULL,
  `pengguna_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pesanan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `jenis` enum('masuk','keluar_pesanan','kembali_kedaluwarsa','penyesuaian') NOT NULL,
  `jumlah` int(11) NOT NULL,
  `stok_setelah` int(10) UNSIGNED NOT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `riwayat_stok`
--

INSERT INTO `riwayat_stok` (`id`, `produk_id`, `pengguna_id`, `pesanan_id`, `jenis`, `jumlah`, `stok_setelah`, `catatan`, `created_at`, `deleted_at`) VALUES
(220, 1237, NULL, 728, 'keluar_pesanan', -1, 43, 'Pesanan online OMYU-ORD-20261130-TZC1', '2026-11-30 12:20:20', NULL),
(221, 1237, NULL, 729, 'keluar_pesanan', -1, 39, 'Pesanan online OMYU-ORD-20261201-ENVF', '2026-12-01 03:53:42', NULL),
(222, 1238, NULL, 729, 'keluar_pesanan', -1, 157, 'Pesanan online OMYU-ORD-20261201-ENVF', '2026-12-01 03:53:42', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('aPEkvTI7dylMZPXboDLgaJhGLVsZ8bkQXMEQHaKt', 1, '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64; rv:160.0) Gecko/20100101 Firefox/160.0', 'eyJfdG9rZW4iOiJmTGZ0cFRieTdlUHliZXp4ZU1wV2FESTBDMEdGaGE5N2FiVkxLclRMIiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9wYW5lbFwvYWRtaW5cL2tldWFuZ2FuXC9idWt1LWthcyIsInJvdXRlIjoicGFuZWwuYWRtaW4ua2V1YW5nYW4uYnVrdV9rYXMifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF93ZWIiOiI3Yzg4NzZjNjQ5MDg5YzI0MDYzYmZlOTE4MDgwY2RmMjU3YmIyNWZkZTI5ODY3OTVjZDM1MTBjODVjM2ZiMThlIn0=', 1796097711),
('m9ZG0tf92xKcOl5YPeAXJZvUUMVXVCH9D1tqXeOM', 2, '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64; rv:160.0) Gecko/20100101 Firefox/160.0', 'eyJfdG9rZW4iOiJid2loSTlOaUV6Nzhxa0FyNmFEUDNnQ0haVkFodmRRUW5MWWVONzZtIiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9wYW5lbFwvcGVzYW5hblwvc3RydWtcLzcyOSIsInJvdXRlIjoicGFuZWwuc3RhZi5wZXNhbmFuLnN0cnVrIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjIsInBhc3N3b3JkX2hhc2hfd2ViIjoiYTczMGZlMTEyNmUyYWMzZGMyMDVkNjVjNzViNWRmMjFlZDQzN2FjYjI3ZmU4NTMyMzMwOWRjMmY2MWNlODFjYyJ9', 1796097996),
('naM9bXDMrE3eAAQeaB2L0yNJ05f0c0Muznp3AXcv', NULL, '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64; rv:160.0) Gecko/20100101 Firefox/160.0', 'eyJfdG9rZW4iOiJ2UWNwSHJ6ck5mOGZZcFZWckNGOHVOdml0UDlMOWZDV1prUEVxaFVWIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1796097409),
('uNElMcM1sOKXS0zSaLTxtsGuhUhgmxKLZB2TEN7A', NULL, '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64; rv:160.0) Gecko/20100101 Firefox/160.0', 'eyJfdG9rZW4iOiJDRFdSaXRjWGtpaHl1aGhTZVl1a0Jjbjl5RFZSNHRKblV2MnNqemtOIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9vcmRlclwvbGFjYWsiLCJyb3V0ZSI6InBlbGFuZ2dhbi5sYWNhayJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImtvZGVfcGVzYW5hbl90ZXJha2hpciI6Ik9NWVUtT1JELTIwMjYxMjAxLUVOVkYiLCJjaGVja291dF9sYW5nc3VuZyI6eyIxMjM4XzEyMzkiOnsicHJvZHVrX2lkIjoxMjM4LCJ2YXJpYW5faWQiOjEyMzksIm5hbWFfcHJvZHVrIjoianVzIHNlbWFuZ2thIiwibmFtYV92YXJpYW4iOiJSZWd1bGVyIiwiaGFyZ2EiOjcwMDAsInF0eSI6MTUsImNhdGF0YW4iOiItIiwiZGV0YWlsX21peCI6bnVsbH19fQ==', 1796097945);

-- --------------------------------------------------------

--
-- Table structure for table `shift_kas`
--

CREATE TABLE `shift_kas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pengguna_id` bigint(20) UNSIGNED NOT NULL,
  `dibuka_pada` datetime NOT NULL,
  `ditutup_pada` datetime DEFAULT NULL,
  `modal_awal` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `penerimaan_tunai` bigint(20) UNSIGNED DEFAULT NULL,
  `pengeluaran_tunai` bigint(20) UNSIGNED DEFAULT NULL,
  `kas_seharusnya` bigint(20) DEFAULT NULL,
  `kas_fisik` bigint(20) UNSIGNED DEFAULT NULL,
  `selisih` bigint(20) DEFAULT NULL,
  `status` enum('buka','tutup') NOT NULL DEFAULT 'buka',
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ulasan`
--

CREATE TABLE `ulasan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `produk_id` bigint(20) UNSIGNED NOT NULL,
  `pesanan_id` bigint(20) UNSIGNED NOT NULL,
  `pelanggan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `device_token` varchar(80) DEFAULT NULL,
  `bintang` tinyint(3) UNSIGNED NOT NULL,
  `komentar` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `varian_produk`
--

CREATE TABLE `varian_produk` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `produk_id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(50) NOT NULL,
  `mode_buah` varchar(20) DEFAULT NULL,
  `harga` bigint(20) UNSIGNED NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `varian_produk`
--

INSERT INTO `varian_produk` (`id`, `produk_id`, `nama`, `mode_buah`, `harga`, `aktif`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1238, 1237, 'Reguler', NULL, 8000, 1, '2026-11-30 12:19:16', '2026-11-30 12:19:16', NULL),
(1239, 1238, 'Reguler', NULL, 7000, 1, '2026-11-30 12:22:12', '2026-11-30 12:22:12', NULL);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_jurnal_tidak_seimbang`
-- (See below for the actual view)
--
CREATE TABLE `v_jurnal_tidak_seimbang` (
`jurnal_id` bigint(20) unsigned
,`total_debit` decimal(38,2)
,`total_kredit` decimal(38,2)
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `akun`
--
ALTER TABLE `akun`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indexes for table `bahan`
--
ALTER TABLE `bahan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `cadangan_bahan`
--
ALTER TABLE `cadangan_bahan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cadangan_bahan` (`bahan_id`,`status`),
  ADD KEY `fk_cadangan_pesanan` (`pesanan_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indexes for table `gaji_karyawan`
--
ALTER TABLE `gaji_karyawan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `gaji_karyawan_bulan_tahun_unique` (`bulan`,`tahun`);

--
-- Indexes for table `gambar_produk`
--
ALTER TABLE `gambar_produk`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_gambar_produk` (`produk_id`);

--
-- Indexes for table `item_pesanan`
--
ALTER TABLE `item_pesanan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_item_pesanan` (`pesanan_id`),
  ADD KEY `fk_item_produk` (`produk_id`),
  ADD KEY `fk_item_varian` (`varian_id`),
  ADD KEY `fk_item_resep` (`resep_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `jurnal`
--
ALTER TABLE `jurnal`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor` (`nomor`),
  ADD KEY `idx_jurnal_periode` (`periode`),
  ADD KEY `idx_jurnal_rujukan` (`rujukan_tipe`,`rujukan_id`),
  ADD KEY `fk_jurnal_koreksi` (`koreksi_dari_id`),
  ADD KEY `fk_jurnal_pembuat` (`dibuat_oleh`);

--
-- Indexes for table `jurnal_baris`
--
ALTER TABLE `jurnal_baris`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_barisjurnal_akun` (`akun_id`),
  ADD KEY `fk_barisjurnal_jurnal` (`jurnal_id`);

--
-- Indexes for table `kas_transaksi`
--
ALTER TABLE `kas_transaksi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_kastrx_shift` (`shift_id`),
  ADD KEY `fk_kastrx_pengguna` (`pengguna_id`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_log_pengguna` (`pengguna_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `opname`
--
ALTER TABLE `opname`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_opname_petugas` (`petugas_id`);

--
-- Indexes for table `opname_item`
--
ALTER TABLE `opname_item`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_opnameitem_opname` (`opname_id`),
  ADD KEY `fk_opnameitem_bahan` (`bahan_id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pelanggan_telepon_unique` (`telepon`);

--
-- Indexes for table `pemasok`
--
ALTER TABLE `pemasok`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `referensi_gerbang` (`referensi_gerbang`),
  ADD KEY `fk_pembayaran_pesanan` (`pesanan_id`),
  ADD KEY `fk_pembayaran_verifikator` (`diverifikasi_oleh`);

--
-- Indexes for table `pembelian_bahan`
--
ALTER TABLE `pembelian_bahan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pembelian_tanggal` (`tanggal_beli`),
  ADD KEY `fk_pembelian_bahan` (`bahan_id`),
  ADD KEY `fk_pembelian_pemasok` (`pemasok_id`),
  ADD KEY `fk_pembelian_pencatat` (`dicatat_oleh`);

--
-- Indexes for table `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kunci` (`kunci`),
  ADD KEY `fk_pengaturan_pengubah` (`diubah_oleh`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_pengguna_peran` (`peran`);

--
-- Indexes for table `pergerakan_stok`
--
ALTER TABLE `pergerakan_stok`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pergerakan_bahan` (`bahan_id`,`created_at`),
  ADD KEY `idx_pergerakan_rujukan` (`rujukan_tipe`,`rujukan_id`),
  ADD KEY `fk_pergerakan_pengguna` (`pengguna_id`);

--
-- Indexes for table `periode_akuntansi`
--
ALTER TABLE `periode_akuntansi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `periode` (`periode`),
  ADD KEY `fk_periode_pengunci` (`dikunci_oleh`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_pesanan` (`kode_pesanan`),
  ADD UNIQUE KEY `token_akses` (`token_akses`),
  ADD KEY `idx_pesanan_status_bayar` (`status_pembayaran`),
  ADD KEY `idx_pesanan_status` (`status_pesanan`),
  ADD KEY `idx_pesanan_dibuat` (`created_at`),
  ADD KEY `idx_pesanan_telepon` (`telepon_pembeli`),
  ADD KEY `fk_pesanan_penangan` (`ditangani_oleh`),
  ADD KEY `idx_pesanan_jadwal` (`jadwal_ambil_mulai`),
  ADD KEY `fk_pesanan_shift` (`shift_id`),
  ADD KEY `pesanan_device_token_index` (`device_token`),
  ADD KEY `pesanan_pelanggan_id_foreign` (`pelanggan_id`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD UNIQUE KEY `produk_barcode_unique` (`barcode`),
  ADD KEY `idx_produk_aktif` (`aktif`),
  ADD KEY `fk_produk_kategori` (`kategori_id`),
  ADD KEY `fk_produk_pembuat` (`dibuat_oleh`),
  ADD KEY `fk_produk_pengubah` (`diubah_oleh`);

--
-- Indexes for table `resep`
--
ALTER TABLE `resep`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_resep_versi` (`varian_id`,`versi`),
  ADD KEY `fk_resep_pembuat` (`dibuat_oleh`);

--
-- Indexes for table `resep_bahan`
--
ALTER TABLE `resep_bahan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_resep_bahan` (`resep_id`,`bahan_id`),
  ADD KEY `fk_resepbahan_bahan` (`bahan_id`);

--
-- Indexes for table `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_riwayat_produk` (`produk_id`),
  ADD KEY `fk_riwayat_pengguna` (`pengguna_id`),
  ADD KEY `fk_riwayat_pesanan` (`pesanan_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `shift_kas`
--
ALTER TABLE `shift_kas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_shift_status` (`status`),
  ADD KEY `fk_shift_pengguna` (`pengguna_id`);

--
-- Indexes for table `ulasan`
--
ALTER TABLE `ulasan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ulasan_pesanan_produk_unik` (`pesanan_id`,`produk_id`),
  ADD KEY `ulasan_pelanggan_id_foreign` (`pelanggan_id`),
  ADD KEY `ulasan_produk_bintang_index` (`produk_id`,`bintang`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- Indexes for table `varian_produk`
--
ALTER TABLE `varian_produk`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_varian_produk` (`produk_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `akun`
--
ALTER TABLE `akun`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `bahan`
--
ALTER TABLE `bahan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1163;

--
-- AUTO_INCREMENT for table `cadangan_bahan`
--
ALTER TABLE `cadangan_bahan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=369;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gaji_karyawan`
--
ALTER TABLE `gaji_karyawan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `gambar_produk`
--
ALTER TABLE `gambar_produk`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `item_pesanan`
--
ALTER TABLE `item_pesanan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=321;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jurnal`
--
ALTER TABLE `jurnal`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jurnal_baris`
--
ALTER TABLE `jurnal_baris`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kas_transaksi`
--
ALTER TABLE `kas_transaksi`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=217;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=316;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `opname`
--
ALTER TABLE `opname`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `opname_item`
--
ALTER TABLE `opname_item`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=323;

--
-- AUTO_INCREMENT for table `pemasok`
--
ALTER TABLE `pemasok`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=261;

--
-- AUTO_INCREMENT for table `pembelian_bahan`
--
ALTER TABLE `pembelian_bahan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengaturan`
--
ALTER TABLE `pengaturan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2188;

--
-- AUTO_INCREMENT for table `pergerakan_stok`
--
ALTER TABLE `pergerakan_stok`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=317;

--
-- AUTO_INCREMENT for table `periode_akuntansi`
--
ALTER TABLE `periode_akuntansi`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=730;

--
-- AUTO_INCREMENT for table `produk`
--
ALTER TABLE `produk`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1239;

--
-- AUTO_INCREMENT for table `resep`
--
ALTER TABLE `resep`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1270;

--
-- AUTO_INCREMENT for table `resep_bahan`
--
ALTER TABLE `resep_bahan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1292;

--
-- AUTO_INCREMENT for table `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=223;

--
-- AUTO_INCREMENT for table `shift_kas`
--
ALTER TABLE `shift_kas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `ulasan`
--
ALTER TABLE `ulasan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `varian_produk`
--
ALTER TABLE `varian_produk`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1240;

-- --------------------------------------------------------

--
-- Structure for view `v_jurnal_tidak_seimbang`
--
DROP TABLE IF EXISTS `v_jurnal_tidak_seimbang`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_jurnal_tidak_seimbang`  AS SELECT `jurnal_baris`.`jurnal_id` AS `jurnal_id`, sum(`jurnal_baris`.`debit`) AS `total_debit`, sum(`jurnal_baris`.`kredit`) AS `total_kredit` FROM `jurnal_baris` GROUP BY `jurnal_baris`.`jurnal_id` HAVING sum(`jurnal_baris`.`debit`) <> sum(`jurnal_baris`.`kredit`) ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cadangan_bahan`
--
ALTER TABLE `cadangan_bahan`
  ADD CONSTRAINT `fk_cadangan_bahan` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`),
  ADD CONSTRAINT `fk_cadangan_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `gambar_produk`
--
ALTER TABLE `gambar_produk`
  ADD CONSTRAINT `fk_gambar_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `item_pesanan`
--
ALTER TABLE `item_pesanan`
  ADD CONSTRAINT `fk_item_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_item_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_item_resep` FOREIGN KEY (`resep_id`) REFERENCES `resep` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_item_varian` FOREIGN KEY (`varian_id`) REFERENCES `varian_produk` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `jurnal`
--
ALTER TABLE `jurnal`
  ADD CONSTRAINT `fk_jurnal_koreksi` FOREIGN KEY (`koreksi_dari_id`) REFERENCES `jurnal` (`id`),
  ADD CONSTRAINT `fk_jurnal_pembuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `jurnal_baris`
--
ALTER TABLE `jurnal_baris`
  ADD CONSTRAINT `fk_barisjurnal_akun` FOREIGN KEY (`akun_id`) REFERENCES `akun` (`id`),
  ADD CONSTRAINT `fk_barisjurnal_jurnal` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kas_transaksi`
--
ALTER TABLE `kas_transaksi`
  ADD CONSTRAINT `fk_kastrx_pengguna` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_kastrx_shift` FOREIGN KEY (`shift_id`) REFERENCES `shift_kas` (`id`);

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `fk_log_pengguna` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `opname`
--
ALTER TABLE `opname`
  ADD CONSTRAINT `fk_opname_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `opname_item`
--
ALTER TABLE `opname_item`
  ADD CONSTRAINT `fk_opnameitem_bahan` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`),
  ADD CONSTRAINT `fk_opnameitem_opname` FOREIGN KEY (`opname_id`) REFERENCES `opname` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pembayaran_verifikator` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pembelian_bahan`
--
ALTER TABLE `pembelian_bahan`
  ADD CONSTRAINT `fk_pembelian_bahan` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`),
  ADD CONSTRAINT `fk_pembelian_pemasok` FOREIGN KEY (`pemasok_id`) REFERENCES `pemasok` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pembelian_pencatat` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD CONSTRAINT `fk_pengaturan_pengubah` FOREIGN KEY (`diubah_oleh`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pergerakan_stok`
--
ALTER TABLE `pergerakan_stok`
  ADD CONSTRAINT `fk_pergerakan_bahan` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`),
  ADD CONSTRAINT `fk_pergerakan_pengguna` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `periode_akuntansi`
--
ALTER TABLE `periode_akuntansi`
  ADD CONSTRAINT `fk_periode_pengunci` FOREIGN KEY (`dikunci_oleh`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_penangan` FOREIGN KEY (`ditangani_oleh`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pesanan_shift` FOREIGN KEY (`shift_id`) REFERENCES `shift_kas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pesanan_pelanggan_id_foreign` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `produk`
--
ALTER TABLE `produk`
  ADD CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_produk_pembuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_produk_pengubah` FOREIGN KEY (`diubah_oleh`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `resep`
--
ALTER TABLE `resep`
  ADD CONSTRAINT `fk_resep_pembuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_resep_varian` FOREIGN KEY (`varian_id`) REFERENCES `varian_produk` (`id`);

--
-- Constraints for table `resep_bahan`
--
ALTER TABLE `resep_bahan`
  ADD CONSTRAINT `fk_resepbahan_bahan` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`),
  ADD CONSTRAINT `fk_resepbahan_resep` FOREIGN KEY (`resep_id`) REFERENCES `resep` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  ADD CONSTRAINT `fk_riwayat_pengguna` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_riwayat_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_riwayat_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `shift_kas`
--
ALTER TABLE `shift_kas`
  ADD CONSTRAINT `fk_shift_pengguna` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`);

--
-- Constraints for table `ulasan`
--
ALTER TABLE `ulasan`
  ADD CONSTRAINT `ulasan_pelanggan_id_foreign` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ulasan_pesanan_id_foreign` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ulasan_produk_id_foreign` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `varian_produk`
--
ALTER TABLE `varian_produk`
  ADD CONSTRAINT `fk_varian_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
