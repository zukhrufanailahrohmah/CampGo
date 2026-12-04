<?php
// =================================
// CAMPGO - DATA PEMBAYARAN (DUMMY, untuk demo UAS)
// Ganti rekening / gambar QRIS cukup di file ini.
// =================================
const PAYMENT_CHANNELS = [
    'bank_bca' => ['label' => 'Transfer BCA', 'method' => 'transfer', 'rekening' => '1234567890', 'atas_nama' => 'CampGo Rental'],
    'bank_bri' => ['label' => 'Transfer BRI', 'method' => 'transfer', 'rekening' => '0987654321', 'atas_nama' => 'CampGo Rental'],
    'qris'     => ['label' => 'QRIS', 'method' => 'transfer', 'gambar' => 'assets/images/qris-demo.png'],
    'cash'     => ['label' => 'Tunai', 'method' => 'cash'],
];

function labelKanal(?string $kanal): string
{
    return PAYMENT_CHANNELS[$kanal ?? '']['label'] ?? '-';
}
