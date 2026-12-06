-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 05 Des 2026 pada 20.12
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `shiftsync_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `jadwal_shift`
--

CREATE TABLE `jadwal_shift` (
  `id_jadwal` int(11) NOT NULL,
  `id_pegawai` int(11) NOT NULL,
  `id_shift` int(11) NOT NULL,
  `id_pegawai_pengganti` int(11) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `status_jadwal` enum('Terjadwal','Tukar Shift','Izin','Selesai') NOT NULL DEFAULT 'Terjadwal',
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `jadwal_shift`
--

INSERT INTO `jadwal_shift` (`id_jadwal`, `id_pegawai`, `id_shift`, `id_pegawai_pengganti`, `tanggal`, `status_jadwal`, `catatan`) VALUES
(1, 1, 1, NULL, '2026-12-05', 'Terjadwal', 'Buka kasir pagi'),
(2, 2, 1, 3, '2026-12-05', 'Tukar Shift', 'Ditukar karena ada keperluan kuliah'),
(3, 3, 2, NULL, '2026-12-05', 'Terjadwal', 'Jaga bar sore'),
(5, 4, 1, NULL, '2026-12-05', 'Izin', NULL),
(8, 5, 2, NULL, '2026-12-05', 'Terjadwal', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `jenis_shift`
--

CREATE TABLE `jenis_shift` (
  `id_shift` int(11) NOT NULL,
  `nama_shift` varchar(50) NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `jenis_shift`
--

INSERT INTO `jenis_shift` (`id_shift`, `nama_shift`, `jam_mulai`, `jam_selesai`) VALUES
(1, 'Shift Pagi', '07:00:00', '15:00:00'),
(2, 'Shift Siang', '15:00:00', '23:00:00'),
(3, 'Shift Malam', '23:00:00', '07:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pegawai`
--

CREATE TABLE `pegawai` (
  `id_pegawai` int(11) NOT NULL,
  `kode_pegawai` varchar(20) NOT NULL,
  `nama_pegawai` varchar(100) NOT NULL,
  `posisi` varchar(50) NOT NULL,
  `status_aktif` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pegawai`
--

INSERT INTO `pegawai` (`id_pegawai`, `kode_pegawai`, `nama_pegawai`, `posisi`, `status_aktif`) VALUES
(1, 'PGW-001', 'Samir Nesri', 'Kasir', 'Aktif'),
(2, 'PGW-002', 'Nadia Omara', 'Barista', 'Aktif'),
(3, 'PGW-003', 'Dimas Saputra', 'Barista', 'Aktif'),
(4, 'PGW-004', 'Zahra Amelia', 'Supervisor', 'Aktif'),
(5, 'PGW-005', 'Samuel Arhan', 'Kasir', 'Aktif');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `jadwal_shift`
--
ALTER TABLE `jadwal_shift`
  ADD PRIMARY KEY (`id_jadwal`),
  ADD KEY `fk_jadwal_pegawai` (`id_pegawai`),
  ADD KEY `fk_jadwal_shift` (`id_shift`),
  ADD KEY `fk_jadwal_pengganti` (`id_pegawai_pengganti`);

--
-- Indeks untuk tabel `jenis_shift`
--
ALTER TABLE `jenis_shift`
  ADD PRIMARY KEY (`id_shift`);

--
-- Indeks untuk tabel `pegawai`
--
ALTER TABLE `pegawai`
  ADD PRIMARY KEY (`id_pegawai`),
  ADD UNIQUE KEY `kode_pegawai` (`kode_pegawai`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `jadwal_shift`
--
ALTER TABLE `jadwal_shift`
  MODIFY `id_jadwal` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `jenis_shift`
--
ALTER TABLE `jenis_shift`
  MODIFY `id_shift` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `pegawai`
--
ALTER TABLE `pegawai`
  MODIFY `id_pegawai` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `jadwal_shift`
--
ALTER TABLE `jadwal_shift`
  ADD CONSTRAINT `fk_jadwal_pegawai` FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai` (`id_pegawai`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_jadwal_pengganti` FOREIGN KEY (`id_pegawai_pengganti`) REFERENCES `pegawai` (`id_pegawai`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_jadwal_shift` FOREIGN KEY (`id_shift`) REFERENCES `jenis_shift` (`id_shift`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
