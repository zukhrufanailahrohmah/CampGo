-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Waktu pembuatan: 08 Des 2026 pada 03.28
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
-- Database: `campgo_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `activity_logs`
--

CREATE TABLE `activity_logs` (
  `log_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `target_table` varchar(100) DEFAULT NULL,
  `target_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `activity_logs`
--

INSERT INTO `activity_logs` (`log_id`, `user_id`, `action`, `target_table`, `target_id`, `description`, `ip_address`, `created_at`) VALUES
(1, 1, 'payment_verified', 'payments', 3, 'CG-261205-TJQ3D', '::1', '2026-12-05 10:47:45'),
(2, 1, 'schedule', 'deliveries', 3, '', '::1', '2026-12-07 18:30:16'),
(3, 1, 'handover', 'deliveries', 3, '', '::1', '2026-12-07 18:30:50'),
(4, 2, 'penalty_created', 'payments', 4, 'Booking CG-261205-TJQ3D; keterlambatan 0; ganti rugi 25000', '::1', '2026-12-07 18:47:08'),
(5, 2, 'complete', 'returns', 1, 'Booking CG-261205-TJQ3D', '::1', '2026-12-07 18:47:08'),
(6, 2, 'damage_cost_corrected', 'return_details', 1, 'Booking CG-261205-TJQ3D; per unit 25000 -> 20000; Alasan: penyesuain biaya kerugian', '::1', '2026-12-07 18:51:47'),
(7, 2, 'penalty_corrected', 'payments', 4, 'Booking CG-261205-TJQ3D; total 25000 -> 20000; Alasan: penyesuain biaya kerugian', '::1', '2026-12-07 18:51:47'),
(8, 1, 'complaint_responded', 'complaints', 1, 'resolved', '::1', '2026-12-08 01:35:02'),
(9, 1, 'save', 'equipment', 6, '', '::1', '2026-12-08 01:40:40'),
(10, 1, 'save', 'equipment', 4, '', '::1', '2026-12-08 01:41:28'),
(11, 1, 'save', 'equipment', 5, '', '::1', '2026-12-08 01:42:11'),
(12, 1, 'save', 'equipment', 3, '', '::1', '2026-12-08 01:42:54'),
(13, 1, 'save', 'equipment', 2, '', '::1', '2026-12-08 01:44:58'),
(14, 1, 'save', 'equipment', 1, '', '::1', '2026-12-08 01:45:09'),
(15, 1, 'save', 'packages', 1, '', '::1', '2026-12-08 01:47:24'),
(16, 1, 'save', 'articles', 3, '', '::1', '2026-12-08 01:49:43'),
(17, 1, 'save', 'articles', 2, '', '::1', '2026-12-08 01:50:31'),
(18, 1, 'save', 'articles', 1, '', '::1', '2026-12-08 01:51:03'),
(19, 1, 'save', 'articles', 1, '', '::1', '2026-12-08 01:52:08'),
(20, 1, 'payment_verified', 'payments', 7, '[SIMULASI DEMO] CG-DEMO26-CANCEL', NULL, '2026-12-07 03:00:00'),
(21, 1, 'payment_verified', 'payments', 8, '[SIMULASI DEMO] CG-DEMO26-REFUND', NULL, '2026-12-05 03:00:00'),
(22, 1, 'payment_verified', 'payments', 9, '[SIMULASI DEMO] CG-DEMO26-CANCEL-NO', NULL, '2026-12-05 03:00:00'),
(23, 1, 'payment_verified', 'payments', 10, '[SIMULASI DEMO] CG-DEMO26-EXTEND', NULL, '2026-12-05 03:00:00'),
(24, 1, 'payment_verified', 'payments', 11, '[SIMULASI DEMO] CG-DEMO26-EXT-PAY', NULL, '2026-12-05 03:00:00'),
(25, 1, 'payment_verified', 'payments', 13, '[SIMULASI DEMO] CG-DEMO26-RESCHEDULE', NULL, '2026-12-07 03:00:00'),
(26, 1, 'payment_verified', 'payments', 14, '[SIMULASI DEMO] CG-DEMO26-RES-OK', NULL, '2026-12-05 03:00:00'),
(27, 1, 'payment_verified', 'payments', 15, '[SIMULASI DEMO] CG-DEMO26-PICKUP', NULL, '2026-12-07 03:00:00'),
(28, 1, 'payment_verified', 'payments', 16, '[SIMULASI DEMO] CG-DEMO26-DELIVERY', NULL, '2026-12-07 03:00:00'),
(29, 1, 'payment_verified', 'payments', 17, '[SIMULASI DEMO] CG-DEMO26-ON-WAY', NULL, '2026-12-07 03:00:00'),
(30, 1, 'payment_verified', 'payments', 18, '[SIMULASI DEMO] CG-DEMO26-RETURN', NULL, '2026-12-05 03:00:00'),
(31, 1, 'payment_verified', 'payments', 19, '[SIMULASI DEMO] CG-DEMO26-OVERDUE', NULL, '2026-12-03 03:00:00'),
(32, 1, 'payment_verified', 'payments', 20, '[SIMULASI DEMO] CG-DEMO26-LATE-PAID', NULL, '2026-12-03 03:00:00'),
(33, 2, 'save', 'contacts', 2, '', '::1', '2026-12-08 02:22:48'),
(34, 2, 'save', 'contacts', 2, '', '::1', '2026-12-08 02:24:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `articles`
--

CREATE TABLE `articles` (
  `article_id` bigint(20) UNSIGNED NOT NULL,
  `author_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `article_status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `articles`
--

INSERT INTO `articles` (`article_id`, `author_id`, `title`, `slug`, `excerpt`, `content`, `image_path`, `article_status`, `published_at`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Tips Memilih Tenda untuk Pemula', 'tips-memilih-tenda-untuk-pemula', 'Kapasitas, bahan, dan cara pasang: tiga hal yang perlu kamu cek sebelum menyewa tenda pertamamu.', 'Tenda adalah perlengkapan paling penting saat camping. Salah memilih tenda bisa membuat malam terasa dingin, basah, atau sempit. Berikut hal-hal yang perlu dicek sebelum kamu menyewa.\r\n\r\n## Sesuaikan kapasitas dengan jumlah orang\r\n\r\nTenda berkapasitas 2 orang biasanya terasa sempit kalau dipakai berdua dengan tas. Kalau ingin lebih lega, pilih satu ukuran di atas jumlah orang. Misalnya, untuk 3 orang pilih tenda kapasitas 4 orang.\r\n\r\n## Perhatikan bahan dan perlindungan hujan\r\n\r\nPilih tenda dengan flysheet yang menutup seluruh bagian atas dan lantai yang tidak mudah tembus air. Cek juga apakah ada bagian yang sobek atau jahitannya terbuka.\r\n\r\n## Pilih yang mudah dipasang\r\n\r\nBagi pemula, tenda dome lebih mudah dipasang karena rangkanya sederhana. Sebelum berangkat, coba pasang sebentar di rumah supaya tidak kebingungan di lokasi.\r\n\r\n## Periksa kelengkapan saat serah terima\r\n\r\nPastikan tenda, tiang, pasak, dan tali lengkap. Kelengkapan ini juga diperiksa oleh staf CampGo saat barang diserahkan dan dikembalikan.', 'uploads/articles/72e15eead1f8262484fed506e4caedd1.jpg', 'published', '2026-12-08 08:52:08', '2026-12-08 01:29:48', '2026-12-08 01:52:08'),
(2, NULL, 'Checklist Perlengkapan Camping', 'checklist-perlengkapan-camping', 'Daftar perlengkapan yang sebaiknya dibawa, dikelompokkan per kebutuhan supaya tidak ada yang tertinggal.', 'Barang yang tertinggal sering baru terasa saat sudah sampai di lokasi. Gunakan daftar ini sebagai pengingat sebelum berangkat.\r\n\r\n## Tempat tidur\r\n\r\n- Tenda lengkap dengan tiang dan pasak\r\n- Sleeping bag untuk setiap orang\r\n- Matras sebagai alas tidur\r\n- Bantal kecil atau bantal tiup\r\n\r\n## Memasak dan makan\r\n\r\n- Kompor portable dan gas cadangan\r\n- Nesting atau peralatan masak\r\n- Korek api atau pemantik\r\n- Botol minum dan air bersih\r\n\r\n## Penerangan\r\n\r\n- Lampu tenda\r\n- Senter atau headlamp\r\n- Baterai cadangan\r\n\r\n## Lain-lain\r\n\r\n- Jas hujan atau ponco\r\n- Obat pribadi dan P3K sederhana\r\n- Kantong sampah untuk dibawa pulang\r\n\r\nTidak semua perlengkapan harus dibeli. Tenda, sleeping bag, matras, kompor, dan lampu bisa disewa di CampGo sesuai tanggal camping kamu.', 'uploads/articles/d073a8d342a99be2946707431fc667f2.jpg', 'published', '2026-12-08 08:50:31', '2026-12-08 01:29:48', '2026-12-08 01:50:31'),
(3, NULL, 'Panduan Menyiapkan Camping Pertama Kali', 'panduan-menyiapkan-camping-pertama-kali', 'Langkah sederhana dari memilih lokasi sampai menyewa perlengkapan, supaya camping pertamamu berjalan lancar.', 'Camping pertama kali memang menyenangkan, tapi butuh persiapan. Ikuti langkah-langkah berikut agar perjalananmu nyaman.\r\n\r\n## 1. Pilih lokasi dan tanggal\r\n\r\nMulailah dengan lokasi yang mudah dijangkau dan punya fasilitas dasar seperti air dan toilet. Cek juga prakiraan cuaca untuk tanggal yang kamu pilih.\r\n\r\n## 2. Tentukan jumlah peserta dan lama menginap\r\n\r\nJumlah orang dan durasi menentukan berapa tenda, sleeping bag, dan perlengkapan masak yang dibutuhkan. Kalau masih bingung, gunakan paket camping yang sudah disusun.\r\n\r\n## 3. Sewa perlengkapan\r\n\r\nPilih perlengkapan di katalog, tentukan tanggal sewa, lalu kirim reservasi. Kamu bisa mengambil barang di toko atau meminta staf mengantarnya ke alamatmu.\r\n\r\n## 4. Periksa barang saat serah terima\r\n\r\nCek jumlah dan kondisi barang bersama staf, lalu simpan kode booking dan Digital Rental Pass untuk pengambilan.\r\n\r\n## 5. Tinggalkan lokasi seperti semula\r\n\r\nBawa pulang semua sampah, bersihkan perlengkapan secukupnya, lalu kembalikan tepat waktu. Kalau perlu waktu lebih lama, ajukan perpanjangan sewa lewat website.', 'uploads/articles/7b076ab53ef1c8b6d4e605d9613b7eff.jpg', 'published', '2026-12-08 08:49:43', '2026-12-08 01:29:48', '2026-12-08 01:49:43');

-- --------------------------------------------------------

--
-- Struktur dari tabel `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `booking_code` varchar(40) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `pickup_method` enum('pickup_at_store','doorstep_delivery') NOT NULL,
  `customer_name` varchar(120) NOT NULL,
  `customer_phone` varchar(25) NOT NULL,
  `delivery_address` text DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `delivery_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `booking_status` enum('pending_payment','waiting_verification','confirmed','ongoing','completed','cancelled','rejected') NOT NULL DEFAULT 'pending_payment',
  `customer_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `bookings`
--

INSERT INTO `bookings` (`booking_id`, `user_id`, `booking_code`, `start_date`, `end_date`, `pickup_method`, `customer_name`, `customer_phone`, `delivery_address`, `subtotal`, `delivery_fee`, `discount_amount`, `total_amount`, `booking_status`, `customer_notes`, `created_at`, `updated_at`) VALUES
(1, 3, 'CG-261205-9YTQW', '2026-12-05', '2026-12-09', 'pickup_at_store', 'User Demo', '081200000003', NULL, 50000.00, 0.00, 0.00, 50000.00, 'pending_payment', NULL, '2026-12-05 10:01:56', '2026-12-05 10:01:56'),
(2, 3, 'CG-261205-9YCSC', '2026-12-05', '2026-12-09', 'pickup_at_store', 'User Demo', '081200000003', NULL, 590000.00, 0.00, 0.00, 590000.00, 'pending_payment', NULL, '2026-12-05 10:04:05', '2026-12-05 10:04:05'),
(3, 3, 'CG-261205-TJQ3D', '2026-12-05', '2026-12-09', 'pickup_at_store', 'User Demo', '081200000003', NULL, 80000.00, 0.00, 0.00, 80000.00, 'completed', NULL, '2026-12-05 10:07:08', '2026-12-07 18:47:08'),
(4, 3, 'CG-DEMO26-CASH', '2026-12-09', '2026-12-10', 'pickup_at_store', 'User Demo', '081200000003', NULL, 20000.00, 0.00, 0.00, 20000.00, 'pending_payment', '[SIMULASI DEMO] Verifikasi pembayaran tunai', '2026-12-08 01:00:00', '2026-12-08 01:00:00'),
(5, 3, 'CG-DEMO26-TRANSFER', '2026-12-09', '2026-12-11', 'pickup_at_store', 'User Demo', '081200000003', NULL, 45000.00, 0.00, 0.00, 45000.00, 'waiting_verification', '[SIMULASI DEMO] Verifikasi bukti transfer simulasi', '2026-12-08 01:00:00', '2026-12-08 01:00:00'),
(6, 3, 'CG-DEMO26-CANCEL', '2026-12-13', '2026-12-14', 'pickup_at_store', 'User Demo', '081200000003', NULL, 80000.00, 0.00, 0.00, 80000.00, 'confirmed', '[SIMULASI DEMO] Pengajuan pembatalan menunggu persetujuan', '2026-12-07 01:00:00', '2026-12-08 01:00:00'),
(7, 3, 'CG-DEMO26-REFUND', '2026-12-11', '2026-12-12', 'pickup_at_store', 'User Demo', '081200000003', NULL, 40000.00, 0.00, 0.00, 40000.00, 'cancelled', '[SIMULASI DEMO] Refund menunggu diproses (H-3, 100%)', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(8, 3, 'CG-DEMO26-CANCEL-NO', '2026-12-12', '2026-12-13', 'pickup_at_store', 'User Demo', '081200000003', NULL, 20000.00, 0.00, 0.00, 20000.00, 'confirmed', '[SIMULASI DEMO] Pembatalan ditolak, reservasi tetap aktif', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(9, 3, 'CG-DEMO26-EXTEND', '2026-12-07', '2026-12-09', 'pickup_at_store', 'User Demo', '081200000003', NULL, 45000.00, 0.00, 0.00, 45000.00, 'ongoing', '[SIMULASI DEMO] Perpanjangan menunggu persetujuan', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(10, 3, 'CG-DEMO26-EXT-PAY', '2026-12-07', '2026-12-11', 'pickup_at_store', 'User Demo', '081200000003', NULL, 200000.00, 0.00, 0.00, 200000.00, 'ongoing', '[SIMULASI DEMO] Perpanjangan disetujui; biaya tambahan belum dibayar', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(11, 3, 'CG-DEMO26-RESCHEDULE', '2026-12-11', '2026-12-12', 'pickup_at_store', 'User Demo', '081200000003', NULL, 120000.00, 0.00, 0.00, 120000.00, 'confirmed', '[SIMULASI DEMO] Perubahan jadwal menunggu persetujuan', '2026-12-07 01:00:00', '2026-12-08 01:00:00'),
(12, 3, 'CG-DEMO26-RES-OK', '2026-12-14', '2026-12-15', 'pickup_at_store', 'User Demo', '081200000003', NULL, 40000.00, 0.00, 0.00, 40000.00, 'confirmed', '[SIMULASI DEMO] Perubahan jadwal sudah disetujui', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(13, 3, 'CG-DEMO26-PICKUP', '2026-12-08', '2026-12-09', 'pickup_at_store', 'User Demo', '081200000003', NULL, 20000.00, 0.00, 0.00, 20000.00, 'confirmed', '[SIMULASI DEMO] Ambil di toko, siap serah terima hari ini', '2026-12-07 01:00:00', '2026-12-08 01:00:00'),
(14, 3, 'CG-DEMO26-DELIVERY', '2026-12-08', '2026-12-10', 'doorstep_delivery', 'User Demo', '081200000003', 'Alamat simulasi, Surakarta', 180000.00, 0.00, 0.00, 180000.00, 'confirmed', '[SIMULASI DEMO] Antar ke alamat, siap berangkat', '2026-12-07 01:00:00', '2026-12-08 01:00:00'),
(15, 3, 'CG-DEMO26-ON-WAY', '2026-12-08', '2026-12-09', 'doorstep_delivery', 'User Demo', '081200000003', 'Alamat simulasi, Surakarta', 40000.00, 0.00, 0.00, 40000.00, 'confirmed', '[SIMULASI DEMO] Pengantaran sedang dalam perjalanan', '2026-12-07 01:00:00', '2026-12-08 01:00:00'),
(16, 3, 'CG-DEMO26-RETURN', '2026-12-07', '2026-12-08', 'pickup_at_store', 'User Demo', '081200000003', NULL, 32000.00, 0.00, 0.00, 32000.00, 'ongoing', '[SIMULASI DEMO] Sewa aktif, siap diperiksa saat pengembalian', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(17, 3, 'CG-DEMO26-OVERDUE', '2026-12-04', '2026-12-07', 'doorstep_delivery', 'User Demo', '081200000003', 'Alamat simulasi, Surakarta', 40000.00, 0.00, 0.00, 40000.00, 'ongoing', '[SIMULASI DEMO] Barang terlambat kembali; staf dijadwalkan menjemput', '2026-12-03 01:00:00', '2026-12-08 01:00:00'),
(18, 3, 'CG-DEMO26-LATE-PAID', '2026-12-04', '2026-12-06', 'pickup_at_store', 'User Demo', '081200000003', NULL, 45000.00, 0.00, 0.00, 45000.00, 'completed', '[SIMULASI DEMO] Pengembalian selesai, denda keterlambatan sudah dibayar', '2026-12-03 01:00:00', '2026-12-08 01:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `booking_details`
--

CREATE TABLE `booking_details` (
  `booking_detail_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `booking_package_id` bigint(20) UNSIGNED DEFAULT NULL,
  `equipment_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `rental_days` int(10) UNSIGNED NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `item_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `booking_details`
--

INSERT INTO `booking_details` (`booking_detail_id`, `booking_id`, `booking_package_id`, `equipment_id`, `quantity`, `unit_price`, `rental_days`, `subtotal`, `item_notes`) VALUES
(1, 1, NULL, 6, 1, 10000.00, 5, 50000.00, NULL),
(2, 2, 1, 2, 1, 0.00, 5, 0.00, NULL),
(3, 2, 1, 3, 2, 0.00, 5, 0.00, NULL),
(4, 2, 1, 4, 2, 0.00, 5, 0.00, NULL),
(5, 2, 1, 6, 1, 0.00, 5, 0.00, NULL),
(6, 2, NULL, 4, 1, 8000.00, 5, 40000.00, NULL),
(7, 2, NULL, 5, 1, 20000.00, 5, 100000.00, NULL),
(8, 3, NULL, 4, 2, 8000.00, 5, 80000.00, NULL),
(9, 4, NULL, 6, 1, 10000.00, 2, 20000.00, NULL),
(10, 5, NULL, 3, 1, 15000.00, 3, 45000.00, NULL),
(11, 6, NULL, 2, 1, 40000.00, 2, 80000.00, NULL),
(12, 7, NULL, 5, 1, 20000.00, 2, 40000.00, NULL),
(13, 8, NULL, 6, 1, 10000.00, 2, 20000.00, NULL),
(14, 9, NULL, 3, 1, 15000.00, 3, 45000.00, NULL),
(15, 10, NULL, 2, 1, 40000.00, 5, 200000.00, NULL),
(16, 11, NULL, 1, 1, 60000.00, 2, 120000.00, NULL),
(17, 12, NULL, 5, 1, 20000.00, 2, 40000.00, NULL),
(18, 13, NULL, 6, 1, 10000.00, 2, 20000.00, NULL),
(19, 14, NULL, 1, 1, 60000.00, 3, 180000.00, NULL),
(20, 15, NULL, 5, 1, 20000.00, 2, 40000.00, NULL),
(21, 16, NULL, 4, 2, 8000.00, 2, 32000.00, NULL),
(22, 17, NULL, 6, 1, 10000.00, 4, 40000.00, NULL),
(23, 18, NULL, 3, 1, 15000.00, 3, 45000.00, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `booking_packages`
--

CREATE TABLE `booking_packages` (
  `booking_package_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `package_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL,
  `rental_days` int(10) UNSIGNED NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `booking_packages`
--

INSERT INTO `booking_packages` (`booking_package_id`, `booking_id`, `package_id`, `quantity`, `unit_price`, `rental_days`, `subtotal`) VALUES
(1, 2, 1, 1, 90000.00, 5, 450000.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `cancellations`
--

CREATE TABLE `cancellations` (
  `cancellation_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `requested_by` bigint(20) UNSIGNED NOT NULL,
  `reason` text NOT NULL,
  `cancellation_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `processed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `refund_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `refund_status` enum('not_required','pending','processing','completed') NOT NULL DEFAULT 'not_required',
  `refunded_at` datetime DEFAULT NULL,
  `refund_notes` text DEFAULT NULL,
  `staff_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `cancellations`
--

INSERT INTO `cancellations` (`cancellation_id`, `booking_id`, `requested_by`, `reason`, `cancellation_status`, `processed_by`, `processed_at`, `refund_amount`, `refund_status`, `refunded_at`, `refund_notes`, `staff_notes`, `created_at`) VALUES
(1, 6, 3, 'Jadwal perjalanan berubah (simulasi)', 'pending', NULL, NULL, 0.00, 'not_required', NULL, NULL, NULL, '2026-12-08 01:00:00'),
(2, 7, 3, 'Perjalanan dibatalkan (simulasi)', 'approved', 1, '2026-12-07 09:00:00', 40000.00, 'pending', NULL, NULL, 'Pengajuan H-4, refund penuh', '2026-12-07 01:00:00'),
(3, 8, 3, 'Perubahan rencana (simulasi)', 'rejected', 1, '2026-12-07 09:00:00', 0.00, 'not_required', NULL, NULL, 'Contoh riwayat penolakan; koordinasi dengan pelanggan', '2026-12-06 02:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `categories`
--

CREATE TABLE `categories` (
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `created_at`) VALUES
(1, 'Tenda', NULL, '2026-12-05 07:24:56'),
(2, 'Sleeping bag', NULL, '2026-12-05 07:24:56'),
(3, 'Matras', NULL, '2026-12-05 07:24:56'),
(4, 'Peralatan masak', NULL, '2026-12-05 07:24:56'),
(5, 'Penerangan', NULL, '2026-12-05 07:24:56');

-- --------------------------------------------------------

--
-- Struktur dari tabel `complaints`
--

CREATE TABLE `complaints` (
  `complaint_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `complaint_status` enum('open','in_progress','resolved') NOT NULL DEFAULT 'open',
  `staff_response` text DEFAULT NULL,
  `handled_by` bigint(20) UNSIGNED DEFAULT NULL,
  `handled_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `complaints`
--

INSERT INTO `complaints` (`complaint_id`, `booking_id`, `user_id`, `subject`, `message`, `complaint_status`, `staff_response`, `handled_by`, `handled_at`, `created_at`) VALUES
(1, 3, 3, 'Coba mengadu', 'Mengadu test', 'resolved', 'yaudahsih', 1, '2026-12-08 08:35:02', '2026-12-08 01:32:53'),
(2, 16, 3, 'Konfirmasi pengembalian barang (demo)', 'Apakah barang bisa dikembalikan siang ini?', 'open', NULL, NULL, NULL, '2026-12-08 01:00:00'),
(3, 17, 3, 'Penjemputan barang (demo)', 'Mohon konfirmasi jadwal penjemputan.', 'in_progress', 'Staf sedang mengonfirmasi jadwal.', 1, '2026-12-07 11:00:00', '2026-12-07 01:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `contacts`
--

CREATE TABLE `contacts` (
  `contact_id` bigint(20) UNSIGNED NOT NULL,
  `contact_type` enum('whatsapp','instagram','tiktok','email','address','other') NOT NULL,
  `label` varchar(100) NOT NULL,
  `contact_value` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `contacts`
--

INSERT INTO `contacts` (`contact_id`, `contact_type`, `label`, `contact_value`, `is_active`, `display_order`, `created_at`) VALUES
(1, 'email', 'Email CampGo (demo)', 'campgo@example.test', 1, 1, '2026-12-08 01:00:00'),
(2, 'address', 'CampGo Store', 'Jl. A. Yani No.200, Dusun II, Pabelan, Kec. Kartasura, Kabupaten Sukoharjo, Jawa Tengah 57161', 1, 2, '2026-12-08 01:00:00'),
(3, 'whatsapp', 'WhatsApp', '+62 82137750616', 1, 0, '2026-12-08 02:20:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `deliveries`
--

CREATE TABLE `deliveries` (
  `delivery_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `fulfillment_method` enum('pickup_at_store','doorstep_delivery') NOT NULL,
  `delivery_address` text DEFAULT NULL,
  `delivery_schedule` datetime DEFAULT NULL,
  `delivery_status` enum('not_scheduled','scheduled','on_the_way','delivered','picked_up') NOT NULL DEFAULT 'not_scheduled',
  `handled_by` bigint(20) UNSIGNED DEFAULT NULL,
  `handover_at` datetime DEFAULT NULL,
  `identity_type` varchar(60) DEFAULT NULL,
  `identity_received` tinyint(1) NOT NULL DEFAULT 0,
  `identity_received_at` datetime DEFAULT NULL,
  `identity_returned_at` datetime DEFAULT NULL,
  `identity_notes` text DEFAULT NULL,
  `handover_notes` text DEFAULT NULL,
  `return_method` enum('customer_returns_to_store','staff_pickup') DEFAULT NULL,
  `return_pickup_address` text DEFAULT NULL,
  `return_pickup_schedule` datetime DEFAULT NULL,
  `return_pickup_status` enum('not_required','pending','scheduled','completed') NOT NULL DEFAULT 'not_required',
  `return_handled_by` bigint(20) UNSIGNED DEFAULT NULL,
  `return_pickup_at` datetime DEFAULT NULL,
  `operational_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `deliveries`
--

INSERT INTO `deliveries` (`delivery_id`, `booking_id`, `fulfillment_method`, `delivery_address`, `delivery_schedule`, `delivery_status`, `handled_by`, `handover_at`, `identity_type`, `identity_received`, `identity_received_at`, `identity_returned_at`, `identity_notes`, `handover_notes`, `return_method`, `return_pickup_address`, `return_pickup_schedule`, `return_pickup_status`, `return_handled_by`, `return_pickup_at`, `operational_notes`, `created_at`, `updated_at`) VALUES
(1, 1, 'pickup_at_store', NULL, NULL, 'not_scheduled', NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, NULL, '2026-12-05 10:01:56', '2026-12-05 10:01:56'),
(2, 2, 'pickup_at_store', NULL, NULL, 'not_scheduled', NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, NULL, '2026-12-05 10:04:05', '2026-12-05 10:04:05'),
(3, 3, 'pickup_at_store', NULL, '2026-12-08 01:30:00', 'picked_up', 1, '2026-12-08 01:30:50', 'KTP', 1, '2026-12-08 01:30:50', '2026-12-08 01:47:08', NULL, '', 'customer_returns_to_store', NULL, NULL, 'completed', 2, '2026-12-08 01:47:08', '', '2026-12-05 10:07:08', '2026-12-07 18:47:08'),
(4, 4, 'pickup_at_store', NULL, NULL, 'not_scheduled', NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-08 01:00:00', '2026-12-08 01:00:00'),
(5, 5, 'pickup_at_store', NULL, NULL, 'not_scheduled', NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-08 01:00:00', '2026-12-08 01:00:00'),
(6, 6, 'pickup_at_store', NULL, NULL, 'not_scheduled', NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-07 01:00:00', '2026-12-08 01:00:00'),
(7, 7, 'pickup_at_store', NULL, NULL, 'not_scheduled', NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(8, 8, 'pickup_at_store', NULL, NULL, 'not_scheduled', NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(9, 9, 'pickup_at_store', NULL, '2026-12-07 10:00:00', 'picked_up', 1, '2026-12-07 10:00:00', 'KTP', 1, '2026-12-07 10:00:00', NULL, NULL, 'Simulasi serah terima', 'customer_returns_to_store', NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(10, 10, 'pickup_at_store', NULL, '2026-12-07 10:00:00', 'picked_up', 1, '2026-12-07 10:00:00', 'KTP', 1, '2026-12-07 10:00:00', NULL, NULL, 'Simulasi serah terima', 'customer_returns_to_store', NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(11, 11, 'pickup_at_store', NULL, '2026-12-11 10:00:00', 'scheduled', 1, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-07 01:00:00', '2026-12-08 01:00:00'),
(12, 12, 'pickup_at_store', NULL, NULL, 'not_scheduled', NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(13, 13, 'pickup_at_store', NULL, '2026-12-08 10:00:00', 'scheduled', 1, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-07 01:00:00', '2026-12-08 01:00:00'),
(14, 14, 'doorstep_delivery', 'Alamat simulasi, Surakarta', '2026-12-08 10:00:00', 'scheduled', 1, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-07 01:00:00', '2026-12-08 01:00:00'),
(15, 15, 'doorstep_delivery', 'Alamat simulasi, Surakarta', '2026-12-08 10:00:00', 'on_the_way', 1, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-07 01:00:00', '2026-12-08 01:00:00'),
(16, 16, 'pickup_at_store', NULL, '2026-12-07 10:00:00', 'picked_up', 1, '2026-12-07 10:00:00', 'KTP', 1, '2026-12-07 10:00:00', NULL, NULL, 'Simulasi serah terima', 'customer_returns_to_store', NULL, NULL, 'not_required', NULL, NULL, 'Data simulasi', '2026-12-05 01:00:00', '2026-12-08 01:00:00'),
(17, 17, 'doorstep_delivery', 'Alamat simulasi, Surakarta', '2026-12-04 10:00:00', 'delivered', 1, '2026-12-04 10:00:00', 'KTP', 1, '2026-12-04 10:00:00', NULL, NULL, 'Simulasi serah terima', 'staff_pickup', 'Alamat simulasi, Surakarta', '2026-12-08 14:00:00', 'scheduled', 1, NULL, 'Data simulasi', '2026-12-03 01:00:00', '2026-12-08 01:00:00'),
(18, 18, 'pickup_at_store', NULL, '2026-12-04 10:00:00', 'picked_up', 1, '2026-12-04 10:00:00', 'KTP', 1, '2026-12-04 10:00:00', '2026-12-08 08:00:00', NULL, 'Simulasi serah terima', 'customer_returns_to_store', NULL, NULL, 'completed', 1, '2026-12-08 08:00:00', 'Data simulasi', '2026-12-03 01:00:00', '2026-12-08 01:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `equipment`
--

CREATE TABLE `equipment` (
  `equipment_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `equipment_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `price_per_day` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock_total` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `stock_unavailable` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `item_condition` enum('excellent','good','fair','maintenance') NOT NULL DEFAULT 'good',
  `item_status` enum('available','inactive') NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `equipment`
--

INSERT INTO `equipment` (`equipment_id`, `category_id`, `equipment_name`, `description`, `specifications`, `image_path`, `price_per_day`, `stock_total`, `stock_unavailable`, `item_condition`, `item_status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Tenda Dome 4 Orang', 'Tenda dome yang nyaman untuk keluarga atau rombongan kecil, mudah dipasang.', 'Kapasitas: 4 orang\r\nBahan: polyester anti air\r\nKerangka: fiberglass', 'uploads/equipment/2932430f1ff79826978f039644bd2b7e.jpg', 60000.00, 5, 0, 'good', 'available', '2026-12-05 07:24:56', '2026-12-08 01:45:09'),
(2, 1, 'Tenda Dome 2 Orang', 'Tenda ringan untuk berdua, cocok untuk camping santai di akhir pekan.', 'Kapasitas: 2 orang\r\nBahan: polyester anti air\r\nKerangka: fiberglass', 'uploads/equipment/31d3568942b52ae52a4666c54620b004.jpg', 40000.00, 6, 0, 'good', 'available', '2026-12-05 07:24:56', '2026-12-08 01:44:58'),
(3, 2, 'Sleeping Bag Polar', 'Sleeping bag hangat berbahan polar yang lembut untuk malam yang dingin.', 'Bahan: polar\r\nUkuran: dewasa\r\nDilengkapi tas penyimpanan', 'uploads/equipment/31eaf334c18990ac0d6e52602bc5c7f4.jpg', 15000.00, 12, 0, 'good', 'available', '2026-12-05 07:24:56', '2026-12-08 01:42:54'),
(4, 3, 'Matras Gulung', 'Alas tidur gulung yang ringan, melindungi dari dinginnya tanah.', 'Bahan: foam\r\nUkuran: 180 x 60 cm\r\nBisa digulung', 'uploads/equipment/ca7864e2d2c25ba0ba6b9b2585fd5961.jpg', 8000.00, 15, 1, 'good', 'available', '2026-12-05 07:24:56', '2026-12-08 01:41:28'),
(5, 4, 'Kompor Portable + Gas', 'Kompor portable lengkap dengan gas, praktis untuk memasak di tenda.', 'Sudah termasuk 1 tabung gas\r\nBisa dilipat\r\nCocok untuk 2-4 orang', 'uploads/equipment/89cb0fb9c8f89f0b0718a68a7e948b94.jpg', 20000.00, 6, 0, 'good', 'available', '2026-12-05 07:24:56', '2026-12-08 01:42:11'),
(6, 5, 'Lampu Tenda LED', 'Lampu LED yang terang dan hemat daya untuk menerangi tenda.', 'Sumber cahaya: LED\r\nBisa digantung\r\nBaterai terpisah', 'uploads/equipment/0efceab0b103307f3733569d4d326961.jpg', 10000.00, 10, 0, 'good', 'available', '2026-12-05 07:24:56', '2026-12-08 01:40:40');

-- --------------------------------------------------------

--
-- Struktur dari tabel `extensions`
--

CREATE TABLE `extensions` (
  `extension_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `requested_by` bigint(20) UNSIGNED NOT NULL,
  `old_end_date` date NOT NULL,
  `requested_end_date` date NOT NULL,
  `approved_end_date` date DEFAULT NULL,
  `additional_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `extension_status` enum('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending',
  `processed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `customer_notes` text DEFAULT NULL,
  `staff_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `extensions`
--

INSERT INTO `extensions` (`extension_id`, `booking_id`, `requested_by`, `old_end_date`, `requested_end_date`, `approved_end_date`, `additional_cost`, `extension_status`, `processed_by`, `processed_at`, `customer_notes`, `staff_notes`, `created_at`) VALUES
(1, 9, 3, '2026-12-09', '2026-12-11', NULL, 30000.00, 'pending', NULL, NULL, 'Camping diperpanjang dua hari (simulasi)', NULL, '2026-12-08 01:00:00'),
(2, 10, 3, '2026-12-09', '2026-12-11', '2026-12-11', 80000.00, 'approved', 1, '2026-12-08 08:15:00', 'Tambah dua hari', 'Stok tersedia (simulasi)', '2026-12-08 01:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `handover_items`
--

CREATE TABLE `handover_items` (
  `handover_item_id` bigint(20) UNSIGNED NOT NULL,
  `booking_detail_id` bigint(20) UNSIGNED NOT NULL,
  `quantity_handed_over` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `condition_at_handover` enum('excellent','good','fair') NOT NULL DEFAULT 'good',
  `checklist_complete` tinyint(1) NOT NULL DEFAULT 0,
  `handover_notes` text DEFAULT NULL,
  `checked_by` bigint(20) UNSIGNED DEFAULT NULL,
  `checked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `handover_items`
--

INSERT INTO `handover_items` (`handover_item_id`, `booking_detail_id`, `quantity_handed_over`, `condition_at_handover`, `checklist_complete`, `handover_notes`, `checked_by`, `checked_at`) VALUES
(1, 8, 2, 'good', 1, '', 1, '2026-12-08 01:30:50'),
(2, 14, 1, 'good', 1, 'Simulasi: barang lengkap', 1, '2026-12-07 10:00:00'),
(3, 15, 1, 'good', 1, 'Simulasi: barang lengkap', 1, '2026-12-07 10:00:00'),
(4, 21, 2, 'good', 1, 'Simulasi: barang lengkap', 1, '2026-12-07 10:00:00'),
(5, 22, 1, 'good', 1, 'Simulasi: barang lengkap', 1, '2026-12-04 10:00:00'),
(6, 23, 1, 'good', 1, 'Simulasi: barang lengkap', 1, '2026-12-04 10:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `packages`
--

CREATE TABLE `packages` (
  `package_id` bigint(20) UNSIGNED NOT NULL,
  `package_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `price_per_day` decimal(12,2) NOT NULL,
  `package_status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `packages`
--

INSERT INTO `packages` (`package_id`, `package_name`, `description`, `image_path`, `price_per_day`, `package_status`, `created_at`) VALUES
(1, 'Paket Hemat 2 Orang', 'Tenda 2 orang, 2 sleeping bag, 2 matras, lampu', 'uploads/equipment/8ed6b38c1772cecfccb5733edee9b768.jpg', 90000.00, 'active', '2026-12-05 07:24:56');

-- --------------------------------------------------------

--
-- Struktur dari tabel `package_items`
--

CREATE TABLE `package_items` (
  `package_item_id` bigint(20) UNSIGNED NOT NULL,
  `package_id` bigint(20) UNSIGNED NOT NULL,
  `equipment_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `package_items`
--

INSERT INTO `package_items` (`package_item_id`, `package_id`, `equipment_id`, `quantity`) VALUES
(1, 1, 2, 1),
(2, 1, 3, 2),
(3, 1, 4, 2),
(4, 1, 6, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `payments`
--

CREATE TABLE `payments` (
  `payment_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `extension_id` bigint(20) UNSIGNED DEFAULT NULL,
  `payment_method` enum('transfer','cash') NOT NULL,
  `payment_channel` enum('bank_bca','bank_bri','qris','cash') DEFAULT NULL,
  `payment_type` enum('full_payment','extension','penalty') NOT NULL DEFAULT 'full_payment',
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('unpaid','waiting_verification','paid','rejected','refunded') NOT NULL DEFAULT 'unpaid',
  `proof_image` varchar(255) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `verification_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `payments`
--

INSERT INTO `payments` (`payment_id`, `booking_id`, `extension_id`, `payment_method`, `payment_channel`, `payment_type`, `amount`, `payment_status`, `proof_image`, `paid_at`, `verified_by`, `verified_at`, `verification_notes`, `created_at`) VALUES
(1, 1, NULL, 'transfer', 'bank_bri', 'full_payment', 50000.00, 'unpaid', NULL, NULL, NULL, NULL, NULL, '2026-12-05 10:01:56'),
(2, 2, NULL, 'transfer', 'bank_bri', 'full_payment', 590000.00, 'unpaid', NULL, NULL, NULL, NULL, NULL, '2026-12-05 10:04:05'),
(3, 3, NULL, 'cash', 'cash', 'full_payment', 80000.00, 'paid', NULL, '2026-12-05 17:47:45', 1, '2026-12-05 17:47:45', NULL, '2026-12-05 10:07:08'),
(4, 3, NULL, 'transfer', NULL, 'penalty', 20000.00, 'unpaid', NULL, NULL, NULL, NULL, NULL, '2026-12-07 18:47:08'),
(5, 4, NULL, 'cash', 'cash', 'full_payment', 20000.00, 'unpaid', NULL, NULL, NULL, NULL, NULL, '2026-12-08 01:00:00'),
(6, 5, NULL, 'transfer', 'bank_bri', 'full_payment', 45000.00, 'waiting_verification', 'uploads/payments/campgo-demo-proof.png', NULL, NULL, NULL, NULL, '2026-12-08 01:00:00'),
(7, 6, NULL, 'cash', 'cash', 'full_payment', 80000.00, 'paid', NULL, '2026-12-07 09:00:00', 1, '2026-12-07 09:00:00', 'Simulasi pembayaran tunai', '2026-12-07 01:00:00'),
(8, 7, NULL, 'cash', 'cash', 'full_payment', 40000.00, 'paid', NULL, '2026-12-05 09:00:00', 1, '2026-12-05 09:00:00', 'Simulasi pembayaran tunai', '2026-12-05 01:00:00'),
(9, 8, NULL, 'cash', 'cash', 'full_payment', 20000.00, 'paid', NULL, '2026-12-05 09:00:00', 1, '2026-12-05 09:00:00', 'Simulasi pembayaran tunai', '2026-12-05 01:00:00'),
(10, 9, NULL, 'cash', 'cash', 'full_payment', 45000.00, 'paid', NULL, '2026-12-05 09:00:00', 1, '2026-12-05 09:00:00', 'Simulasi pembayaran tunai', '2026-12-05 01:00:00'),
(11, 10, NULL, 'cash', 'cash', 'full_payment', 120000.00, 'paid', NULL, '2026-12-05 09:00:00', 1, '2026-12-05 09:00:00', 'Simulasi pembayaran tunai', '2026-12-05 01:00:00'),
(12, 10, 2, 'cash', 'cash', 'extension', 80000.00, 'unpaid', NULL, NULL, NULL, NULL, NULL, '2026-12-08 01:15:00'),
(13, 11, NULL, 'cash', 'cash', 'full_payment', 120000.00, 'paid', NULL, '2026-12-07 09:00:00', 1, '2026-12-07 09:00:00', 'Simulasi pembayaran tunai', '2026-12-07 01:00:00'),
(14, 12, NULL, 'cash', 'cash', 'full_payment', 40000.00, 'paid', NULL, '2026-12-05 09:00:00', 1, '2026-12-05 09:00:00', 'Simulasi pembayaran tunai', '2026-12-05 01:00:00'),
(15, 13, NULL, 'cash', 'cash', 'full_payment', 20000.00, 'paid', NULL, '2026-12-07 09:00:00', 1, '2026-12-07 09:00:00', 'Simulasi pembayaran tunai', '2026-12-07 01:00:00'),
(16, 14, NULL, 'cash', 'cash', 'full_payment', 180000.00, 'paid', NULL, '2026-12-07 09:00:00', 1, '2026-12-07 09:00:00', 'Simulasi pembayaran tunai', '2026-12-07 01:00:00'),
(17, 15, NULL, 'cash', 'cash', 'full_payment', 40000.00, 'paid', NULL, '2026-12-07 09:00:00', 1, '2026-12-07 09:00:00', 'Simulasi pembayaran tunai', '2026-12-07 01:00:00'),
(18, 16, NULL, 'cash', 'cash', 'full_payment', 32000.00, 'paid', NULL, '2026-12-05 09:00:00', 1, '2026-12-05 09:00:00', 'Simulasi pembayaran tunai', '2026-12-05 01:00:00'),
(19, 17, NULL, 'cash', 'cash', 'full_payment', 40000.00, 'paid', NULL, '2026-12-03 09:00:00', 1, '2026-12-03 09:00:00', 'Simulasi pembayaran tunai', '2026-12-03 01:00:00'),
(20, 18, NULL, 'cash', 'cash', 'full_payment', 45000.00, 'paid', NULL, '2026-12-03 09:00:00', 1, '2026-12-03 09:00:00', 'Simulasi pembayaran tunai', '2026-12-03 01:00:00'),
(21, 18, NULL, 'cash', 'cash', 'penalty', 15000.00, 'paid', NULL, '2026-12-08 08:30:00', 1, '2026-12-08 08:30:00', 'Simulasi denda tunai', '2026-12-08 01:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `reschedules`
--

CREATE TABLE `reschedules` (
  `reschedule_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `requested_by` bigint(20) UNSIGNED NOT NULL,
  `old_start_date` date NOT NULL,
  `old_end_date` date NOT NULL,
  `new_start_date` date NOT NULL,
  `new_end_date` date NOT NULL,
  `reschedule_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `customer_reason` text DEFAULT NULL,
  `staff_notes` text DEFAULT NULL,
  `processed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `reschedules`
--

INSERT INTO `reschedules` (`reschedule_id`, `booking_id`, `requested_by`, `old_start_date`, `old_end_date`, `new_start_date`, `new_end_date`, `reschedule_status`, `customer_reason`, `staff_notes`, `processed_by`, `processed_at`, `created_at`) VALUES
(1, 11, 3, '2026-12-11', '2026-12-12', '2026-12-14', '2026-12-15', 'pending', 'Menyesuaikan jadwal peserta', NULL, NULL, NULL, '2026-12-08 01:00:00'),
(2, 12, 3, '2026-12-11', '2026-12-12', '2026-12-14', '2026-12-15', 'approved', 'Perubahan jadwal simulasi', 'Disetujui; jadwal pengantaran diatur ulang', 1, '2026-12-07 09:00:00', '2026-12-06 02:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `returns`
--

CREATE TABLE `returns` (
  `return_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `received_by` bigint(20) UNSIGNED DEFAULT NULL,
  `return_date` datetime DEFAULT NULL,
  `return_status` enum('not_returned','inspection','completed') NOT NULL DEFAULT 'not_returned',
  `general_condition` enum('good','damaged','incomplete','lost') DEFAULT NULL,
  `late_days` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `late_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `inspection_notes` text DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `returns`
--

INSERT INTO `returns` (`return_id`, `booking_id`, `received_by`, `return_date`, `return_status`, `general_condition`, `late_days`, `late_fee`, `inspection_notes`, `completed_at`, `created_at`) VALUES
(1, 3, 2, '2026-12-08 01:47:08', 'completed', 'damaged', 0, 0.00, '', '2026-12-08 01:47:08', '2026-12-07 18:47:08'),
(2, 18, 1, '2026-12-08 08:00:00', 'completed', 'good', 2, 15000.00, 'Simulasi terlambat dua hari; kondisi barang baik', '2026-12-08 08:00:00', '2026-12-08 01:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `return_details`
--

CREATE TABLE `return_details` (
  `return_detail_id` bigint(20) UNSIGNED NOT NULL,
  `return_id` bigint(20) UNSIGNED NOT NULL,
  `equipment_id` bigint(20) UNSIGNED NOT NULL,
  `quantity_returned` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `quantity_good` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `quantity_damaged` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `quantity_lost` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `checklist_complete` tinyint(1) NOT NULL DEFAULT 0,
  `condition_notes` text DEFAULT NULL,
  `damage_description` text DEFAULT NULL,
  `replacement_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `replacement_unit_value` decimal(12,2) DEFAULT NULL,
  `damage_unit_cost` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `return_details`
--

INSERT INTO `return_details` (`return_detail_id`, `return_id`, `equipment_id`, `quantity_returned`, `quantity_good`, `quantity_damaged`, `quantity_lost`, `checklist_complete`, `condition_notes`, `damage_description`, `replacement_cost`, `replacement_unit_value`, `damage_unit_cost`) VALUES
(1, 1, 4, 2, 1, 1, 0, 1, '', 'Matras sobek', 20000.00, 100000.00, 20000.00),
(2, 2, 3, 1, 1, 0, 0, 1, 'Lengkap dan baik', NULL, 0.00, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `stock_movements`
--

CREATE TABLE `stock_movements` (
  `movement_id` bigint(20) UNSIGNED NOT NULL,
  `equipment_id` bigint(20) UNSIGNED NOT NULL,
  `movement_type` enum('stock_added','stock_removed','marked_unavailable','restored_available','adjustment') NOT NULL,
  `stock_total_before` int(10) UNSIGNED NOT NULL,
  `stock_total_after` int(10) UNSIGNED NOT NULL,
  `stock_unavailable_before` int(10) UNSIGNED NOT NULL,
  `stock_unavailable_after` int(10) UNSIGNED NOT NULL,
  `movement_notes` text DEFAULT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `stock_movements`
--

INSERT INTO `stock_movements` (`movement_id`, `equipment_id`, `movement_type`, `stock_total_before`, `stock_total_after`, `stock_unavailable_before`, `stock_unavailable_after`, `movement_notes`, `changed_by`, `created_at`) VALUES
(1, 4, 'marked_unavailable', 15, 15, 0, 1, 'Pengembalian booking CG-261205-TJQ3D; rusak 1 unit, hilang 0 unit. Return ID 1', 2, '2026-12-07 18:47:08');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(25) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('customer','staff','admin') NOT NULL DEFAULT 'customer',
  `account_status` enum('active','inactive','blocked') NOT NULL DEFAULT 'active',
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `account_status`, `address`, `created_at`, `updated_at`) VALUES
(1, 'Staff Demo', 'staff@demo.test', '089765432123', '$2y$10$JRpGHu1jrRgzB6LSuiK9o.U8ATZCuLxS6f6hs5pymMHHtnjDlTg6C', 'staff', 'active', 'DIY', '2026-11-21 17:41:15', '2026-12-05 07:32:49'),
(2, 'Admin Demo', 'admin@demo.test', '081200000001', '$2y$10$gEgU50E5CxurXp9mDoe9vutXGgH4NLZdx/hiEUcJEHnTvyJtx2KTy', 'admin', 'active', 'Surakarta', '2026-12-05 07:24:56', '2026-12-05 07:24:56'),
(3, 'User Demo', 'user@demo.test', '081200000003', '$2y$10$kDGacgtAzzfFEZhYyOsns.YKqnMvwcS0GgYakhwf.AvmhHA0Qp8.6', 'customer', 'active', 'Surakarta', '2026-12-05 07:24:56', '2026-12-05 07:24:56'),
(4, 'Customer Demo Terblokir', 'campgo.blocked@demo.test', NULL, '$2y$10$kDGacgtAzzfFEZhYyOsns.YKqnMvwcS0GgYakhwf.AvmhHA0Qp8.6', 'customer', 'blocked', 'Alamat simulasi', '2026-12-08 01:00:00', '2026-12-08 01:00:00'),
(5, 'Customer Demo Nonaktif', 'campgo.inactive@demo.test', NULL, '$2y$10$kDGacgtAzzfFEZhYyOsns.YKqnMvwcS0GgYakhwf.AvmhHA0Qp8.6', 'customer', 'inactive', 'Alamat simulasi', '2026-12-08 01:00:00', '2026-12-08 01:00:00');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_activity_logs_user` (`user_id`),
  ADD KEY `idx_activity_logs_created` (`created_at`),
  ADD KEY `idx_activity_logs_target` (`target_table`,`target_id`);

--
-- Indeks untuk tabel `articles`
--
ALTER TABLE `articles`
  ADD PRIMARY KEY (`article_id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `fk_articles_author` (`author_id`),
  ADD KEY `idx_articles_status` (`article_status`);

--
-- Indeks untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD UNIQUE KEY `booking_code` (`booking_code`),
  ADD KEY `idx_bookings_user` (`user_id`),
  ADD KEY `idx_bookings_dates` (`start_date`,`end_date`),
  ADD KEY `idx_bookings_status` (`booking_status`);

--
-- Indeks untuk tabel `booking_details`
--
ALTER TABLE `booking_details`
  ADD PRIMARY KEY (`booking_detail_id`),
  ADD KEY `idx_booking_details_booking` (`booking_id`),
  ADD KEY `idx_booking_details_booking_package` (`booking_package_id`),
  ADD KEY `idx_booking_details_equipment` (`equipment_id`);

--
-- Indeks untuk tabel `booking_packages`
--
ALTER TABLE `booking_packages`
  ADD PRIMARY KEY (`booking_package_id`),
  ADD KEY `idx_booking_packages_booking` (`booking_id`),
  ADD KEY `idx_booking_packages_package` (`package_id`);

--
-- Indeks untuk tabel `cancellations`
--
ALTER TABLE `cancellations`
  ADD PRIMARY KEY (`cancellation_id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `fk_cancellations_requester` (`requested_by`),
  ADD KEY `fk_cancellations_processor` (`processed_by`),
  ADD KEY `idx_cancellations_status` (`cancellation_status`);

--
-- Indeks untuk tabel `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indeks untuk tabel `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`complaint_id`),
  ADD KEY `fk_complaints_booking` (`booking_id`),
  ADD KEY `fk_complaints_user` (`user_id`),
  ADD KEY `fk_complaints_handler` (`handled_by`),
  ADD KEY `idx_complaints_status` (`complaint_status`);

--
-- Indeks untuk tabel `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`contact_id`);

--
-- Indeks untuk tabel `deliveries`
--
ALTER TABLE `deliveries`
  ADD PRIMARY KEY (`delivery_id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `fk_deliveries_handler` (`handled_by`),
  ADD KEY `fk_deliveries_return_handler` (`return_handled_by`);

--
-- Indeks untuk tabel `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`equipment_id`),
  ADD KEY `idx_equipment_category` (`category_id`),
  ADD KEY `idx_equipment_name` (`equipment_name`);

--
-- Indeks untuk tabel `extensions`
--
ALTER TABLE `extensions`
  ADD PRIMARY KEY (`extension_id`),
  ADD KEY `fk_extensions_requester` (`requested_by`),
  ADD KEY `fk_extensions_processor` (`processed_by`),
  ADD KEY `idx_extensions_booking` (`booking_id`),
  ADD KEY `idx_extensions_status` (`extension_status`);

--
-- Indeks untuk tabel `handover_items`
--
ALTER TABLE `handover_items`
  ADD PRIMARY KEY (`handover_item_id`),
  ADD KEY `booking_detail_id` (`booking_detail_id`),
  ADD KEY `checked_by` (`checked_by`);

--
-- Indeks untuk tabel `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`package_id`);

--
-- Indeks untuk tabel `package_items`
--
ALTER TABLE `package_items`
  ADD PRIMARY KEY (`package_item_id`),
  ADD UNIQUE KEY `unique_package_equipment` (`package_id`,`equipment_id`),
  ADD KEY `equipment_id` (`equipment_id`);

--
-- Indeks untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `fk_payments_booking` (`booking_id`),
  ADD KEY `fk_payments_verifier` (`verified_by`),
  ADD KEY `idx_payments_status` (`payment_status`),
  ADD KEY `fk_payments_extension` (`extension_id`);

--
-- Indeks untuk tabel `reschedules`
--
ALTER TABLE `reschedules`
  ADD PRIMARY KEY (`reschedule_id`),
  ADD KEY `fk_reschedules_requester` (`requested_by`),
  ADD KEY `fk_reschedules_processor` (`processed_by`),
  ADD KEY `idx_reschedules_booking` (`booking_id`),
  ADD KEY `idx_reschedules_status` (`reschedule_status`),
  ADD KEY `idx_reschedules_created` (`created_at`);

--
-- Indeks untuk tabel `returns`
--
ALTER TABLE `returns`
  ADD PRIMARY KEY (`return_id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `fk_returns_receiver` (`received_by`),
  ADD KEY `idx_returns_status` (`return_status`);

--
-- Indeks untuk tabel `return_details`
--
ALTER TABLE `return_details`
  ADD PRIMARY KEY (`return_detail_id`),
  ADD KEY `idx_return_details_return` (`return_id`),
  ADD KEY `idx_return_details_equipment` (`equipment_id`);

--
-- Indeks untuk tabel `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`movement_id`),
  ADD KEY `idx_stock_movements_equipment` (`equipment_id`),
  ADD KEY `idx_stock_movements_user` (`changed_by`),
  ADD KEY `idx_stock_movements_created` (`created_at`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `log_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT untuk tabel `articles`
--
ALTER TABLE `articles`
  MODIFY `article_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT untuk tabel `booking_details`
--
ALTER TABLE `booking_details`
  MODIFY `booking_detail_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT untuk tabel `booking_packages`
--
ALTER TABLE `booking_packages`
  MODIFY `booking_package_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `cancellations`
--
ALTER TABLE `cancellations`
  MODIFY `cancellation_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `complaints`
--
ALTER TABLE `complaints`
  MODIFY `complaint_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `contacts`
--
ALTER TABLE `contacts`
  MODIFY `contact_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `deliveries`
--
ALTER TABLE `deliveries`
  MODIFY `delivery_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT untuk tabel `equipment`
--
ALTER TABLE `equipment`
  MODIFY `equipment_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `extensions`
--
ALTER TABLE `extensions`
  MODIFY `extension_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `handover_items`
--
ALTER TABLE `handover_items`
  MODIFY `handover_item_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `packages`
--
ALTER TABLE `packages`
  MODIFY `package_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `package_items`
--
ALTER TABLE `package_items`
  MODIFY `package_item_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT untuk tabel `reschedules`
--
ALTER TABLE `reschedules`
  MODIFY `reschedule_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `returns`
--
ALTER TABLE `returns`
  MODIFY `return_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `return_details`
--
ALTER TABLE `return_details`
  MODIFY `return_detail_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `movement_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `user_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `articles`
--
ALTER TABLE `articles`
  ADD CONSTRAINT `fk_articles_author` FOREIGN KEY (`author_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `booking_details`
--
ALTER TABLE `booking_details`
  ADD CONSTRAINT `fk_booking_details_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_details_booking_package` FOREIGN KEY (`booking_package_id`) REFERENCES `booking_packages` (`booking_package_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_details_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `booking_packages`
--
ALTER TABLE `booking_packages`
  ADD CONSTRAINT `fk_booking_packages_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_packages_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`package_id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `cancellations`
--
ALTER TABLE `cancellations`
  ADD CONSTRAINT `fk_cancellations_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cancellations_processor` FOREIGN KEY (`processed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cancellations_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `fk_complaints_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_complaints_handler` FOREIGN KEY (`handled_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_complaints_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `deliveries`
--
ALTER TABLE `deliveries`
  ADD CONSTRAINT `fk_deliveries_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_deliveries_handler` FOREIGN KEY (`handled_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_deliveries_return_handler` FOREIGN KEY (`return_handled_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `equipment`
--
ALTER TABLE `equipment`
  ADD CONSTRAINT `fk_equipment_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `extensions`
--
ALTER TABLE `extensions`
  ADD CONSTRAINT `fk_extensions_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_extensions_processor` FOREIGN KEY (`processed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_extensions_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `handover_items`
--
ALTER TABLE `handover_items`
  ADD CONSTRAINT `handover_items_ibfk_1` FOREIGN KEY (`booking_detail_id`) REFERENCES `booking_details` (`booking_detail_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `handover_items_ibfk_2` FOREIGN KEY (`checked_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `package_items`
--
ALTER TABLE `package_items`
  ADD CONSTRAINT `package_items_ibfk_1` FOREIGN KEY (`package_id`) REFERENCES `packages` (`package_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `package_items_ibfk_2` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`);

--
-- Ketidakleluasaan untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_extension` FOREIGN KEY (`extension_id`) REFERENCES `extensions` (`extension_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `reschedules`
--
ALTER TABLE `reschedules`
  ADD CONSTRAINT `fk_reschedules_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reschedules_processor` FOREIGN KEY (`processed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reschedules_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `returns`
--
ALTER TABLE `returns`
  ADD CONSTRAINT `fk_returns_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_returns_receiver` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `return_details`
--
ALTER TABLE `return_details`
  ADD CONSTRAINT `fk_return_details_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_return_details_return` FOREIGN KEY (`return_id`) REFERENCES `returns` (`return_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `fk_stock_movements_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stock_movements_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
