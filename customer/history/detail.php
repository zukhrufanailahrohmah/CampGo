<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/booking_service.php';
require_once __DIR__ . '/../../includes/return_review_service.php';

requireRole('customer');

$d = detailBooking($conn, trim($_GET['code'] ?? ''), currentUserId()); // hanya milik sendiri
if (!$d) {
    http_response_code(404);
    die('Booking tidak ditemukan.');
}
$b = $d['booking'];
$returnReview = campgoReturnReviewData($conn, (int)$b['booking_id']);
$bayar = null;
$tagihanTambahan = [];
$totalTagihan = 0.0;
$totalLunas = 0.0;
foreach ($d['payments'] as $payment) {
    if ($payment['payment_type'] === 'full_payment') {
        $bayar = $bayar ?? $payment;
    } else {
        $tagihanTambahan[] = $payment;
    }
    $totalTagihan += (float)$payment['amount'];
    if ($payment['payment_status'] === 'paid') $totalLunas += (float)$payment['amount'];
}
$bookingAktifUntukBayar = !in_array($b['booking_status'], ['cancelled', 'rejected'], true);
$cancel = $d['cancellation'];
$extensions = $d['extensions'];
$reschedules = dbFetchAll($conn, 'SELECT * FROM reschedules WHERE booking_id=? ORDER BY reschedule_id DESC', 'i', [(int)$b['booking_id']]);
$cancelPending = ($cancel['cancellation_status'] ?? '') === 'pending';
$extPending = in_array('pending', array_column($extensions, 'extension_status'), true);
$resPending = in_array('pending', array_column($reschedules, 'reschedule_status'), true);
$resApproved = in_array('approved', array_column($reschedules, 'reschedule_status'), true);
$today = date('Y-m-d');
$requestLabels = ['pending'=>'Menunggu keputusan', 'approved'=>'Disetujui', 'rejected'=>'Ditolak', 'completed'=>'Selesai'];
$canCancel = !$cancel && in_array($b['booking_status'], ['pending_payment','waiting_verification','confirmed'], true) && !$extPending && !$resPending;
$canExtend = in_array($b['booking_status'], ['confirmed','ongoing'], true) && $b['end_date'] >= $today && !$cancelPending && !$extPending && !$resPending;
$canReschedule = $b['booking_status'] === 'confirmed' && $b['start_date'] > $today && !$cancelPending && !$extPending && !$resPending && !$resApproved;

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

        <?php if ($returnReview): ?>
        <h2 class="rw-h2">Hasil Pemeriksaan Pengembalian</h2>
        <div class="ak-card rw-bayar">
            <?php foreach ($returnReview['items'] as $i): ?>
                <h3><?= h($i['equipment_name']) ?></h3>
                <p>Baik: <?= (int)$i['quantity_good'] ?> unit | Rusak: <?= (int)$i['quantity_damaged'] ?> unit | Hilang: <?= (int)$i['quantity_lost'] ?> unit</p>
                <?php if (campgoReviewHasBreakdown($i)): ?>
                <p>Ganti rugi kerusakan: <?= rupiah((int)$i['quantity_damaged']*(float)$i['damage_unit_cost']) ?></p>
                <p>Ganti rugi kehilangan: <?= rupiah((int)$i['quantity_lost']*(float)$i['replacement_unit_value']) ?></p>
                <?php else: ?><p>Rincian nominal per jenis tidak tercatat pada pemeriksaan lama.</p><?php endif; ?>
                <p>Total ganti rugi barang: <?= rupiah($i['replacement_cost']) ?></p>
            <?php endforeach; ?>
            <hr style="margin:12px 0;opacity:.2">
            <p>Denda keterlambatan (<?= (int)$returnReview['late_days'] ?> hari): <?= rupiah($returnReview['late_fee']) ?></p>
            <p><strong>Total denda dan ganti rugi: <?= rupiah((float)$returnReview['late_fee']+$returnReview['compensation']) ?></strong></p>
        </div>
        <?php endif; ?>
        <h2 class="rw-h2">Pembayaran</h2>
        <?php if ($bayar): ?>
        <div class="ak-card rw-bayar">
            <h3>Pembayaran Sewa Awal</h3>
            <p>Nominal: <strong><?= rupiah($bayar['amount']); ?></strong></p>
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

        <?php foreach ($tagihanTambahan as $p): ?>
        <div class="ak-card rw-bayar">
            <h3><?= h(['extension'=>'Pembayaran Perpanjangan','penalty'=>'Pembayaran Denda dan Ganti Rugi'][$p['payment_type']] ?? 'Pembayaran Tambahan'); ?></h3>
            <p>Nominal: <strong><?= rupiah($p['amount']); ?></strong></p>
            <p>Metode: <strong><?= h(label_status('method', $p['payment_method'])); ?></strong>
                <?php if (!empty($p['payment_channel'])): ?> — <?= h(labelKanal($p['payment_channel'])); ?><?php endif; ?>
                &middot; Status: <?= badge('payment', $p['payment_status']); ?></p>
            <?php if ($p['payment_status'] === 'waiting_verification'): ?>
                <p class="rw-muted">Bukti pembayaran tambahan sudah dikirim, menunggu verifikasi Staff.</p>
            <?php elseif ($p['payment_status'] === 'rejected' && !empty($p['verification_notes'])): ?>
                <p class="flash flash-error">Bukti ditolak: <?= h($p['verification_notes']); ?></p>
            <?php endif; ?>
            <?php if ($bookingAktifUntukBayar && in_array($p['payment_status'], ['unpaid','rejected'], true)): ?>
                <?php if ($p['payment_method'] === 'cash'): ?>
                    <p class="rw-muted">Bayar tunai kepada Staff CampGo untuk dicatat dan diverifikasi.</p>
                <?php else: ?>
                    <a class="ak-btn" href="../booking/bayar_tambahan.php?code=<?= h(urlencode($b['booking_code'])); ?>">Bayar Tambahan / Unggah Bukti</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if ($tagihanTambahan && $bookingAktifUntukBayar): ?>
            <dl class="kt-fakta">
                <div><dt>Total tagihan (termasuk biaya tambahan)</dt><dd><?= rupiah($totalTagihan); ?></dd></div>
                <div><dt>Pembayaran terverifikasi</dt><dd><?= rupiah($totalLunas); ?></dd></div>
                <div><dt>Sisa tagihan</dt><dd><?= rupiah(max(0, $totalTagihan - $totalLunas)); ?></dd></div>
            </dl>
        <?php endif; ?>

        <?php if ($cancel || $extensions || $reschedules || $canCancel || $canExtend || $canReschedule): ?>
        <h2 class="rw-h2">Pengajuan Penyewaan</h2>
        <?php if ($cancel): ?>
            <div class="ak-card rw-bayar">
                <h3>Pembatalan</h3>
                <p>Status pengajuan: <strong><?= h($requestLabels[$cancel['cancellation_status']] ?? $cancel['cancellation_status']) ?></strong></p>
                <p>Alasan: <?= h($cancel['reason']) ?></p>
                <?php if ($cancel['cancellation_status'] === 'approved'): ?>
                    <hr style="margin:12px 0;opacity:.2">
                    <h3>Pengembalian Dana</h3>
                    <p>Nominal refund: <strong><?= rupiah($cancel['refund_amount']) ?></strong></p>
                    <p>Status refund: <strong><?= h(['not_required'=>'Tidak diperlukan','pending'=>'Menunggu pengembalian dana','processing'=>'Sedang diproses','completed'=>'Selesai'][$cancel['refund_status']] ?? $cancel['refund_status']) ?></strong></p>
                    <?php if ($cancel['refund_status'] === 'completed'): ?>
                        <p class="rw-muted">Pengembalian dana telah dikonfirmasi oleh Staff.</p>
                        <?php if (!empty($cancel['refund_notes'])): ?><p>Catatan pengembalian dana: <?= h($cancel['refund_notes']) ?></p><?php endif; ?>
                    <?php elseif ($cancel['refund_status'] === 'not_required'): ?>
                        <p class="rw-muted">Tidak ada pengembalian dana berdasarkan ketentuan refund dan pembayaran terverifikasi.</p>
                    <?php elseif (in_array($cancel['refund_status'], ['pending','processing'], true)): ?>
                        <p class="rw-muted">Pengembalian dana menunggu penyelesaian oleh Staff.</p>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if (!empty($cancel['staff_notes'])): ?><p>Catatan Staff: <?= h($cancel['staff_notes']) ?></p><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php foreach ($extensions as $r): ?>
            <div class="ak-card rw-bayar">
                <strong>Perpanjangan: <?= h($requestLabels[$r['extension_status']] ?? $r['extension_status']) ?></strong>
                <p><?= $r['extension_status'] === 'approved' ? 'Tanggal selesai baru' : 'Tanggal selesai yang diajukan' ?>: <?= tgl($r['requested_end_date']) ?></p>
                <?php if ($r['extension_status'] === 'rejected'): ?>
                    <p>Tidak ada biaya tambahan untuk pengajuan ini.</p>
                <?php else: ?>
                    <p><?= $r['extension_status'] === 'approved' ? 'Biaya tambahan' : 'Estimasi biaya tambahan' ?>: <?= rupiah($r['additional_cost']) ?></p>
                <?php endif; ?>
                <?php if (!empty($r['staff_notes'])): ?><p>Catatan staff: <?= h($r['staff_notes']) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php foreach ($reschedules as $r): ?>
            <div class="ak-card rw-bayar">
                <strong>Reschedule: <?= h($requestLabels[$r['reschedule_status']] ?? $r['reschedule_status']) ?></strong>
                <p>Jadwal sebelum pengajuan: <?= tgl($r['old_start_date']) ?> s/d <?= tgl($r['old_end_date']) ?></p>
                <p><?= $r['reschedule_status'] === 'approved' ? 'Jadwal baru disetujui' : 'Jadwal yang diajukan' ?>: <?= tgl($r['new_start_date']) ?> s/d <?= tgl($r['new_end_date']) ?></p>
                <?php if ($r['reschedule_status'] === 'rejected'): ?><p>Jadwal penyewaan tidak berubah karena pengajuan ini ditolak.</p><?php elseif ($r['reschedule_status'] === 'pending'): ?><p>Jadwal baru berlaku setelah pengajuan disetujui Staff/Admin.</p><?php endif; ?>
                <?php if (!empty($r['customer_reason'])): ?><p>Alasan: <?= h($r['customer_reason']) ?></p><?php endif; ?>
                <?php if (!empty($r['staff_notes'])): ?><p>Catatan staff: <?= h($r['staff_notes']) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if ($canCancel || $canExtend || $canReschedule): ?>
        <div class="kt-aksi" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px">
            <?php if ($canExtend): ?>
            <button type="button" class="ak-btn" data-request="extend" aria-expanded="false" aria-controls="request-extend">Perpanjangan</button>
            <?php endif; ?>
            <?php if ($canCancel): ?>
            <button type="button" class="ak-btn" data-request="cancel" aria-expanded="false" aria-controls="request-cancel">Pembatalan</button>
            <?php endif; ?>
            <?php if ($canReschedule): ?>
            <button type="button" class="ak-btn" data-request="reschedule" aria-expanded="false" aria-controls="request-reschedule">Reschedule</button>
            <?php endif; ?>
        </div>
        <?php if ($canCancel): ?>
        <div id="request-cancel" class="ak-card rw-bayar" hidden>
            <h3>Ajukan Pembatalan</h3>
            <p class="rw-muted">Pengajuan akan diproses setelah disetujui Staff/Admin.</p>
            <?php if ($canCancel): ?>
                <p class="rw-muted">Refund dihitung berdasarkan tanggal pengajuan dan pembayaran yang telah diverifikasi.</p>
                <form method="post" action="../booking/proses_pembatalan.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_code" value="<?= h($b['booking_code']) ?>">
                    <div class="ak-field"><label for="cancel-reason">Alasan pembatalan</label><textarea id="cancel-reason" name="reason" maxlength="1000" required></textarea></div>
                    <button class="ak-btn" type="submit">Kirim Pengajuan Pembatalan</button>
                </form>
            <?php else: ?><p class="rw-muted">Pembatalan tidak tersedia untuk kondisi booking atau pengajuan saat ini.</p><?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if ($canExtend): ?>
        <div id="request-extend" class="ak-card rw-bayar" hidden>
            <h3>Ajukan Perpanjangan</h3>
            <p class="rw-muted">Pengajuan akan diproses setelah disetujui Staff/Admin.</p>
            <?php if ($canExtend): ?>
                <form method="post" action="../booking/proses_perpanjangan.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_code" value="<?= h($b['booking_code']) ?>">
                    <div class="ak-field"><label for="extend-end">Tanggal selesai baru</label><input id="extend-end" type="date" name="requested_end_date" min="<?= h(date('Y-m-d', strtotime($b['end_date'].' +1 day'))) ?>" required></div>
                    <div class="ak-field"><label for="extend-notes">Catatan (opsional)</label><textarea id="extend-notes" name="customer_notes" maxlength="1000"></textarea></div>
                    <button class="ak-btn" type="submit">Kirim Pengajuan Perpanjangan</button>
                </form>
            <?php else: ?><p class="rw-muted"><?= h(in_array($b['booking_status'], ['pending_payment','waiting_verification'], true) ? 'Perpanjangan tersedia setelah booking dikonfirmasi Staff.' : 'Perpanjangan tidak tersedia untuk kondisi booking atau pengajuan saat ini.') ?></p><?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if ($canReschedule): ?>
        <div id="request-reschedule" class="ak-card rw-bayar" hidden>
            <h3>Ajukan Reschedule</h3>
            <p class="rw-muted">Pengajuan akan diproses setelah disetujui Staff/Admin.</p>
            <?php if ($canReschedule): ?>
                <p class="rw-muted">Durasi sewa harus tetap sama (<?= (int)hitungHariSewa($b['start_date'], $b['end_date']) ?> hari).</p>
                <form method="post" action="../booking/proses_reschedule.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_code" value="<?= h($b['booking_code']) ?>">
                    <div class="ak-field"><label for="res-start">Tanggal mulai baru</label><input id="res-start" type="date" name="new_start_date" min="<?= h($today) ?>" required></div>
                    <div class="ak-field"><label for="res-end">Tanggal selesai baru</label><input id="res-end" type="date" name="new_end_date" min="<?= h($today) ?>" required></div>
                    <div class="ak-field"><label for="res-reason">Alasan (opsional)</label><textarea id="res-reason" name="customer_reason" maxlength="1000"></textarea></div>
                    <button class="ak-btn" type="submit">Kirim Pengajuan Reschedule</button>
                </form>
            <?php else: ?><p class="rw-muted"><?= h(in_array($b['booking_status'], ['pending_payment','waiting_verification'], true) ? 'Reschedule tersedia setelah booking dikonfirmasi Staff.' : 'Reschedule tidak tersedia untuk kondisi booking, jadwal, atau pengajuan saat ini.') ?></p><?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        <script>
        (() => {
            const buttons = document.querySelectorAll('[data-request]');
            buttons.forEach(button => button.addEventListener('click', () => {
                const open = button.getAttribute('aria-expanded') !== 'true';
                buttons.forEach(item => {
                    const active = item === button && open;
                    item.setAttribute('aria-expanded', String(active));
                    document.getElementById(item.getAttribute('aria-controls')).hidden = !active;
                });
            }));
        })();
        </script>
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
