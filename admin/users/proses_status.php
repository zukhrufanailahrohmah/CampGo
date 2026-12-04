<?php
require_once __DIR__ . '/../../includes/auth.php';

requireRole('admin');
require_post_csrf('admin/users/index.php');

$id = (int)($_POST['user_id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$u = dbFetchOne($conn, 'SELECT email FROM users WHERE user_id = ?', 'i', [$id]);

if (!$u || !in_array($aksi, ['blokir', 'aktifkan'], true)) {
    flash('error', 'Permintaan tidak valid.');
} elseif ($id === currentUserId()) {
    flash('error', 'Kamu tidak bisa mengubah status akunmu sendiri.');
} else {
    dbExecute($conn, 'UPDATE users SET account_status = ? WHERE user_id = ?', 'si', [$aksi === 'blokir' ? 'blocked' : 'active', $id]);
    logActivity($conn, currentUserId(), $aksi === 'blokir' ? 'user_blocked' : 'user_activated', 'users', $id, $u['email']);
    flash('success', 'Status akun ' . $u['email'] . ' diperbarui.');
}

redirect('admin/users/index.php');
