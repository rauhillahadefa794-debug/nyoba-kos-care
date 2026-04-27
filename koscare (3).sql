-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 15 Apr 2026 pada 10.06
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `koscare`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `daily_logs`
--

CREATE TABLE `daily_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `sleep_hours` int(11) DEFAULT NULL,
  `veggie_intake` enum('none','low','good') DEFAULT NULL,
  `mood` varchar(20) DEFAULT NULL,
  `is_validated` tinyint(1) DEFAULT 0,
  `tanggal` date DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `daily_logs`
--

INSERT INTO `daily_logs` (`id`, `user_id`, `sleep_hours`, `veggie_intake`, `mood`, `is_validated`, `tanggal`) VALUES
(1, 2, 5, 'none', 'stressed', 0, '2026-04-15'),
(2, 3, 12, 'good', 'excellent', 1, '2026-04-15');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('mahasiswa','orang_tua') DEFAULT NULL,
  `pairing_code` varchar(10) DEFAULT NULL,
  `current_streak` int(11) DEFAULT 0,
  `last_log_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`, `pairing_code`, `current_streak`, `last_log_date`) VALUES
(1, 'Budi', NULL, NULL, 'mahasiswa', 'KOS-8A9X', 0, NULL),
(2, 'Wahid Firnas', 'wahid', '$2y$10$NaFHiETwQODT2uyei/XMpOGZzR8gHsCrfA5buEG.C18CBnHmqmNPe', 'mahasiswa', 'KOS-B747', 1, '2026-04-15'),
(3, 'ww', 'aa', '$2y$10$a2HtDqdhcwLtKBU7qPTruOUXYVp7i9DSby8uwjod4taSD16lNAuji', 'mahasiswa', 'KOS-ABA6', 1, '2026-04-15');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `daily_logs`
--
ALTER TABLE `daily_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pairing_code` (`pairing_code`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `daily_logs`
--
ALTER TABLE `daily_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `daily_logs`
--
ALTER TABLE `daily_logs`
  ADD CONSTRAINT `daily_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
