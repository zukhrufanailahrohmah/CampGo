<?php
// =================================
// CAMPGO - ADUAN CUSTOMER (Backend 2)
// =================================
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/booking_service.php';

const COMPLAINT_STATUSES = ['open' => 'Baru', 'in_progress' => 'Diproses', 'resolved' => 'Selesai'];

function buatAduan(mysqli $conn, int $userId, string $kode, string $judul, string $pesan): int
{
    $judul = trim($judul);
    $pesan = trim($pesan);
    $b = dbFetchOne($conn, 'SELECT booking_id FROM bookings WHERE booking_code = ? AND user_id = ?', 'si', [trim($kode), $userId]);
    if (!$b) {
        throw new BookingException('Booking tidak ditemukan.');
    }
    if (panjangTeks($judul) < 3 || panjangTeks($judul) > 150) {
        throw new BookingException('Judul aduan harus 3-150 karakter.');
    }
    if (panjangTeks($pesan) < 10 || panjangTeks($pesan) > 2000) {
        throw new BookingException('Isi aduan harus 10-2000 karakter.');
    }
    return dbInsert($conn, 'INSERT INTO complaints (booking_id, user_id, subject, message) VALUES (?, ?, ?, ?)',
        'iiss', [$b['booking_id'], $userId, $judul, $pesan]);
}

function tanggapiAduan(mysqli $conn, int $complaintId, int $staffId, string $status, string $tanggapan): void
{
    $tanggapan = trim($tanggapan);
    if (!isset(COMPLAINT_STATUSES[$status])) {
        throw new BookingException('Status aduan tidak valid.');
    }
    if ($tanggapan === '' || panjangTeks($tanggapan) > 2000) {
        throw new BookingException('Tanggapan wajib diisi (maksimal 2000 karakter).');
    }
    if (!dbFetchOne($conn, 'SELECT complaint_id FROM complaints WHERE complaint_id = ?', 'i', [$complaintId])) {
        throw new BookingException('Aduan tidak ditemukan.');
    }
    dbExecute($conn, 'UPDATE complaints SET complaint_status = ?, staff_response = ?, handled_by = ?, handled_at = NOW()
                      WHERE complaint_id = ?', 'ssii', [$status, $tanggapan, $staffId, $complaintId]);
    logActivity($conn, $staffId, 'complaint_responded', 'complaints', $complaintId, $status);
}

// $userId diisi = hanya aduan milik customer itu; null = semua (staff/admin)
function daftarAduan(mysqli $conn, ?int $userId = null): array
{
    $sql = 'SELECT c.*, b.booking_code, u.full_name FROM complaints c
            JOIN bookings b ON b.booking_id = c.booking_id JOIN users u ON u.user_id = c.user_id';
    $urut = ' ORDER BY c.complaint_id DESC LIMIT 200';
    return $userId === null
        ? dbFetchAll($conn, $sql . $urut)
        : dbFetchAll($conn, $sql . ' WHERE c.user_id = ?' . $urut, 'i', [$userId]);
}
