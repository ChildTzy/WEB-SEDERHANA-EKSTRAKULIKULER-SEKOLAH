-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2026 at 01:51 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ekskul_man21`
--

-- --------------------------------------------------------

--
-- Table structure for table `ekstrakurikuler`
--

CREATE TABLE `ekstrakurikuler` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kategori` enum('Olahraga','Seni & Musik','Akademik & Sains','Keagamaan','Kepemimpinan') NOT NULL,
  `pembina` varchar(100) NOT NULL,
  `jadwal_hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  `jadwal_jam` varchar(50) NOT NULL,
  `lokasi` varchar(100) NOT NULL,
  `kuota_terisi` int(11) NOT NULL DEFAULT 0,
  `kuota_total` int(11) NOT NULL DEFAULT 30,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ekstrakurikuler`
--

INSERT INTO `ekstrakurikuler` (`id`, `nama`, `kategori`, `pembina`, `jadwal_hari`, `jadwal_jam`, `lokasi`, `kuota_terisi`, `kuota_total`, `created_at`) VALUES
(1, 'Basket', 'Olahraga', 'Pak Hendra Wijaya', 'Selasa', '15:30–17:30 WIB', 'Lapangan Utama', 25, 30, '2026-12-07 06:41:24'),
(2, 'Futsal', 'Olahraga', 'Pak Dimas Saputra', 'Senin', '15:30–17:30 WIB', 'GOR Sekolah', 28, 30, '2026-12-07 06:41:24'),
(3, 'Paduan Suara', 'Seni & Musik', 'Ibu Ratna Dewi', 'Rabu', '15:00–17:00 WIB', 'Aula Seni', 18, 30, '2026-12-07 06:41:24'),
(4, 'Pramuka', 'Kepemimpinan', 'Pak Agus Santoso', 'Sabtu', '08:00–11:00 WIB', 'Lapangan Upacara', 35, 50, '2026-12-07 06:41:24'),
(5, 'PMR (Palang Merah)', 'Kepemimpinan', 'Ibu Sari Wulandari', 'Kamis', '15:00–17:00 WIB', 'Ruang UKS', 16, 25, '2026-12-07 06:41:24'),
(6, 'Robotik', 'Akademik & Sains', 'Pak Budi Hartono', 'Rabu', '15:30–17:30 WIB', 'Lab Komputer 2', 25, 100, '2026-12-07 06:41:24'),
(7, 'Jurnalistik', 'Akademik & Sains', 'Ibu Maya Puspita', 'Senin', '15:00–16:30 WIB', 'Ruang Media', 14, 25, '2026-12-07 06:41:24'),
(8, 'Tari Tradisional', 'Seni & Musik', 'Ibu Lestari Ningrum', 'Jumat', '14:30–16:30 WIB', 'Studio Tari', 15, 20, '2026-12-07 06:41:24'),
(9, 'Rohis', 'Keagamaan', 'Ustaz Ahmad Fauzi', 'Selasa', '15:00–16:30 WIB', 'Masjid Sekolah', 20, 40, '2026-12-07 06:41:24'),
(10, 'KIR Sains', 'Akademik & Sains', 'Ibu Dian Pertiwi', 'Sabtu', '09:00–11:30 WIB', 'Lab IPA Terpadu', 12, 100, '2026-12-07 06:41:24');

-- --------------------------------------------------------

--
-- Table structure for table `pendaftaran`
--

CREATE TABLE `pendaftaran` (
  `id` int(11) NOT NULL,
  `no_registrasi` varchar(30) DEFAULT NULL,
  `ekskul_id` int(11) NOT NULL,
  `ekskul_kedua_id` int(11) DEFAULT NULL,
  `nama_siswa` varchar(100) NOT NULL,
  `nis` varchar(30) NOT NULL,
  `kelas` varchar(30) NOT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') NOT NULL DEFAULT 'Perempuan',
  `no_wa` varchar(30) NOT NULL DEFAULT '',
  `email_siswa` varchar(120) NOT NULL DEFAULT '',
  `password_hash` varchar(255) DEFAULT NULL,
  `alasan` text NOT NULL,
  `file_izin` varchar(255) DEFAULT NULL,
  `status` enum('Menunggu','Diterima','Ditolak') DEFAULT 'Menunggu',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pendaftaran`
--

INSERT INTO `pendaftaran` (`id`, `no_registrasi`, `ekskul_id`, `ekskul_kedua_id`, `nama_siswa`, `nis`, `kelas`, `jenis_kelamin`, `no_wa`, `email_siswa`, `password_hash`, `alasan`, `file_izin`, `status`, `created_at`) VALUES
(4, 'EKS-2026-1776', 6, 7, 'RAGIL SETIAWAN', '254110601080', 'XII IPS 1', 'Laki-laki', '088294202502', 'galaxxyy62@gmail.com', NULL, 'Saya tertarik belajar pemrograman mikrokontroler dan ingin berkontribusi di tim lomba Robotik MAN 21 JAKARTA tahun ini.', '1796626662_IJAZAH.pdf', 'Diterima', '2026-12-07 06:57:53'),
(5, 'EKS-2026-0348', 6, 7, 'FERDI', '254110601077', 'X IPS 2', 'Laki-laki', '0812884092104', 'ragil223vc@gmail.com', '$2y$12$Ha3d8zcUN010PkQIhicAle3kAHTXJHpd8JX3G3yuh7wY13RpLQC8y', 'Saya tertarik belajar pemrograman mikrokontroler dan ingin berkontribusi di tim lomba Robotik MAN 21 JAKARTA tahun ini.', 'surat_izin_nadia.pdf', 'Diterima', '2026-12-07 07:21:05'),
(6, 'EKS-2026-8017', 6, 7, 'RISKI', '254110601072', 'X IPS 1', 'Laki-laki', '08123456789', 'galaxxyy62@gmail.com', '$2y$12$5oNlWL1.nOuZDFmrzbvscunOEKQ8.YXcg6lW56grF4Fb1QZSzkNZ2', 'Saya tertarik belajar pemrograman mikrokontroler dan ingin berkontribusi di tim lomba Robotik MAN 21 JAKARTA tahun ini.', 'surat_izin_nadia.pdf', 'Diterima', '2026-12-07 07:45:37');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `role` enum('siswa','admin') NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `identifier` varchar(100) NOT NULL,
  `kelas` varchar(30) DEFAULT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role`, `nama_lengkap`, `identifier`, `kelas`, `email`, `password_hash`, `created_at`) VALUES
(3, 'siswa', 'FERDI', '254110601077', 'X IPS 2', 'ragil223vc@gmail.com', '$2y$12$Ha3d8zcUN010PkQIhicAle3kAHTXJHpd8JX3G3yuh7wY13RpLQC8y', '2026-12-07 07:21:05'),
(4, 'siswa', 'RISKI', '254110601072', 'X IPS 1', 'galaxxyy62@gmail.com', '$2y$12$5oNlWL1.nOuZDFmrzbvscunOEKQ8.YXcg6lW56grF4Fb1QZSzkNZ2', '2026-12-07 07:45:37'),
(6, 'admin', 'MUHAMMAD EGA FAIRUZ IRSYAD S.Kom', '254110601070', NULL, 'egafairuz28@gmail.com', '$2y$12$TZ2dDq6SK4iA2FPCfdRZ0uYExfn6pr2kMgAVgIP35DT/O5ibwSq36', '2026-12-07 08:02:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ekstrakurikuler`
--
ALTER TABLE `ekstrakurikuler`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pendaftaran_ekskul` (`ekskul_id`),
  ADD KEY `fk_pendaftaran_ekskul_kedua` (`ekskul_kedua_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `identifier` (`identifier`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ekstrakurikuler`
--
ALTER TABLE `ekstrakurikuler`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `fk_pendaftaran_ekskul` FOREIGN KEY (`ekskul_id`) REFERENCES `ekstrakurikuler` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pendaftaran_ekskul_kedua` FOREIGN KEY (`ekskul_kedua_id`) REFERENCES `ekstrakurikuler` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
