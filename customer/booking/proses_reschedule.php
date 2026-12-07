<?php
require_once __DIR__ . '/../../includes/rental_operations_service.php';
requireRole('customer');
$code = $_POST['booking_code'] ?? '';
$code = is_string($code) ? trim($code) : '';
$back = $code !== '' && strlen($code) <= 40 ? 'customer/history/detail.php?code=' . rawurlencode($code) : 'customer/history/index.php';
campgoPost($back);
campgoBack($back, function () use ($conn, $code) {
    $start = $_POST['new_start_date'] ?? '';
    $end = $_POST['new_end_date'] ?? '';
    $reason = $_POST['customer_reason'] ?? '';
    if (!is_string($start) || !is_string($end) || !is_string($reason)) campgoFail('Data reschedule tidak valid.');
    campgoRequestReschedule($conn, currentUserId(), $code, $start, $end, $reason);
    return 'Pengajuan reschedule berhasil dikirim. Tunggu keputusan staff.';
});
