-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 01, 2026 at 04:02 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ppdb_smk_nusantara`
--

-- --------------------------------------------------------

--
-- Table structure for table `dokumen_pendaftaran`
--

CREATE TABLE `dokumen_pendaftaran` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pendaftaran_id` bigint(20) UNSIGNED NOT NULL,
  `jenis_dokumen` enum('kk','akta','ijazah') NOT NULL,
  `nama_file_asli` varchar(255) NOT NULL,
  `nama_file_simpan` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `ukuran_file` int(10) UNSIGNED NOT NULL,
  `status_verifikasi` enum('pending','valid','invalid') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dokumen_pendaftaran`
--

-- --------------------------------------------------------

--
-- Table structure for table `jurusan`
--

CREATE TABLE `jurusan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kode_jurusan` varchar(20) NOT NULL,
  `nama_jurusan` varchar(120) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `kuota` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jurusan`
--

INSERT INTO `jurusan` (`id`, `kode_jurusan`, `nama_jurusan`, `deskripsi`, `kuota`, `is_active`, `created_at`) VALUES
(1, 'TKJ', 'Teknik Komputer dan Jaringan', 'Kompetensi jaringan komputer dan infrastruktur digital', 36, 1, '2026-11-24 19:53:20'),
(2, 'RPL', 'Rekayasa Perangkat Lunak', 'Kompetensi pemrograman dan pengembangan perangkat lunak', 36, 1, '2026-11-24 19:53:20'),
(3, 'AKL', 'Akuntansi dan Keuangan Lembaga', 'Kompetensi akuntansi dan pengelolaan keuangan', 36, 1, '2026-11-24 19:53:20'),
(4, 'BDP', 'Bisnis Daring dan Pemasaran', 'Kompetensi pemasaran dan bisnis digital', 36, 1, '2026-11-24 19:53:20');

-- --------------------------------------------------------

--
-- Table structure for table `pendaftaran`
--

CREATE TABLE `pendaftaran` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `jurusan_id` bigint(20) UNSIGNED NOT NULL,
  `tahun_ajaran` varchar(9) NOT NULL,
  `nomor_pendaftaran` varchar(40) NOT NULL,
  `status` enum('draft','submitted','verified','accepted','rejected') NOT NULL DEFAULT 'draft',
  `tanggal_kirim` datetime DEFAULT NULL,
  `catatan_admin` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pendaftaran`
--

INSERT INTO `pendaftaran` (`id`, `user_id`, `jurusan_id`, `tahun_ajaran`, `nomor_pendaftaran`, `status`, `tanggal_kirim`, `catatan_admin`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026/2027', 'PPDB-2026-96E0061E', 'draft', NULL, NULL, '2026-11-24 20:45:06', '2026-11-24 20:45:06');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_status`
--

CREATE TABLE `riwayat_status` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pendaftaran_id` bigint(20) UNSIGNED NOT NULL,
  `status_lama` varchar(30) DEFAULT NULL,
  `status_baru` varchar(30) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `diubah_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `riwayat_status`
--

INSERT INTO `riwayat_status` (`id`, `pendaftaran_id`, `status_lama`, `status_baru`, `keterangan`, `diubah_oleh`, `created_at`) VALUES
(1, 1, NULL, 'draft', 'Pendaftaran dibuat oleh siswa', 1, '2026-11-24 20:45:06'),
(2, 1, 'draft', 'draft', 'Verifikasi berkas oleh Verifikator', 3, '2026-12-01 14:48:32');

-- --------------------------------------------------------

--
-- Table structure for table `siswa`
--

CREATE TABLE `siswa` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `nisn` char(10) NOT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `nik` char(16) DEFAULT NULL,
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `kelurahan` varchar(100) DEFAULT NULL,
  `kecamatan` varchar(100) DEFAULT NULL,
  `kabupaten` varchar(100) DEFAULT NULL,
  `provinsi` varchar(100) DEFAULT NULL,
  `kode_pos` varchar(10) DEFAULT NULL,
  `asal_sekolah` varchar(180) DEFAULT NULL,
  `nama_ayah` varchar(150) DEFAULT NULL,
  `nama_ibu` varchar(150) DEFAULT NULL,
  `no_hp_wali` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `siswa`
--

INSERT INTO `siswa` (`id`, `user_id`, `nisn`, `nama_lengkap`, `no_hp`, `nik`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `alamat`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `asal_sekolah`, `nama_ayah`, `nama_ibu`, `no_hp_wali`, `created_at`, `updated_at`) VALUES
(1, 1, '1234567889', 'Gofar', '123456789', '1298301298398129', 'Ngawi', '2010-02-16', 'L', 'Jl. Aimar No 32, Ngawi Selatan, Jawa Tengah', 'Bagamok', 'Moknamok', 'Ngawi Selatan', 'Jawa Tengah', '696769', 'SMP Ngawi Barat', 'Rusdi', 'Imutia', '0829192838192', '2026-11-24 20:44:02', '2026-11-24 21:22:17');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','pegawai','pengurus','siswa') NOT NULL DEFAULT 'siswa',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `email`, `password_hash`, `role`, `created_at`, `updated_at`) VALUES
(1, 'Gofar', 'gofar@smknusantara.sch.id', '$2y$10$KWFxALfVqQGG4YdFWtNW7./S3KbqPdyUUHemUH9vM40CCZqjXWmJm', 'siswa', '2026-11-24 20:44:02', '2026-12-01 14:37:57'),
(2, 'Administrator PPDB', 'admin@smknusantara.sch.id', '$2y$10$M3S83HyBrxD0m7uA7/whSe9CSPtdrFBCrSDn7K5hcKT/rxddaZKke', 'admin', '2026-12-01 13:37:46', '2026-12-01 14:33:18'),
(3, 'Staf Verifikator PPDB', 'pegawai@smknusantara.sch.id', '$2y$10$9J30zz86Zf.l.K1AvGlpJ.fHeYQu6sbfsMQgfi2D4Rihq1KELeSfK', 'pegawai', '2026-12-01 13:37:46', '2026-12-01 14:33:46'),
(4, 'Pengurus Yayasan', 'pengurus@smknusantara.sch.id', '$2y$10$FEFRFH2C6MYaJywKM2rUnOy9PcuV8ImOCWU25.1/yDo5Jz56Yddsi', 'pengurus', '2026-12-01 13:37:46', '2026-12-01 14:34:06');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `dokumen_pendaftaran`
--
ALTER TABLE `dokumen_pendaftaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_dokumen_jenis` (`pendaftaran_id`,`jenis_dokumen`);

--
-- Indexes for table `jurusan`
--
ALTER TABLE `jurusan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_jurusan` (`kode_jurusan`);

--
-- Indexes for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_pendaftaran` (`nomor_pendaftaran`),
  ADD UNIQUE KEY `uq_pendaftaran_user_tahun` (`user_id`,`tahun_ajaran`),
  ADD KEY `fk_pendaftaran_jurusan` (`jurusan_id`);

--
-- Indexes for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_riwayat_pendaftaran` (`pendaftaran_id`),
  ADD KEY `fk_riwayat_user` (`diubah_oleh`);

--
-- Indexes for table `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `nisn` (`nisn`);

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
-- AUTO_INCREMENT for table `dokumen_pendaftaran`
--
ALTER TABLE `dokumen_pendaftaran`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `jurusan`
--
ALTER TABLE `jurusan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `dokumen_pendaftaran`
--
ALTER TABLE `dokumen_pendaftaran`
  ADD CONSTRAINT `fk_dokumen_pendaftaran` FOREIGN KEY (`pendaftaran_id`) REFERENCES `pendaftaran` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `fk_pendaftaran_jurusan` FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pendaftaran_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD CONSTRAINT `fk_riwayat_pendaftaran` FOREIGN KEY (`pendaftaran_id`) REFERENCES `pendaftaran` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_riwayat_user` FOREIGN KEY (`diubah_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `siswa`
--
ALTER TABLE `siswa`
  ADD CONSTRAINT `fk_siswa_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
