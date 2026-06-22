-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jun 16, 2026 at 12:24 PM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mie_ayam`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id` int NOT NULL,
  `transaksi_id` varchar(10) NOT NULL,
  `menu_id` varchar(10) NOT NULL,
  `jumlah` int NOT NULL,
  `harga_satuan` int NOT NULL,
  `subtotal` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id` varchar(10) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `harga` int NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `kategori` enum('makanan','minuman','tambahan') NOT NULL,
  `status_stok` enum('tersedia','habis') DEFAULT 'tersedia',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id`, `nama_menu`, `harga`, `gambar`, `kategori`, `status_stok`, `updated_at`) VALUES
('esjrk1', 'Es Jeruk', 5000, NULL, 'minuman', 'habis', '2026-06-16 09:38:33'),
('esth1', 'Es Teh Manis', 4000, NULL, 'minuman', 'tersedia', '2026-06-13 12:24:40'),
('krpk1', 'Kerupuk Pangsit Extra', 2000, NULL, 'tambahan', 'tersedia', '2026-06-13 12:24:40'),
('miym2', 'Mie Ayam Bakso', 17000, NULL, 'makanan', 'tersedia', '2026-06-13 12:24:40'),
('miym3', 'Mie Ayam Ceker', 14000, 'menu_6a310373bc129.jpg', 'makanan', 'tersedia', '2026-06-16 08:04:03'),
('miym4', 'Mie Ayam', 15000, NULL, 'makanan', 'tersedia', '2026-06-16 07:59:58'),
('miym5', 'Mie Ayam Biasa', 11000, 'menu_6a31029106220.jpg', 'makanan', 'tersedia', '2026-06-16 08:00:17');

-- --------------------------------------------------------

--
-- Table structure for table `pengeluaran`
--

CREATE TABLE `pengeluaran` (
  `id` varchar(10) NOT NULL,
  `tanggal` date NOT NULL,
  `kategori_pengeluaran` enum('bahan_baku','operasional','gaji','lainnya') NOT NULL,
  `nominal` int NOT NULL,
  `keterangan` text NOT NULL,
  `user_id` varchar(10) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengeluaran`
--

INSERT INTO `pengeluaran` (`id`, `tanggal`, `kategori_pengeluaran`, `nominal`, `keterangan`, `user_id`, `created_at`) VALUES
('pngl1', '2026-06-11', 'bahan_baku', 150000, 'Beli daging ayam fillet 5kg di pasar', NULL, '2026-06-13 12:24:40'),
('pngl2', '2026-06-12', 'operasional', 22000, 'Isi ulang Gas LPG 3kg dapur', NULL, '2026-06-13 12:24:40'),
('pngl3', '2026-06-14', 'bahan_baku', 10000, 'Membeli es batu', 'pmlk2', '2026-06-14 15:20:00'),
('pngl4', '2026-06-16', 'bahan_baku', 130000, 'beli ayam 3kg', 'pmlk2', '2026-06-16 09:07:04');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id` varchar(10) NOT NULL,
  `nomor_nota` varchar(50) NOT NULL,
  `tanggal_waktu` datetime NOT NULL,
  `total_harga` int NOT NULL,
  `total_bayar` int NOT NULL,
  `kembalian` int NOT NULL,
  `metode_pembayaran` enum('cash','qris') NOT NULL,
  `user_id` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` varchar(10) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('pemilik','kasir') NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password`, `nama_lengkap`, `role`, `created_at`) VALUES
('ksr1', 'dinda.kasir@miemania.com', 'dinda123', 'Dinda Lestari', 'kasir', '2026-06-13 12:24:40'),
('ksr2', 'krisna122@gmail.com', 'krisna222', 'krisna', 'kasir', '2026-06-15 04:24:11'),
('ksr3', 'Zaki12@gmail.com', 'zaki1234', 'Zaki', 'kasir', '2026-06-15 14:59:30'),
('pmlk2', 'rofiq122@gmail.com', 'rofiq1234', 'Ainur Rofiq', 'pemilik', '2026-06-13 13:51:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transaksi_id` (`transaksi_id`),
  ADD KEY `menu_id` (`menu_id`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pengeluaran`
--
ALTER TABLE `pengeluaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_nota` (`nomor_nota`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `detail_transaksi_ibfk_1` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_transaksi_ibfk_2` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `pengeluaran`
--
ALTER TABLE `pengeluaran`
  ADD CONSTRAINT `pengeluaran_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
