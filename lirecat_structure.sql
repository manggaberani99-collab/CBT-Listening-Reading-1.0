-- =============================================
-- LireCat CBT - Database Structure Only
-- =============================================
-- CATATAN: File ini hanya berisi STRUKTUR tabel (tanpa data siswa/responden)
-- Data responden tidak disertakan untuk menjaga privasi peserta tes.
--
-- Cara pakai:
--   1. Buat database baru: CREATE DATABASE lirecat_db;
--   2. Import file ini: mysql -u root -p lirecat_db < lirecat_structure.sql
-- =============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";
SET NAMES utf8mb4;

--
-- Struktur dari tabel `audio_playback_log`
--

CREATE TABLE `audio_playback_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `paket` varchar(10) NOT NULL,
  `part` varchar(20) NOT NULL,
  `audio_type` varchar(50) NOT NULL,
  `play_count` int(11) DEFAULT 0,
  `last_played_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `butir_angket`
--

CREATE TABLE `butir_angket` (
  `id` int(11) NOT NULL,
  `kode_butir` varchar(20) NOT NULL,
  `pernyataan` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `cheating_log`
--

CREATE TABLE `cheating_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `paket` varchar(10) DEFAULT NULL,
  `part` varchar(20) DEFAULT NULL,
  `reason` varchar(255) NOT NULL,
  `exit_count` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `illegal_access_log`
--

CREATE TABLE `illegal_access_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `paket` varchar(10) NOT NULL,
  `part` varchar(20) NOT NULL,
  `reason` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `attempted_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `instructions`
--

CREATE TABLE `instructions` (
  `id` int(11) NOT NULL,
  `instruction_code` varchar(10) NOT NULL,
  `instruction_content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `jawaban_angket`
--

CREATE TABLE `jawaban_angket` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `id_butir_angket` int(11) NOT NULL,
  `jawaban` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `listening_question`
--

CREATE TABLE `listening_question` (
  `id` int(11) NOT NULL,
  `paket` varchar(10) NOT NULL,
  `part` varchar(20) NOT NULL,
  `item_code` varchar(20) NOT NULL,
  `question_text` text NOT NULL,
  `option_a` text NOT NULL,
  `option_b` text NOT NULL,
  `option_c` text NOT NULL,
  `option_d` text NOT NULL,
  `correct_answer` char(1) DEFAULT NULL,
  `audio_group` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `reading_question`
--

CREATE TABLE `reading_question` (
  `id` int(11) NOT NULL,
  `paket` varchar(10) NOT NULL,
  `part` varchar(20) NOT NULL,
  `item_code` varchar(20) NOT NULL,
  `question_text` text NOT NULL,
  `option_a` text NOT NULL,
  `option_b` text NOT NULL,
  `option_c` text NOT NULL,
  `option_d` text NOT NULL,
  `correct_answer` char(1) DEFAULT NULL,
  `text_group` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `suspicious_activity`
--

CREATE TABLE `suspicious_activity` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `activity_type` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `severity` enum('low','medium','high','critical') DEFAULT 'medium',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `id` int(11) NOT NULL,
  `username` varchar(250) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `namalengkap` varchar(255) NOT NULL,
  `asalsekolah` varchar(100) NOT NULL,
  `kelas` varchar(20) NOT NULL,
  `sex` varchar(20) NOT NULL,
  `paket` enum('A','B') DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active' COMMENT 'active, disabled, suspended, etc',
  `disabled_reason` text DEFAULT NULL COMMENT 'Alasan disable akun',
  `disabled_at` datetime DEFAULT NULL COMMENT 'Waktu akun di-disable'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `users-Admin`
--

CREATE TABLE `users-Admin` (
  `id` int(11) NOT NULL,
  `username` varchar(250) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `users-Guru`
--

CREATE TABLE `users-Guru` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Struktur dari tabel `user_answers`
--

CREATE TABLE `user_answers` (
  `created_at` datetime DEFAULT current_timestamp(),
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `paket` enum('A','B') NOT NULL,
  `part` enum('Part1-L','Part2-L','Part3-L','Part4-L','Part1-R','Part2-R','Part3-R','Part4-R','Part5-R') NOT NULL,
  `item_code` varchar(20) NOT NULL,
  `user_answer` varchar(250) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `audio_playback_log`
--
ALTER TABLE `audio_playback_log`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_audio` (`user_id`,`paket`,`part`,`audio_type`);

--
-- Indeks untuk tabel `butir_angket`
--
ALTER TABLE `butir_angket`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `item_code` (`kode_butir`);

--
-- Indeks untuk tabel `cheating_log`
--
ALTER TABLE `cheating_log`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `illegal_access_log`
--
ALTER TABLE `illegal_access_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_part` (`user_id`,`paket`,`part`),
  ADD KEY `idx_attempted_at` (`attempted_at`);

--
-- Indeks untuk tabel `instructions`
--
ALTER TABLE `instructions`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `jawaban_angket`
--
ALTER TABLE `jawaban_angket`
  ADD PRIMARY KEY (`id`),
  ADD KEY `username` (`username`),
  ADD KEY `id_butir_angket` (`id_butir_angket`);

--
-- Indeks untuk tabel `listening_question`
--
ALTER TABLE `listening_question`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_question` (`paket`,`part`,`item_code`);

--
-- Indeks untuk tabel `reading_question`
--
ALTER TABLE `reading_question`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_question` (`paket`,`part`,`item_code`);

--
-- Indeks untuk tabel `suspicious_activity`
--
ALTER TABLE `suspicious_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_severity` (`severity`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `users-Admin`
--
ALTER TABLE `users-Admin`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `users-Guru`
--
ALTER TABLE `users-Guru`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `user_answers`
--
ALTER TABLE `user_answers`
  ADD PRIMARY KEY (`id`);

COMMIT;
