<?php
// =================================
// CAMPGO - FUNGSI BANTU TAMPILAN RIWAYAT (Frontend 1 / Naila)
// Hanya tampilan. Data tetap dari booking_service.php (Backend 2 / Mba Irul).
// =================================

require_once __DIR__ . '/kontak_functions.php';
require_once __DIR__ . '/tampilan_functions.php';
require_once __DIR__ . '/../config/payment.php';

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

// Kartu "Butuh bantuan?" dengan tautan WhatsApp toko (dari tabel contacts).
// Kosong bila kontak WhatsApp belum diisi. Pesan otomatis memuat kode booking.
function rwKartuBantuan(mysqli $conn, string $kodeBooking): string
{
    $wa = kontakWhatsApp($conn);
    if (!$wa) {
        return '';
    }
    $tautan = $wa . '?text=' . rawurlencode('Halo CampGo, saya ingin bertanya tentang booking ' . $kodeBooking . '.');
    ob_start(); ?>
    <div class="rw-bantuan rw-no-print">
        <div>
            <strong>Butuh bantuan?</strong>
            <p>Staf terlambat atau ada kendala saat pengantaran atau pengambilan barang? Hubungi CampGo lewat WhatsApp.</p>
        </div>
        <a class="kt-btn" href="<?= h($tautan) ?>" target="_blank" rel="noopener">Hubungi via WhatsApp</a>
    </div>
    <?php
    return ob_get_clean();
}

// Badge status pengajuan (pembatalan / perpanjangan / ubah jadwal) dengan istilah Indonesia.
function rwBadgePengajuan(?string $nilai): string
{
    static $label = ['pending' => 'Menunggu keputusan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'completed' => 'Selesai'];
    return '<span class="badge badge-' . h($nilai ?? '') . '">' . h($label[$nilai ?? ''] ?? ($nilai ?? '-')) . '</span>';
}

// Judul kartu pembayaran menurut jenisnya (full_payment / extension / penalty).
function rwJudulPembayaran(?string $jenis): string
{
    return ['full_payment' => 'Pembayaran sewa', 'extension' => 'Biaya perpanjangan', 'penalty' => 'Denda dan ganti rugi'][$jenis ?? ''] ?? 'Pembayaran tambahan';
}

// Instruksi transfer: rekening dan/atau QRIS dari config/payment.php.
// $kanal diisi = hanya kanal itu; kosong = semua kanal transfer. Dipakai pembayaran awal dan tambahan.
function rwInstruksiKanal(?string $kanal = null): string
{
    $pilih = [];
    if ($kanal && isset(PAYMENT_CHANNELS[$kanal]) && (PAYMENT_CHANNELS[$kanal]['method'] ?? '') === 'transfer') {
        $pilih[$kanal] = PAYMENT_CHANNELS[$kanal];
    } else {
        foreach (PAYMENT_CHANNELS as $k => $c) {
            if (($c['method'] ?? '') === 'transfer') {
                $pilih[$k] = $c;
            }
        }
    }
    if (!$pilih) {
        return '';
    }
    ob_start(); ?>
    <div class="rw-kanal-grid<?= count($pilih) === 1 ? ' rw-kanal-satu' : '' ?>">
        <?php foreach ($pilih as $c): ?>
            <div class="rw-kanal">
                <strong><?= h($c['label']) ?></strong>
                <?php if (isset($c['rekening'])): ?>
                    <span class="rw-rek"><?= h($c['rekening']) ?></span>
                    <small>a.n. <?= h($c['atas_nama'] ?? '-') ?></small>
                    <button type="button" class="rw-salin" data-salin="<?= h($c['rekening']) ?>">Salin nomor</button>
                <?php elseif (!empty($c['gambar'])): ?>
                    <?php if (is_file(__DIR__ . '/../' . $c['gambar'])): ?>
                        <img class="rw-qris" src="<?= h(url($c['gambar'])) ?>" alt="Kode QRIS CampGo (demo)">
                        <small>Kode QRIS demo, tidak untuk pembayaran sungguhan.</small>
                    <?php else: ?>
                        <small>Gambar QRIS belum tersedia.</small>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
    return ob_get_clean();
}

// Skrip kecil tombol "Salin nomor". Dicetak sekali per halaman.
function rwSkripSalin(): string
{
    static $sudah = false;
    if ($sudah) {
        return '';
    }
    $sudah = true;
    return '<script>
document.addEventListener("click", function (e) {
    var b = e.target.closest("[data-salin]");
    if (!b) { return; }
    var teks = b.getAttribute("data-salin");
    var selesai = function () {
        var awal = b.textContent;
        b.textContent = "Tersalin";
        setTimeout(function () { b.textContent = awal; }, 1500);
    };
    if (navigator.clipboard) {
        navigator.clipboard.writeText(teks).then(selesai);
    } else {
        var a = document.createElement("textarea");
        a.value = teks;
        document.body.appendChild(a);
        a.select();
        try { document.execCommand("copy"); selesai(); } catch (x) {}
        document.body.removeChild(a);
    }
});
</script>';
}
