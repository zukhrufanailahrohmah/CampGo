<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/complaint_service.php';

requireRole('customer');
require_post_csrf('customer/aduan/index.php');

try {
    buatAduan($conn, currentUserId(), (string)($_POST['booking_code'] ?? ''), (string)($_POST['subject'] ?? ''), (string)($_POST['message'] ?? ''));
    flash('success', 'Aduan terkirim.');
} catch (BookingException $e) {
    flash('error', $e->getMessage());
    set_old($_POST);
} catch (Throwable $e) {
    error_log('aduan gagal: ' . $e->getMessage());
    flash('error', 'Aduan gagal diproses. Silakan coba lagi.');
}

redirect('customer/aduan/index.php');
