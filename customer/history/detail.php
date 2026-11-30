<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/booking_service.php';

requireRole('customer');

$d = detailBooking($conn, trim($_GET['code'] ?? ''), currentUserId()); // hanya milik sendiri
if (!$d) {
    http_response_code(404);
    die('Booking tidak ditemukan.');
}
$b = $d['booking'];
$bayar = $d['payments'][0] ?? null; // pembayaran awal

$pageTitle = 'Detail Booking ' . $b['booking_code'];
$extraCss = ['katalog.css', 'akun.css', 'riwayat.css'];
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<main class="kt-page ak-page rw-page">
    <div class="container kt-body">

        <nav class="kt-crumb" aria-label="Navigasi halaman">
            <a href="../index.php">Akun Saya</a>
            <span>/</span>
            <a href="index.php">Riwayat Sewa</a>
            <span>/</span>
            <strong><?= h($b['booking_code']); ?></strong>
        </nav>

        <div class="rw-judul">
            <h1>Booking <?= h($b['booking_code']); ?></h1>
            <?= badge('booking', $b['booking_status']); ?>
        </div>

        <?= flash_render(); ?>

        <dl class="kt-fakta">
            <div><dt>Status booking</dt><dd><?= badge('booking', $b['booking_status']); ?></dd></div>
            <div><dt>Periode sewa</dt><dd><?= tgl($b['start_date']); ?> s/d <?= tgl($b['end_date']); ?></dd></div>
            <div><dt>Pengambilan</dt><dd><?= h(label_status('pickup', $b['pickup_method'])); ?></dd></div>
            <?php if ($b['delivery_address']): ?>
                <div><dt>Alamat antar</dt><dd><?= h($b['delivery_address']); ?></dd></div>
            <?php endif; ?>
            <?php if ($d['delivery'] && $d['delivery']['delivery_schedule']): ?>
                <div><dt>Jadwal</dt><dd><?= h($d['delivery']['delivery_schedule']); ?></dd></div>
            <?php endif; ?>
        </dl>

        <h2 class="rw-h2">Rincian</h2>
        <div class="rw-scroll"><table class="rw-tbl">
            <tr><th>Item</th><th class="rw-num">Jumlah</th><th class="rw-num">Harga/hari</th><th class="rw-num">Hari</th><th class="rw-num">Subtotal</th></tr>
            <?php foreach ($d['paket'] as $p): ?>
            <tr><td><strong>Paket: <?= h($p['package_name']); ?></strong>
                <?php foreach ($d['isi_paket'] as $ip) { if ($ip['booking_package_id'] == $p['booking_package_id']) {
                    echo '<br><span class="rw-muted">- ' . h($ip['equipment_name']) . ' x' . (int)$ip['quantity'] . '</span>'; } } ?></td>
                <td class="rw-num"><?= (int)$p['quantity']; ?></td><td class="rw-num"><?= rupiah($p['unit_price']); ?></td>
                <td class="rw-num"><?= (int)$p['rental_days']; ?></td><td class="rw-num"><?= rupiah($p['subtotal']); ?></td></tr>
            <?php endforeach; ?>
            <?php foreach ($d['barang_satuan'] as $it): ?>
            <tr><td><?= h($it['equipment_name']); ?></td><td class="rw-num"><?= (int)$it['quantity']; ?></td>
                <td class="rw-num"><?= rupiah($it['unit_price']); ?></td><td class="rw-num"><?= (int)$it['rental_days']; ?></td><td class="rw-num"><?= rupiah($it['subtotal']); ?></td></tr>
            <?php endforeach; ?>
            <tr class="rw-sum"><td colspan="4" class="rw-num">Biaya antar</td><td class="rw-num"><?= rupiah($b['delivery_fee']); ?></td></tr>
            <tr class="rw-sum rw-total-row"><td colspan="4" class="rw-num"><strong>Total</strong></td><td class="rw-num"><strong><?= rupiah($b['total_amount']); ?></strong></td></tr>
        </table></div>

        <h2 class="rw-h2">Pembayaran</h2>
        <?php if ($bayar): ?>
        <div class="ak-card rw-bayar">
            <p>Metode: <strong><?= h(label_status('method', $bayar['payment_method'])); ?></strong> &middot; Status: <?= badge('payment', $bayar['payment_status']); ?></p>
            <?php if ($bayar['payment_status'] === 'rejected' && $bayar['verification_notes']): ?>
                <div class="flash flash-error">Bukti ditolak: <?= h($bayar['verification_notes']); ?></div><?php endif; ?>

            <?php if ($bayar['payment_method'] === 'transfer' && $b['booking_status'] === 'pending_payment'): ?>
                <p class="rw-muted">Transfer sebesar <?= rupiah($bayar['amount']); ?> lalu unggah bukti (JPG/PNG/WEBP, maks. 2 MB).
                   Nomor rekening toko belum ditentukan kelompok.</p>
                <form action="../booking/proses_upload_bukti.php" method="POST" enctype="multipart/form-data">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="payment_id" value="<?= (int)$bayar['payment_id']; ?>">
                    <input type="hidden" name="booking_code" value="<?= h($b['booking_code']); ?>">
                    <div class="ak-field"><input type="file" name="proof" accept="image/jpeg,image/png,image/webp" required></div>
                    <button class="ak-btn" type="submit">Unggah Bukti</button>
                </form>
            <?php elseif ($bayar['payment_method'] === 'cash' && $bayar['payment_status'] === 'unpaid' && $b['booking_status'] === 'waiting_verification'): ?>
                <p class="rw-muted">Bayar tunai sesuai prosedur pengambilan barang. Staff akan mencatat penerimaan uang.</p>
            <?php elseif ($bayar['payment_status'] === 'waiting_verification'): ?>
                <p class="rw-muted">Bukti sudah terkirim, menunggu verifikasi Staff.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="kt-aksi">
            <?php if (in_array($b['booking_status'], ['confirmed', 'ongoing'], true)): ?>
                <a class="btn-primary" href="../pass.php?code=<?= urlencode($b['booking_code']); ?>">Lihat Digital Rental Pass</a>
            <?php endif; ?>
            <a class="kt-btn kt-btn-outline" href="index.php">&larr; Kembali ke riwayat</a>
        </div>
    </div>
</main>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
