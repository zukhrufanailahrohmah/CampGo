<?php
// Pembayaran denda / perpanjangan oleh customer (Backend 2).
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/booking_service.php';

requireRole('customer');

$d = detailBooking($conn, trim($_GET['code'] ?? ''), currentUserId());
if (!$d) {
    http_response_code(404);
    die('Booking tidak ditemukan.');
}
$kode = $d['booking']['booking_code'];
$tagihan = array_filter($d['payments'], fn($p) => $p['payment_type'] !== 'full_payment');

$pageTitle = 'Pembayaran Tambahan - CampGo';
$extraCss = ['app-pages.css'];
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<main class="page-wrap">
    <h1>Pembayaran Tambahan <?= h($kode); ?></h1>
    <?= flash_render(); ?>
    <?php if (!$tagihan): ?><p class="muted">Tidak ada denda atau biaya tambahan.</p><?php endif; ?>

    <?php foreach ($tagihan as $p): ?>
        <div class="card">
            <p><strong><?= $p['payment_type'] === 'penalty' ? 'Denda' : 'Perpanjangan'; ?>: <?= rupiah($p['amount']); ?></strong>
                <?= badge('payment', $p['payment_status']); ?></p>
            <?php if ($p['verification_notes']): ?><p class="muted">Catatan staff: <?= h($p['verification_notes']); ?></p><?php endif; ?>

            <?php if (in_array($p['payment_status'], ['unpaid', 'rejected'], true)): ?>
                <?php if ($p['payment_method'] === 'cash'): ?>
                    <p>Bayar tunai ke staff CampGo.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach (PAYMENT_CHANNELS as $c): if (isset($c['rekening'])): ?>
                            <li><?= h($c['label'] . ': ' . $c['rekening'] . ' a.n. ' . $c['atas_nama']); ?></li>
                        <?php endif; endforeach; ?>
                    </ul>
                    <?php if (is_file(__DIR__ . '/../../' . PAYMENT_CHANNELS['qris']['gambar'])): ?>
                        <img src="<?= h(url(PAYMENT_CHANNELS['qris']['gambar'])); ?>" alt="QRIS demo" width="200">
                    <?php endif; ?>
                    <form action="proses_upload_bukti.php" method="POST" enctype="multipart/form-data">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="payment_id" value="<?= (int)$p['payment_id']; ?>">
                        <input type="hidden" name="booking_code" value="<?= h($kode); ?>">
                        <div class="form-row"><label>Bayar lewat</label>
                            <select name="payment_channel" required>
                                <?php foreach (PAYMENT_CHANNELS as $k => $c): if ($c['method'] === 'transfer'): ?>
                                    <option value="<?= h($k); ?>"><?= h($c['label']); ?></option>
                                <?php endif; endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row"><label>Bukti (JPG/PNG/WEBP, maks 2 MB)</label>
                            <input type="file" name="proof" accept="image/jpeg,image/png,image/webp" required>
                        </div>
                        <button class="btn" type="submit">Kirim bukti</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <p><a href="<?= h(url('customer/history/detail.php?code=' . urlencode($kode))); ?>">&larr; Kembali ke detail booking</a></p>
</main>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
