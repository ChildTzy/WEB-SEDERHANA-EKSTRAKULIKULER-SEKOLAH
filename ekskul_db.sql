-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2026 at 01:50 PM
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
-- Database: `ekskul_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ekskul`
--

CREATE TABLE `ekskul` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `pembina` varchar(100) DEFAULT NULL,
  `hari` varchar(10) DEFAULT NULL,
  `jam` varchar(30) DEFAULT NULL,
  `lokasi` varchar(100) DEFAULT NULL,
  `kuota` int(11) DEFAULT 30,
  `terisi` int(11) DEFAULT 0,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ekskul`
--

INSERT INTO `ekskul` (`id`, `nama`, `kategori`, `pembina`, `hari`, `jam`, `lokasi`, `kuota`, `terisi`, `foto`) VALUES
(1, 'Basket', 'Olahraga', 'Pak Hendra Wijaya', 'Selasa', '15:30-17:30', 'Lapangan Utama', 30, 22, NULL),
(2, 'Futsal', 'Olahraga', 'Pak Dimas Saputra', 'Senin', '15:30-17:30', 'GOR Sekolah', 30, 28, NULL),
(3, 'Paduan Suara', 'Seni & Musik', 'Ibu Ratna Dewi', 'Rabu', '15:30-17:00', 'Aula Seni', 25, 18, NULL),
(4, 'Pramuka', 'Kepemimpinan', 'Pak Agus Santoso', 'Sabtu', '08:00-11:00', 'Lapangan Upacara', 50, 35, NULL),
(5, 'PMR (Palang Merah)', 'Kepemimpinan', 'Ibu Sari Wulandari', 'Kamis', '15:30-17:00', 'Ruang UKS', 25, 16, NULL),
(6, 'Robotik', 'Akademik & Sains', 'Pak Budi Hartono', 'Rabu', '15:30-17:30', 'Lab Komputer 2', 24, 18, NULL),
(7, 'Jurnalistik', 'Akademik & Sains', 'Ibu Maya Puspita', 'Senin', '15:30-16:30', 'Ruang Media', 25, 14, NULL),
(8, 'Tari Tradisional', 'Seni & Musik', 'Ibu Lestari Ningrum', 'Jumat', '14:30-16:30', 'Studio Tari', 20, 15, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `faq`
--

CREATE TABLE `faq` (
  `id` int(11) NOT NULL,
  `tanya` varchar(255) DEFAULT NULL,
  `jawab` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faq`
--

INSERT INTO `faq` (`id`, `tanya`, `jawab`) VALUES
(1, 'Berapa ekstrakurikuler yang boleh diikuti oleh setiap siswa?', 'Setiap siswa diperbolehkan memilih maksimal 2 ekstrakurikuler (1 pilihan utama dan 1 pilihan kedua).'),
(2, 'Apakah ada biaya pendaftaran untuk mengikuti ekstrakurikuler?', 'Pendaftaran gratis. Biaya hanya untuk perlengkapan tertentu.'),
(3, 'Bagaimana jika kuota ekstrakurikuler yang saya inginkan sudah penuh?', 'Kamu bisa masuk daftar tunggu atau memilih ekskul lain.'),
(4, 'Apakah siswa bisa pindah ekstrakurikuler di tengah semester?', 'Bisa, dengan izin pembina dan ketersediaan kuota.');

-- --------------------------------------------------------

--
-- Table structure for table `galeri`
--

CREATE TABLE `galeri` (
  `id` int(11) NOT NULL,
  `judul` varchar(150) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pendaftaran`
--

CREATE TABLE `pendaftaran` (
  `id` int(11) NOT NULL,
  `ekskul_id` int(11) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `nis` varchar(20) DEFAULT NULL,
  `kelas` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `alasan` text DEFAULT NULL,
  `status` enum('menunggu','diterima','ditolak') DEFAULT 'menunggu',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `siswa_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pendaftaran`
--

INSERT INTO `pendaftaran` (`id`, `ekskul_id`, `nama`, `nis`, `kelas`, `email`, `alasan`, `status`, `created_at`, `siswa_id`) VALUES
(1, 4, 'RAGIL SETIAWAN', '11223344', 'XII MIPA 1', 'setiawanragil860@gmail.com', 'gabut', 'menunggu', '2026-12-04 17:55:17', 1);

-- --------------------------------------------------------

--
-- Table structure for table `prestasi`
--

CREATE TABLE `prestasi` (
  `id` int(11) NOT NULL,
  `judul` varchar(150) DEFAULT NULL,
  `periode` varchar(50) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `prestasi`
--

INSERT INTO `prestasi` (`id`, `judul`, `periode`, `deskripsi`) VALUES
(1, 'Juara 1 Lomba Robotik Tingkat Provinsi', 'Oktober 2026', 'Tim Robotik MAN 21 JAKARTA meraih medali emas kategori line follower otonom.'),
(2, 'Juara 2 Liga Basket Pelajar Se-Jabodetabek', 'September 2026', 'Skuad basket putra tampil solid hingga babak final.'),
(3, 'Gold Medal Festival Paduan Suara Nasional', 'Agustus 2026', 'Membawakan aransemen lagu daerah Nusantara di Gedung Kesenian Jakarta.');

-- --------------------------------------------------------

--
-- Table structure for table `siswa`
--

CREATE TABLE `siswa` (
  `id` int(11) NOT NULL,
  `nis` varchar(20) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `kelas` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `siswa`
--

INSERT INTO `siswa` (`id`, `nis`, `nama`, `kelas`, `email`, `password`, `created_at`) VALUES
(1, '11223344', 'RAGIL SETIAWAN', 'XII MIPA 1', 'setiawanragil860@gmail.com', '$2y$12$qovEbyCSIL2yYdHUcCMEX.Dm.1tM3O2b7Z2vmPh.PSCmXBUIxOqqi', '2026-12-04 17:54:36');

-- --------------------------------------------------------

--
-- Table structure for table `testimoni`
--

CREATE TABLE `testimoni` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `kelas` varchar(50) DEFAULT NULL,
  `isi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `testimoni`
--

INSERT INTO `testimoni` (`id`, `nama`, `kelas`, `isi`) VALUES
(1, 'Nadia Kusuma', 'Kelas XI IPA 2 • Paduan Suara', 'Awalnya aku pemalu, tapi ikut Paduan Suara bikin aku punya banyak teman baru dan berani tampil.'),
(2, 'Bagas Pratama', 'Kelas XII IPA 1 • Robotik', 'Di ekskul Robotik kami belajar coding mikrokontroler dari nol.'),
(3, 'Aulia Rahma', 'Kelas X IPS 3 • PMR', 'Gabung PMR melatih ketenangan dan kerja sama tim saat bertugas.');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `ekskul`
--
ALTER TABLE `ekskul`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `faq`
--
ALTER TABLE `faq`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `galeri`
--
ALTER TABLE `galeri`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ekskul_id` (`ekskul_id`);

--
-- Indexes for table `prestasi`
--
ALTER TABLE `prestasi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nis` (`nis`);

--
-- Indexes for table `testimoni`
--
ALTER TABLE `testimoni`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ekskul`
--
ALTER TABLE `ekskul`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `faq`
--
ALTER TABLE `faq`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `galeri`
--
ALTER TABLE `galeri`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `prestasi`
--
ALTER TABLE `prestasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `testimoni`
--
ALTER TABLE `testimoni`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `pendaftaran_ibfk_1` FOREIGN KEY (`ekskul_id`) REFERENCES `ekskul` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
