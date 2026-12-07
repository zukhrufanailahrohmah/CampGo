<?php
// Pembayaran denda / perpanjangan oleh customer (Backend 2).
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/booking_service.php';
require_once __DIR__ . '/../../includes/riwayat_functions.php';

requireRole('customer');

$d = detailBooking($conn, trim($_GET['code'] ?? ''), currentUserId());
if (!$d) {
    http_response_code(404);
    die('Booking tidak ditemukan.');
}
$kode = $d['booking']['booking_code'];
$tagihan = array_filter($d['payments'], fn($p) => $p['payment_type'] !== 'full_payment');

$pageTitle = 'Pembayaran Tambahan - CampGo';
$extraCss = ['katalog.css', 'akun.css', 'riwayat.css'];
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<main class="kt-page ak-page rw-page">
    <div class="container kt-body">

        <nav class="kt-crumb" aria-label="Navigasi halaman">
            <a href="<?= h(url('customer/index.php')); ?>">Akun Saya</a>
            <span>/</span>
            <a href="<?= h(url('customer/history/index.php')); ?>">Riwayat Sewa</a>
            <span>/</span>
            <a href="<?= h(url('customer/history/detail.php?code=' . urlencode($kode))); ?>"><?= h($kode); ?></a>
            <span>/</span>
            <strong>Pembayaran tambahan</strong>
        </nav>

        <div class="rw-judul"><h1>Pembayaran tambahan</h1></div>

        <?= flash_render(); ?>
        <?php if (!$tagihan): ?>
            <div class="kt-kosong"><p>Tidak ada denda atau biaya tambahan untuk booking ini.</p></div>
        <?php endif; ?>

        <?php foreach ($tagihan as $p): ?>
            <div class="rw-kartu">
                <div class="rw-kartu-kepala">
                    <h3><?= h(rwJudulPembayaran($p['payment_type'])); ?></h3>
                    <?= badge('payment', $p['payment_status']); ?>
                </div>
                <dl class="rw-kv">
                    <div><dt>Nominal</dt><dd><?= rupiah($p['amount']); ?></dd></div>
                    <div><dt>Metode</dt><dd><?= h(label_status('method', $p['payment_method'])); ?><?php if (!empty($p['payment_channel'])): ?> &middot; <?= h(labelKanal($p['payment_channel'])); ?><?php endif; ?></dd></div>
                </dl>
                <?php if ($p['verification_notes']): ?><div class="rw-catatan rw-catatan-bahaya">Catatan staf: <?= h($p['verification_notes']); ?></div><?php endif; ?>

                <?php if (in_array($p['payment_status'], ['unpaid', 'rejected'], true)): ?>
                    <?php if ($p['payment_method'] === 'cash'): ?>
                        <div class="rw-catatan">Bayar tunai ke staf CampGo.</div>
                    <?php else: ?>
                        <p>Pilih kanal pembayaran, transfer sebesar <strong><?= rupiah($p['amount']); ?></strong>, lalu unggah bukti.</p>
                        <?= rwInstruksiKanal(null); ?>
                        <form action="proses_upload_bukti.php" method="POST" enctype="multipart/form-data">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="payment_id" value="<?= (int)$p['payment_id']; ?>">
                            <input type="hidden" name="booking_code" value="<?= h($kode); ?>">
                            <div class="ak-field"><label for="kanal-<?= (int)$p['payment_id']; ?>">Bayar lewat</label>
                                <select id="kanal-<?= (int)$p['payment_id']; ?>" name="payment_channel" required>
                                    <?php foreach (PAYMENT_CHANNELS as $k => $c): if ($c['method'] === 'transfer'): ?>
                                        <option value="<?= h($k); ?>"><?= h($c['label']); ?></option>
                                    <?php endif; endforeach; ?>
                                </select>
                            </div>
                            <div class="ak-field"><label for="bukti-<?= (int)$p['payment_id']; ?>">Bukti pembayaran (JPG/PNG/WEBP, maksimal 2 MB)</label>
                                <input id="bukti-<?= (int)$p['payment_id']; ?>" type="file" name="proof" accept="image/jpeg,image/png,image/webp" required>
                            </div>
                            <button class="ak-btn" type="submit">Kirim Bukti</button>
                        </form>
                    <?php endif; ?>
                <?php elseif ($p['payment_status'] === 'waiting_verification'): ?>
                    <div class="rw-catatan">Bukti sudah terkirim, menunggu verifikasi staf.</div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="kt-aksi">
            <a class="kt-btn kt-btn-outline" href="<?= h(url('customer/history/detail.php?code=' . urlencode($kode))); ?>">&larr; Kembali ke detail booking</a>
        </div>
    </div>
</main>
<?= rwSkripSalin(); ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
