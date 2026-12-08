<?php
// CAMPGO - Dashboard Staff | Frontend 2 (Nisa)
// Query ringkasan mengikuti staff/ringkasan_operasional.php (Backend 1).
require_once __DIR__ . '/../includes/inventory_service.php';
requireRole('staff'); // Admin juga memiliki akses sesuai aturan role CampGo.

$panelTitle = 'Dashboard Staff';
$activeMenu = 'dashboard';
$extraCss = ['dashboard.css'];
$dashboardMode = 'staff';

$cards = [
    ['label' => 'Total reservasi', 'value' => (int)(dbFetchOne($conn, 'SELECT COUNT(*) total FROM bookings')['total'] ?? 0), 'icon' => 'calendar', 'note' => 'Seluruh status booking', 'path' => 'staff/transactions/index.php'],
    ['label' => 'Sedang disewa', 'value' => (int)(dbFetchOne($conn, "SELECT COUNT(*) total FROM bookings WHERE booking_status='ongoing'")['total'] ?? 0), 'icon' => 'box', 'note' => 'Booking yang berlangsung', 'path' => 'staff/transactions/index.php'],
    ['label' => 'Pembatalan pending', 'value' => (int)(dbFetchOne($conn, "SELECT COUNT(*) total FROM cancellations WHERE cancellation_status='pending'")['total'] ?? 0), 'icon' => 'clock', 'note' => 'Menunggu keputusan', 'path' => 'staff/cancellations/index.php'],
    ['label' => 'Perpanjangan pending', 'value' => (int)(dbFetchOne($conn, "SELECT COUNT(*) total FROM extensions WHERE extension_status='pending'")['total'] ?? 0), 'icon' => 'calendar', 'note' => 'Menunggu persetujuan', 'path' => 'staff/extensions/index.php'],
    ['label' => 'Reschedule pending', 'value' => (int)(dbFetchOne($conn, "SELECT COUNT(*) total FROM reschedules WHERE reschedule_status='pending'")['total'] ?? 0), 'icon' => 'clock', 'note' => 'Permintaan perubahan jadwal', 'path' => 'staff/reschedules/index.php'],
    ['label' => 'Jenis perlengkapan', 'value' => (int)(dbFetchOne($conn, 'SELECT COUNT(*) total FROM equipment')['total'] ?? 0), 'icon' => 'box', 'note' => 'Jenis alat dalam inventaris', 'path' => 'staff/equipment/index.php'],

    ['label' => 'Jadwal sewa hari ini', 'value' => (int)(dbFetchOne($conn, "SELECT COUNT(*) total FROM bookings WHERE start_date <= CURDATE() AND end_date >= CURDATE() AND booking_status IN ('confirmed','ongoing')")['total'] ?? 0), 'icon' => 'calendar', 'note' => 'Periode sewa hari ini, confirmed/ongoing', 'path' => 'staff/transactions/index.php'],
    ['label' => 'Menunggu verifikasi', 'value' => (int)(dbFetchOne($conn, "SELECT COUNT(*) total FROM bookings WHERE booking_status='waiting_verification'")['total'] ?? 0), 'icon' => 'wallet', 'note' => 'Booking menunggu verifikasi pembayaran', 'path' => 'staff/transactions/index.php'],
];

$shortcuts = [
    ['Kelola transaksi', 'Periksa reservasi dan pembayaran.', 'staff/transactions/index.php', 'calendar'],
    ['Jadwal antar-jemput', 'Pantau pengantaran dan pengambilan.', 'staff/deliveries/index.php', 'truck'],
    ['Pengembalian', 'Periksa kelengkapan dan kondisi alat.', 'staff/returns/index.php', 'box'],
    ['Inventaris', 'Kelola perlengkapan dan paket sewa.', 'staff/equipment/index.php', 'box'],
];

include __DIR__ . '/../includes/dashboard_view.php';
