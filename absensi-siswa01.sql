-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 11, 2026 at 03:52 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `absensi-siswa01`
--

-- --------------------------------------------------------

--
-- Table structure for table `absensi`
--

CREATE TABLE `absensi` (
  `id` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_pulang` time DEFAULT NULL,
  `status` enum('Hadir','Izin','Sakit','Alpa','Terlambat') DEFAULT 'Hadir',
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `absensi`
--

INSERT INTO `absensi` (`id`, `id_siswa`, `id_kelas`, `tanggal`, `jam_masuk`, `jam_pulang`, `status`, `keterangan`) VALUES
(30, 10, 1, '2026-10-26', '06:33:41', NULL, 'Hadir', NULL),
(38, 10, 1, '2026-11-09', '08:38:37', NULL, 'Hadir', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `guru`
--

CREATE TABLE `guru` (
  `id` int(11) NOT NULL,
  `nip` varchar(30) NOT NULL,
  `nama_guru` varchar(100) NOT NULL,
  `jk` enum('L','P') DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_guru` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `guru`
--

INSERT INTO `guru` (`id`, `nip`, `nama_guru`, `jk`, `alamat`, `no_hp`, `id_kelas`, `id_guru`) VALUES
(1, '123452345', 'Deras Try', 'L', 'jdhgb', '02122', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `kelas`
--

CREATE TABLE `kelas` (
  `id` int(11) NOT NULL,
  `nama_kelas` varchar(50) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kelas`
--

INSERT INTO `kelas` (`id`, `nama_kelas`, `id_kelas`) VALUES
(1, 'VII A', 1),
(2, 'VIIIA', 2),
(3, 'IX A', 3),
(4, 'VII B', 4),
(5, 'VII C', 3),
(6, 'VIII B', 5),
(7, 'VIII C', 7),
(8, 'IX B', 0),
(9, 'IX C', 0),
(10, 'VII D', 0),
(11, 'VII E', 0),
(12, 'VIII D', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan_absensi`
--

CREATE TABLE `pengaturan_absensi` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `mulai_masuk` time NOT NULL DEFAULT '06:30:00',
  `batas_terlambat` time NOT NULL DEFAULT '07:00:00',
  `pulang_senin_kamis` time NOT NULL DEFAULT '13:00:00',
  `pulang_jumat` time NOT NULL DEFAULT '11:00:00',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengaturan_absensi`
--

INSERT INTO `pengaturan_absensi` (`id`, `mulai_masuk`, `batas_terlambat`, `pulang_senin_kamis`, `pulang_jumat`, `updated_at`) VALUES
(1, '06:30:00', '07:00:00', '13:00:00', '11:00:00', '2026-11-09 02:29:54');

-- --------------------------------------------------------

--
-- Table structure for table `siswa`
--

CREATE TABLE `siswa` (
  `id` int(11) NOT NULL,
  `nis` varchar(20) NOT NULL,
  `nama_siswa` varchar(100) NOT NULL,
  `jk` enum('L','P') DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `barcode` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `siswa`
--

INSERT INTO `siswa` (`id`, `nis`, `nama_siswa`, `jk`, `alamat`, `id_kelas`, `foto`, `barcode`) VALUES
(10, '3432', 'Rara', 'P', 'erewed', 1, '', '3432qrcode.png'),
(12, '12345', 'Andi Saputra', 'L', 'Teriak', 1, 'siswa_6af1d8d6b3a921.72692090.jpeg', 'siswa_12.png'),
(13, '12346', 'Siti Aminah', 'P', 'Teriak', 1, '', 'siswa_13.png'),
(14, '124886', 'ANDREAS', 'L', 'Dusun temia Sio', 1, '', 'siswa_14.png'),
(15, '124888', 'BILLY ENDY SATRIA', 'L', 'Dusun Madas', 1, '', NULL),
(16, '124889', 'CHINDAYANI', 'P', 'Pelai', 1, '', NULL),
(17, '124890', 'DANIEL AGLENO', 'L', 'Dusun Belangko', 1, '', NULL),
(18, '124891', 'DELIMA DARMAWATI', 'P', 'Jalan Setangi, Dalam', 1, '', NULL),
(19, '124892', 'EJORA CHORETI', 'P', 'Jl. Sungai Nyamuk', 1, '', NULL),
(20, '124893', 'FETRIANDUS', 'L', 'Dusun Sibo Beringin', 1, '', NULL),
(21, '124894', 'GHISEL LAUREN CHIA', 'P', 'Jalan Sungai Nyamuk', 1, '', NULL),
(22, '124895', 'GLORIA PRABANYU', 'P', 'Dusun Titi Tareng', 1, '', NULL),
(23, '124896', 'HANISHA NADIYA', 'P', 'Dusun Dungkan', 1, '', NULL),
(24, '00001', 'Reza', 'L', 'tredfds', 1, '', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','guru','kepsek') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_guru` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`, `created_at`, `id_guru`, `id_kelas`) VALUES
(2, 'Admin Sistem', 'admin', '$2y$10$d3/qPTv0LNdojV5t.y9pLe0vHuiMNHr4y3jgZY9mO/B1syn5ZIjpO', 'admin', '2026-05-24 15:52:57', 0, 0),
(3, 'Deras Try', 'guru7a', '$2y$10$DZ.ztmzZZnIYoSMZj1u8B.QyH3mkcAGwT4BgrEWnFI9g/ojkfYy72', 'guru', '2026-05-24 16:25:04', 1, 1),
(4, 'Gonza', 'kepalasekolah', '$2y$10$9gebz1fO6fjSVRBgsjpdyeGMZmhOEvSj3Ujnbrkw9I/QrqEOiGC0K', 'kepsek', '2026-05-24 16:26:05', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `absensi`
--
ALTER TABLE `absensi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_siswa` (`id_siswa`),
  ADD KEY `id_kelas` (`id_kelas`);

--
-- Indexes for table `guru`
--
ALTER TABLE `guru`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pengaturan_absensi`
--
ALTER TABLE `pengaturan_absensi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nis` (`nis`),
  ADD KEY `id_kelas` (`id_kelas`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `absensi`
--
ALTER TABLE `absensi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `guru`
--
ALTER TABLE `guru`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `absensi`
--
ALTER TABLE `absensi`
  ADD CONSTRAINT `absensi_ibfk_1` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `absensi_ibfk_2` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `siswa`
--
ALTER TABLE `siswa`
  ADD CONSTRAINT `siswa_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
