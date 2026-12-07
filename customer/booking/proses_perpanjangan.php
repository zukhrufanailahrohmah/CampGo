<?php
require_once __DIR__ . '/../../includes/rental_operations_service.php';
requireRole('customer');
$code = $_POST['booking_code'] ?? '';
$code = is_string($code) ? trim($code) : '';
$back = $code !== '' && strlen($code) <= 40 ? 'customer/history/detail.php?code=' . rawurlencode($code) : 'customer/history/index.php';
campgoPost($back);
campgoBack($back, function () use ($conn, $code) {
    $end = $_POST['requested_end_date'] ?? '';
    $notes = $_POST['customer_notes'] ?? '';
    if (!is_string($end) || !is_string($notes)) campgoFail('Data perpanjangan tidak valid.');
    campgoRequestExtension($conn, currentUserId(), $code, $end, $notes);
    return 'Pengajuan perpanjangan berhasil dikirim. Tunggu keputusan staff.';
});
