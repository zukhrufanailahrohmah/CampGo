<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/booking_service.php';

requireRole('staff');

$d = detailBooking($conn, trim($_GET['code'] ?? ''));
if (!$d) {
    http_response_code(404);
    die('Booking tidak ditemukan.');
}
$b = $d['booking'];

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

    <h2>Verifikasi pembayaran</h2>
    <?php if (!$d['payments']): ?><div class="card pn-empty">Belum ada data pembayaran.</div><?php endif; ?>
    <?php foreach ($d['payments'] as $p): ?>
        <div class="card">
            <dl class="pn-facts"><div><dt>Jenis pembayaran</dt><dd><?= h(['full_payment'=>'Pembayaran sewa','extension'=>'Perpanjangan','fine'=>'Denda'][$p['payment_type']] ?? $p['payment_type']) ?></dd></div><div><dt>Metode / kanal</dt><dd><?= h(label_status('method',$p['payment_method'])) ?> / <?= h(labelKanal($p['payment_channel'] ?? null)) ?></dd></div><div><dt>Nominal</dt><dd><?= rupiah($p['amount']) ?></dd></div><div><dt>Status bayar</dt><dd><?= badge('payment',$p['payment_status']) ?></dd></div></dl>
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
