<?php
// =================================
// CAMPGO - FUNGSI BANTU TAMPILAN RIWAYAT (Frontend 1 / Naila)
// Hanya tampilan. Data tetap dari booking_service.php (Backend 2 / Mba Irul).
// =================================

// Label kecil status pengajuan (pembatalan / perpanjangan). Kosong kalau belum ada pengajuan.
function rwPengajuan(string $nama, ?string $nilai): string
{
    if ($nilai === null || $nilai === '') {
        return '';
    }
    static $label = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'completed' => 'Selesai'];
    return '<span class="rw-chip">' . h($nama) . ': <span class="badge badge-' . h($nilai) . '">'
        . h($label[$nilai] ?? $nilai) . '</span></span>';
}
