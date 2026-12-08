<?php
// =================================
// CAMPGO - DATA HALAMAN PROFIL STAFF/ADMIN (Frontend 1 / Naila)
// Hanya MEMBACA data. Semua fungsi diawali "profil".
// =================================

function profilAngka(mysqli $conn, string $sql): int
{
    try {
        $baris = dbFetchOne($conn, $sql);
        return (int)($baris['total'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

// Tugas yang perlu perhatian staf hari ini: [label, jumlah, path]
function profilTugasHariIni(mysqli $conn): array
{
    return [
        ['Pengantaran hari ini', profilAngka($conn, "SELECT COUNT(*) total FROM deliveries WHERE fulfillment_method = 'doorstep_delivery' AND DATE(delivery_schedule) = CURDATE()"), 'staff/deliveries/index.php'],
        ['Penjemputan kembali hari ini', profilAngka($conn, 'SELECT COUNT(*) total FROM deliveries WHERE DATE(return_pickup_schedule) = CURDATE()'), 'staff/deliveries/index.php'],
        ['Pembatalan menunggu', profilAngka($conn, "SELECT COUNT(*) total FROM cancellations WHERE cancellation_status = 'pending'"), 'staff/cancellations/index.php'],
        ['Perpanjangan menunggu', profilAngka($conn, "SELECT COUNT(*) total FROM extensions WHERE extension_status = 'pending'"), 'staff/extensions/index.php'],
        ['Reschedule menunggu', profilAngka($conn, "SELECT COUNT(*) total FROM reschedules WHERE reschedule_status = 'pending'"), 'staff/reschedules/index.php'],
        ['Aduan baru', profilAngka($conn, "SELECT COUNT(*) total FROM complaints WHERE complaint_status = 'open'"), 'staff/complaints/index.php'],
    ];
}

// Istilah teknis log aktivitas -> bahasa Indonesia (yang tidak dikenal tampil apa adanya).
function profilLabelAksi(?string $aksi): string
{
    static $peta = [
        'login' => 'Masuk ke sistem',
        'payment_verified' => 'Memverifikasi pembayaran',
        'payment_rejected' => 'Menolak bukti pembayaran',
        'complaint_responded' => 'Menanggapi aduan',
        'handover_completed' => 'Serah terima barang',
        'return_completed' => 'Pengembalian barang',
        'cancellation_approved' => 'Menyetujui pembatalan',
        'cancellation_rejected' => 'Menolak pembatalan',
        'extension_approved' => 'Menyetujui perpanjangan',
        'extension_rejected' => 'Menolak perpanjangan',
        'reschedule_approved' => 'Menyetujui ubah jadwal',
        'reschedule_rejected' => 'Menolak ubah jadwal',
    ];
    return $peta[$aksi ?? ''] ?? ($aksi ?? '-');
}
