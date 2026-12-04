<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/complaint_service.php';

requireRole('staff');
require_post_csrf('staff/complaints/index.php');

try {
    tanggapiAduan($conn, (int)($_POST['complaint_id'] ?? 0), currentUserId(), (string)($_POST['status'] ?? ''), (string)($_POST['tanggapan'] ?? ''));
    flash('success', 'Tanggapan tersimpan.');
} catch (BookingException $e) {
    flash('error', $e->getMessage());
    set_old($_POST);
} catch (Throwable $e) {
    error_log('aduan gagal: ' . $e->getMessage());
    flash('error', 'Aduan gagal diproses. Silakan coba lagi.');
}

redirect('staff/complaints/index.php');
