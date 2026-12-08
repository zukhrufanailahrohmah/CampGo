<?php
// CAMPGO - Dashboard Admin | Frontend 2
// Query ringkasan mengikuti admin/dashboard_operasional.php (Backend 1).
require_once __DIR__ . '/../includes/inventory_service.php';
requireRole('admin');

$panelTitle = 'Dashboard Admin';
$activeMenu = 'dashboard';
$extraCss = ['dashboard.css'];
$dashboardMode = 'admin';

$cards = [
    ['label' => 'Total pengguna', 'value' => (int)(dbFetchOne($conn, 'SELECT COUNT(*) total FROM users')['total'] ?? 0), 'icon' => 'users', 'note' => 'Seluruh akun terdaftar', 'path' => 'admin/users/index.php'],
    ['label' => 'Total staff', 'value' => (int)(dbFetchOne($conn, "SELECT COUNT(*) total FROM users WHERE role='staff'")['total'] ?? 0), 'icon' => 'staff', 'note' => 'Akun petugas operasional', 'path' => 'admin/users/index.php'],
    ['label' => 'Jenis perlengkapan', 'value' => (int)(dbFetchOne($conn, 'SELECT COUNT(*) total FROM equipment')['total'] ?? 0), 'icon' => 'box', 'note' => 'Jenis alat dalam inventaris', 'path' => 'staff/equipment/index.php'],
    ['label' => 'Total reservasi', 'value' => (int)(dbFetchOne($conn, 'SELECT COUNT(*) total FROM bookings')['total'] ?? 0), 'icon' => 'calendar', 'note' => 'Seluruh status booking', 'path' => 'staff/transactions/index.php'],
    ['label' => 'Pembatalan pending', 'value' => (int)(dbFetchOne($conn, "SELECT COUNT(*) total FROM cancellations WHERE cancellation_status='pending'")['total'] ?? 0), 'icon' => 'clock', 'note' => 'Menunggu keputusan petugas', 'path' => 'staff/cancellations/index.php'],
    ['label' => 'Customer terdaftar', 'value' => (int)(dbFetchOne($conn, "SELECT COUNT(*) total FROM users WHERE role='customer'")['total'] ?? 0), 'icon' => 'user', 'note' => 'Akun pelanggan', 'path' => 'admin/users/index.php'],

    ['label' => 'Jadwal sewa hari ini', 'value' => (int)(dbFetchOne($conn, "SELECT COUNT(*) total FROM bookings WHERE start_date <= CURDATE() AND end_date >= CURDATE() AND booking_status IN ('confirmed','ongoing')")['total'] ?? 0), 'icon' => 'calendar', 'note' => 'Periode sewa hari ini, confirmed/ongoing', 'path' => 'staff/transactions/index.php'],
    ['label' => 'Nilai booking terkonfirmasi', 'value' => (float)(dbFetchOne($conn, "SELECT COALESCE(SUM(total_amount),0) total FROM bookings WHERE booking_status IN ('confirmed','ongoing','completed')")['total'] ?? 0), 'money' => true, 'icon' => 'wallet', 'note' => 'Nilai booking, bukan pendapatan diterima', 'path' => 'admin/reports/index.php'],
];

$shortcuts = [
    ['Laporan operasional', 'Lihat laporan transaksi dan inventaris.', 'admin/reports/index.php', 'chart'],
    ['Manajemen akun', 'Kelola akun pelanggan dan petugas.', 'admin/users/index.php', 'users'],
    ['Inventaris', 'Pantau perlengkapan dan paket sewa.', 'staff/equipment/index.php', 'box'],
    ['Log aktivitas', 'Lihat riwayat tindakan petugas.', 'admin/logs/index.php', 'clock'],
];

include __DIR__ . '/../includes/dashboard_view.php';
