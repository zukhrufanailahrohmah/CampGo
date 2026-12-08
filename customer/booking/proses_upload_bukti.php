<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/payment_service.php';

requireRole('customer');

$kode = trim($_POST['booking_code'] ?? '');
$kembali = 'customer/history/detail.php?code=' . urlencode($kode);
require_post_csrf($kembali);

$jenis = dbFetchOne($conn, 'SELECT payment_type FROM payments WHERE payment_id = ?', 'i', [(int)($_POST['payment_id'] ?? 0)]);
if ($jenis && $jenis['payment_type'] !== 'full_payment') {
    $kembali = 'customer/booking/bayar_tambahan.php?code=' . urlencode($kode);
}

try {
    simpanBuktiTransfer($conn, (int)($_POST['payment_id'] ?? 0), currentUserId(), $_FILES['proof'] ?? [], (string)($_POST['payment_channel'] ?? ''));
    flash('success', 'Bukti pembayaran terkirim. Staff akan memverifikasi pembayaranmu.');
} catch (BookingException $e) {
    flash('error', $e->getMessage());
} catch (Throwable $e) {
    error_log('upload bukti gagal: ' . $e->getMessage());
    flash('error', 'Upload gagal. Silakan coba lagi.');
}

redirect($kembali);
