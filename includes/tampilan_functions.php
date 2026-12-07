<?php
// =================================
// CAMPGO - FORMAT TAMPILAN SERAGAM UNTUK HALAMAN CUSTOMER (Frontend 1 / Naila)
// Satu format tanggal dan jam dipakai di semua halaman customer.
// Hanya tampilan: tidak mengubah data di database.
// =================================

// 5 Desember 2026   (atau "5 Des 2026" bila $pendek = true)
function tglIndo($tanggal, bool $pendek = false): string
{
    if (!$tanggal || !($t = strtotime((string)$tanggal))) {
        return '-';
    }
    static $panjang = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                       'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    static $singkat = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
                       'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $nama = $pendek ? $singkat : $panjang;
    return date('j', $t) . ' ' . $nama[(int)date('n', $t)] . ' ' . date('Y', $t);
}

// 14.30 WIB  (kosong bila nilai tidak memuat jam)
function jamIndo($waktu): string
{
    if (!$waktu || !($t = strtotime((string)$waktu)) || !preg_match('/\d{1,2}:\d{2}/', (string)$waktu)) {
        return '';
    }
    return date('H.i', $t) . ' WIB';
}

// 5 Desember 2026, 14.30 WIB  (jam dilewati bila 00:00 atau tidak ada)
function tglJamIndo($waktu, bool $pendek = false): string
{
    $tgl = tglIndo($waktu, $pendek);
    if ($tgl === '-') {
        return '-';
    }
    $jam = jamIndo($waktu);
    return ($jam !== '' && date('H:i', strtotime((string)$waktu)) !== '00:00') ? $tgl . ', ' . $jam : $tgl;
}
