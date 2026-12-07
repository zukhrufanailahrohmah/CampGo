<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/booking_service.php';
require_once __DIR__ . '/../../includes/return_review_service.php';

requireRole('staff');

$d = detailBooking($conn, trim($_GET['code'] ?? ''));
if (!$d) {
    http_response_code(404);
    die('Booking tidak ditemukan.');
}
$b = $d['booking'];
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole('admin');
    $back = 'staff/transactions/detail.php?code=' . urlencode($b['booking_code']);
    campgoPost($back);
    campgoBack($back, function() use ($conn, $b) {
        if (($_POST['action'] ?? '') !== 'correct_damage' || !is_array($_POST['damage_cost'] ?? null)) campgoFail('Aksi koreksi tidak valid.');
        return campgoCorrectDamage($conn, (int)$b['booking_id'], $_POST['damage_cost'], $_POST['reason'] ?? '');
    });
}
$returnReview = campgoReturnReviewData($conn, (int)$b['booking_id']);
$canCorrect = $isAdmin && campgoReviewPaymentEditable($d['payments']);
$editableItems = $returnReview ? array_filter($returnReview['items'], static fn($i) => (int)$i['quantity_damaged'] > 0 && campgoReviewHasBreakdown($i)) : [];


$panelTitle = 'Detail ' . $b['booking_code'];
$activeMenu = 'transaksi';
$extraCss = ['app-pages.css'];
include __DIR__ . '/../../includes/panel_header.php';
?>
<div class="page-wrap">
    <div class="pn-section-top"><div><p class="pn-eyebrow">Operasional / Detail reservasi</p><h1><?= h($b['booking_code']); ?></h1><p class="pn-lead">Periksa pesanan, rincian barang, dan pembayaran.</p></div><a class="btn btn-light" href="index.php">← Kembali ke transaksi</a></div>
    <?= flash_render(); ?>

    <section class="card"><h2>Informasi reservasi</h2>
    <dl class="pn-facts">
      <div><dt>Status booking</dt><dd><?= badge('booking',$b['booking_status']) ?></dd></div>
      <div><dt>Nama pelanggan</dt><dd><?= h($b['customer_name']) ?></dd></div>
      <div><dt>Dibuat pada</dt><dd><?= h($b['created_at']) ?></dd></div>
      <div><dt>Telepon</dt><dd><?= h($b['customer_phone']) ?></dd></div>
      <div><dt>Email</dt><dd><?= h($b['user_email']) ?></dd></div>
      <div><dt>Periode sewa</dt><dd><?= tgl($b['start_date']) ?> – <?= tgl($b['end_date']) ?></dd></div>
      <div><dt>Pengambilan</dt><dd><?= h(label_status('pickup',$b['pickup_method'])) ?></dd></div>
      <div><dt>Total booking</dt><dd><?= rupiah($b['total_amount']) ?></dd></div>
      <?php if ($b['delivery_address']): ?><div class="pn-wide"><dt>Alamat antar</dt><dd><?= h($b['delivery_address']) ?></dd></div><?php endif; ?>
      <?php if ($b['customer_notes']): ?><div class="pn-wide"><dt>Catatan pelanggan</dt><dd><?= h($b['customer_notes']) ?></dd></div><?php endif; ?>
    </dl></section>

    <h2>Rincian perlengkapan</h2>
    <div class="table-scroll">
        <table class="tbl">
            <tr>
                <th>Item</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
            </tr>
            <?php foreach ($d['paket'] as $p): ?>
                <tr>
                    <td><strong>Paket: <?= h($p['package_name']); ?></strong>
                        <?php foreach ($d['isi_paket'] as $ip) {
                            if ($ip['booking_package_id'] == $p['booking_package_id']) {
                                echo '<br><span class="muted">- ' . h($ip['equipment_name']) . ' x' . (int)$ip['quantity'] . '</span>';
                            }
                        } ?></td>
                    <td><?= (int)$p['quantity']; ?></td>
                    <td><?= rupiah($p['subtotal']); ?></td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($d['barang_satuan'] as $it): ?>
                <tr>
                    <td><?= h($it['equipment_name']); ?></td>
                    <td><?= (int)$it['quantity']; ?></td>
                    <td><?= rupiah($it['subtotal']); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="2" style="text-align:right"><strong>Total (termasuk antar <?= rupiah($b['delivery_fee']); ?>)</strong></td>
                <td><strong><?= rupiah($b['total_amount']); ?></strong></td>
            </tr>
        </table>
    </div>

    <?php if ($returnReview): ?>
    <section class="card"><h2><?= $isAdmin ? 'Peninjauan Denda dan Ganti Rugi' : 'Hasil Pemeriksaan Pengembalian' ?></h2>
      <p>Catatan pemeriksaan Staff: <?= h($returnReview['inspection_notes'] ?: '-') ?></p>
      <div class="table-scroll"><table class="tbl pn-review-table"><thead><tr><th>Barang</th><th>Baik</th><th>Rusak</th><th>Hilang</th><th>Nilai penggantian/unit</th><th>Ganti rugi kerusakan</th><th>Ganti rugi kehilangan</th><th>Total</th></tr></thead><tbody>
      <?php foreach ($returnReview['items'] as $i): $known=campgoReviewHasBreakdown($i); ?>
      <tr><td><?= h($i['equipment_name']) ?><br><small><?= h($i['damage_description'] ?? '') ?></small></td><td><?= (int)$i['quantity_good'] ?></td><td><?= (int)$i['quantity_damaged'] ?></td><td><?= (int)$i['quantity_lost'] ?></td>
      <td><?= $known ? rupiah($i['replacement_unit_value']) : 'Tidak tercatat' ?></td><td><?= $known ? rupiah((int)$i['quantity_damaged']*(float)$i['damage_unit_cost']) : 'Tidak tercatat' ?></td><td><?= $known ? rupiah((int)$i['quantity_lost']*(float)$i['replacement_unit_value']) : 'Tidak tercatat' ?></td><td><?= rupiah($i['replacement_cost']) ?></td></tr>
      <?php endforeach; ?></tbody></table></div>
      <div class="pn-stats">
        <div class="pn-stat"><span>Denda keterlambatan</span><strong><?= rupiah($returnReview['late_fee']) ?></strong><small><?= (int)$returnReview['late_days'] ?> hari terlambat</small></div>
        <div class="pn-stat"><span>Total ganti rugi barang</span><strong><?= rupiah($returnReview['compensation']) ?></strong></div>
        <div class="pn-stat"><span>Total denda dan ganti rugi</span><strong><?= rupiah((float)$returnReview['late_fee']+$returnReview['compensation']) ?></strong><small>Nominal hasil pemeriksaan</small></div>
      </div>
      <?php if ($isAdmin && $canCorrect && $editableItems): ?>
      <form method="post" class="pn-operation-form pn-form-section" action="?code=<?= h(urlencode($b['booking_code'])) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="correct_damage">
        <h3>Koreksi nominal kerusakan</h3><p class="pn-notice">Koreksi hanya untuk tagihan yang belum dibayar dan belum memiliki bukti pembayaran. Nilai kehilangan, jumlah barang, stok, dan denda keterlambatan tidak berubah.</p>
        <?php foreach ($editableItems as $i): ?><div class="pn-item-card"><h3><?= h($i['equipment_name']) ?></h3><p class="muted">Rusak: <?= (int)$i['quantity_damaged'] ?> unit &middot; batas per unit: <?= rupiah($i['replacement_unit_value']) ?></p><div class="form-row"><label for="review-cost-<?= (int)$i['return_detail_id'] ?>">Ganti rugi kerusakan per unit (Rp)</label><input id="review-cost-<?= (int)$i['return_detail_id'] ?>" type="number" name="damage_cost[<?= (int)$i['return_detail_id'] ?>]" min="0" max="<?= h($i['replacement_unit_value']) ?>" step="0.01" required value="<?= h($i['damage_unit_cost']) ?>"></div></div><?php endforeach; ?>
        <div class="form-row"><label>Alasan koreksi (wajib)</label><textarea name="reason" maxlength="1000" required></textarea></div>
        <div class="pn-actions"><button class="btn" type="submit">Simpan koreksi ganti rugi</button></div>
      </form>
      <?php elseif ($isAdmin): ?><p class="pn-notice">Koreksi tidak tersedia: rincian historis tidak lengkap, tidak ada kerusakan yang dapat dikoreksi, atau tagihan tidak lagi dapat diubah.</p><?php endif; ?>
    </section>
    <?php endif; ?>
    <h2>Verifikasi pembayaran</h2>
    <?php if (!$d['payments']): ?><div class="card pn-empty">Belum ada data pembayaran.</div><?php endif; ?>
    <?php foreach ($d['payments'] as $p): ?>
        <div class="card">
            <dl class="pn-facts"><div><dt>Jenis pembayaran</dt><dd><?= h(['full_payment'=>'Pembayaran sewa','extension'=>'Perpanjangan','fine'=>'Denda','penalty'=>'Denda dan ganti rugi'][$p['payment_type']] ?? $p['payment_type']) ?></dd></div><div><dt>Metode / kanal</dt><dd><?= h(label_status('method',$p['payment_method'])) ?> / <?= h(labelKanal($p['payment_channel'] ?? null)) ?></dd></div><div><dt>Nominal</dt><dd><?= rupiah($p['amount']) ?></dd></div><div><dt>Status bayar</dt><dd><?= badge('payment',$p['payment_status']) ?></dd></div></dl>
            <?php if ($p['proof_image']): ?>
                <p><a href="bukti.php?payment_id=<?= (int)$p['payment_id']; ?>" target="_blank" rel="noopener">Lihat bukti transfer</a></p>
            <?php endif; ?>
            <?php if ($p['verification_notes']): ?><p class="muted">Catatan verifikasi: <?= h($p['verification_notes']); ?></p><?php endif; ?>

            <?php if (
                in_array($p['payment_status'], ['unpaid', 'waiting_verification'], true)
                && ($p['payment_type'] === 'full_payment'
                    ? in_array($b['booking_status'], ['pending_payment', 'waiting_verification'], true)
                    : !in_array($b['booking_status'], ['cancelled', 'rejected'], true))
            ): ?>
                <form action="proses_verifikasi.php" method="POST">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="payment_id" value="<?= (int)$p['payment_id']; ?>">
                    <input type="hidden" name="booking_code" value="<?= h($b['booking_code']); ?>">
                    <div class="form-row"><label>Catatan (wajib kalau menolak)</label>
                        <input type="text" name="catatan" maxlength="300">
                    </div>
                    <?php if ($p['payment_method'] === 'cash' || $p['payment_status'] === 'waiting_verification'): ?>
                        <button class="btn" name="aksi" value="setuju" type="submit">
                            <?= $p['payment_method'] === 'cash' ? 'Catat tunai diterima' : 'Setujui pembayaran'; ?></button>
                    <?php endif; ?>
                    <?php if ($p['payment_method'] === 'transfer' && $p['payment_status'] === 'waiting_verification'): ?>
                        <button class="btn btn-danger" name="aksi" value="tolak" type="submit">Tolak bukti</button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <p><a class="btn btn-light" href="index.php">&larr; Kembali ke daftar</a></p>
</div>
<?php include __DIR__ . '/../../includes/panel_footer.php'; ?>
