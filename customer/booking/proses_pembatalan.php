<?php
require_once __DIR__ . '/../../includes/rental_operations_service.php';

requireRole('customer');
$code = $_POST['booking_code'] ?? '';
$code = is_string($code) ? trim($code) : '';
$back = 'customer/history/index.php';
if ($code !== '' && strlen($code) <= 40) {
    $back = 'customer/history/detail.php?code=' . rawurlencode($code);
}
campgoPost($back);
campgoBack($back, function () use ($conn, $code) {
    $reason = $_POST['reason'] ?? '';
    if (!is_string($reason)) campgoFail('Alasan pembatalan tidak valid.');
    campgoRequestCancellation($conn, currentUserId(), $code, $reason);
    return 'Pengajuan pembatalan berhasil dikirim. Tunggu keputusan staff.';
});
