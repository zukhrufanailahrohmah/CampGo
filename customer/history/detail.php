<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/booking_service.php';
require_once __DIR__ . '/../../includes/return_review_service.php';
require_once __DIR__ . '/../../includes/riwayat_functions.php';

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

$refundLabel = ['not_required' => 'Tidak diperlukan', 'pending' => 'Menunggu pengembalian dana', 'processing' => 'Sedang diproses', 'completed' => 'Selesai'];
$adaPengajuan = $cancel || $extensions || $reschedules;
$bisaAjukan = $canCancel || $canExtend || $canReschedule;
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
            <div><dt>Periode sewa</dt><dd><?= tglIndo($b['start_date']); ?> s/d <?= tglIndo($b['end_date']); ?></dd></div>
            <div><dt>Pengambilan</dt><dd><?= h(label_status('pickup', $b['pickup_method'])); ?></dd></div>
            <?php if ($b['delivery_address']): ?>
                <div><dt>Alamat antar</dt><dd><?= h($b['delivery_address']); ?></dd></div>
            <?php endif; ?>
            <?php if ($d['delivery'] && $d['delivery']['delivery_schedule']): ?>
                <div><dt>Jadwal</dt><dd><?= h(tglJamIndo($d['delivery']['delivery_schedule'])); ?></dd></div>
            <?php endif; ?>
        </dl>

        <h2 class="rw-h2">Rincian</h2>
        <div class="rw-scroll"><table class="rw-tbl">
            <tr><th>Item</th><th class="rw-num">Jumlah</th><th class="rw-num">Harga/hari</th><th class="rw-num">Hari</th><th class="rw-num">Subtotal</th></tr>
            <?php foreach ($d['paket'] as $p): ?>
            <tr><td><strong>Paket: <?= h($p['package_name']); ?></strong>
                <?php foreach ($d['isi_paket'] as $ip) { if ($ip['booking_package_id'] == $p['booking_package_id']) {
                    echo '<span class="rw-rincian-kecil">- ' . h($ip['equipment_name']) . ' x' . (int)$ip['quantity'] . '</span>'; } } ?></td>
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
        <h2 class="rw-h2">Hasil pemeriksaan pengembalian</h2>
        <div class="rw-scroll"><table class="rw-tbl">
            <tr><th>Barang</th><th class="rw-num">Baik</th><th class="rw-num">Rusak</th><th class="rw-num">Hilang</th><th class="rw-num">Ganti rugi</th></tr>
            <?php foreach ($returnReview['items'] as $i): ?>
            <tr>
                <td><?= h($i['equipment_name']) ?>
                    <?php if (campgoReviewHasBreakdown($i)): ?>
                        <?php if ((int)$i['quantity_damaged'] > 0): ?><span class="rw-rincian-kecil">Kerusakan: <?= (int)$i['quantity_damaged'] ?> x <?= rupiah($i['damage_unit_cost']) ?> = <?= rupiah((int)$i['quantity_damaged']*(float)$i['damage_unit_cost']) ?></span><?php endif; ?>
                        <?php if ((int)$i['quantity_lost'] > 0): ?><span class="rw-rincian-kecil">Kehilangan: <?= (int)$i['quantity_lost'] ?> x <?= rupiah($i['replacement_unit_value']) ?> = <?= rupiah((int)$i['quantity_lost']*(float)$i['replacement_unit_value']) ?></span><?php endif; ?>
                    <?php else: ?>
                        <span class="rw-rincian-kecil">Rincian nominal per jenis tidak tercatat pada pemeriksaan lama.</span>
                    <?php endif; ?>
                </td>
                <td class="rw-num"><?= (int)$i['quantity_good'] ?></td>
                <td class="rw-num"><?= (int)$i['quantity_damaged'] ?></td>
                <td class="rw-num"><?= (int)$i['quantity_lost'] ?></td>
                <td class="rw-num"><?= rupiah($i['replacement_cost']) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="rw-sum"><td colspan="4" class="rw-num">Denda keterlambatan (<?= (int)$returnReview['late_days'] ?> hari)</td><td class="rw-num"><?= rupiah($returnReview['late_fee']) ?></td></tr>
            <tr class="rw-sum rw-total-row"><td colspan="4" class="rw-num"><strong>Total denda dan ganti rugi</strong></td><td class="rw-num"><strong><?= rupiah((float)$returnReview['late_fee']+$returnReview['compensation']) ?></strong></td></tr>
        </table></div>
        <?php endif; ?>

        <h2 class="rw-h2">Pembayaran</h2>
        <?php if ($bayar): ?>
        <div class="rw-kartu">
            <div class="rw-kartu-kepala">
                <h3><?= h(rwJudulPembayaran($bayar['payment_type'])) ?></h3>
                <?= badge('payment', $bayar['payment_status']); ?>
            </div>
            <dl class="rw-kv">
                <div><dt>Nominal</dt><dd><?= rupiah($bayar['amount']); ?></dd></div>
                <div><dt>Metode</dt><dd><?= h(label_status('method', $bayar['payment_method'])); ?><?php if (!empty($bayar['payment_channel'])): ?> &middot; <?= h(labelKanal($bayar['payment_channel'])); ?><?php endif; ?></dd></div>
            </dl>
            <?php if ($bayar['payment_status'] === 'rejected' && $bayar['verification_notes']): ?>
                <div class="rw-catatan rw-catatan-bahaya">Bukti ditolak: <?= h($bayar['verification_notes']); ?></div>
            <?php endif; ?>

            <?php if ($bayar['payment_method'] === 'transfer' && $b['booking_status'] === 'pending_payment'): ?>
                <p>Transfer sebesar <strong><?= rupiah($bayar['amount']); ?></strong> ke rekening berikut, lalu unggah bukti pembayaran (JPG/PNG/WEBP, maksimal 2 MB).</p>
                <?= rwInstruksiKanal($bayar['payment_channel'] ?? null); ?>
                <form action="../booking/proses_upload_bukti.php" method="POST" enctype="multipart/form-data">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="payment_id" value="<?= (int)$bayar['payment_id']; ?>">
                    <input type="hidden" name="booking_code" value="<?= h($b['booking_code']); ?>">
                    <div class="ak-field"><label for="bukti-awal">Bukti pembayaran</label><input id="bukti-awal" type="file" name="proof" accept="image/jpeg,image/png,image/webp" required></div>
                    <button class="ak-btn" type="submit">Unggah Bukti</button>
                </form>
            <?php elseif ($bayar['payment_method'] === 'cash' && $bayar['payment_status'] === 'unpaid' && $b['booking_status'] === 'waiting_verification'): ?>
                <div class="rw-catatan">Bayar tunai sesuai prosedur pengambilan barang. Staf akan mencatat penerimaan uang.</div>
            <?php elseif ($bayar['payment_status'] === 'waiting_verification'): ?>
                <div class="rw-catatan">Bukti sudah terkirim, menunggu verifikasi staf.</div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php foreach ($tagihanTambahan as $p): ?>
        <div class="rw-kartu">
            <div class="rw-kartu-kepala">
                <h3><?= h(rwJudulPembayaran($p['payment_type'])); ?></h3>
                <?= badge('payment', $p['payment_status']); ?>
            </div>
            <dl class="rw-kv">
                <div><dt>Nominal</dt><dd><?= rupiah($p['amount']); ?></dd></div>
                <div><dt>Metode</dt><dd><?= h(label_status('method', $p['payment_method'])); ?><?php if (!empty($p['payment_channel'])): ?> &middot; <?= h(labelKanal($p['payment_channel'])); ?><?php endif; ?></dd></div>
            </dl>
            <?php if ($p['payment_status'] === 'waiting_verification'): ?>
                <div class="rw-catatan">Bukti pembayaran tambahan sudah dikirim, menunggu verifikasi staf.</div>
            <?php elseif ($p['payment_status'] === 'rejected' && !empty($p['verification_notes'])): ?>
                <div class="rw-catatan rw-catatan-bahaya">Bukti ditolak: <?= h($p['verification_notes']); ?></div>
            <?php endif; ?>
            <?php if ($bookingAktifUntukBayar && in_array($p['payment_status'], ['unpaid','rejected'], true)): ?>
                <?php if ($p['payment_method'] === 'cash'): ?>
                    <div class="rw-catatan">Bayar tunai kepada staf CampGo untuk dicatat dan diverifikasi.</div>
                <?php else: ?>
                    <p style="margin-top:12px"><a class="ak-btn" href="../booking/bayar_tambahan.php?code=<?= h(urlencode($b['booking_code'])); ?>">Bayar dan Unggah Bukti</a></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <?php if ($tagihanTambahan && $bookingAktifUntukBayar): ?>
            <dl class="kt-fakta rw-ringkas-tagihan">
                <div><dt>Total tagihan (termasuk biaya tambahan)</dt><dd><?= rupiah($totalTagihan); ?></dd></div>
                <div><dt>Pembayaran terverifikasi</dt><dd><?= rupiah($totalLunas); ?></dd></div>
                <div><dt>Sisa tagihan</dt><dd><?= rupiah(max(0, $totalTagihan - $totalLunas)); ?></dd></div>
            </dl>
        <?php endif; ?>

        <?php if ($adaPengajuan || $bisaAjukan): ?>
        <h2 class="rw-h2">Pengajuan penyewaan</h2>

        <?php if ($cancel): ?>
            <div class="rw-kartu rw-pengajuan rw-st-<?= h($cancel['cancellation_status']) ?>">
                <div class="rw-kartu-kepala"><h3>Pembatalan</h3><?= rwBadgePengajuan($cancel['cancellation_status']) ?></div>
                <p>Alasan: <?= h($cancel['reason']) ?></p>
                <?php if ($cancel['cancellation_status'] === 'approved'): ?>
                    <dl class="rw-kv">
                        <div><dt>Nominal pengembalian dana</dt><dd><?= rupiah($cancel['refund_amount']) ?></dd></div>
                        <div><dt>Status pengembalian dana</dt><dd><?= h($refundLabel[$cancel['refund_status']] ?? $cancel['refund_status']) ?></dd></div>
                    </dl>
                    <?php if ($cancel['refund_status'] === 'completed'): ?>
                        <div class="rw-catatan rw-catatan-ok">Pengembalian dana telah dikonfirmasi oleh staf.<?php if (!empty($cancel['refund_notes'])): ?> Catatan: <?= h($cancel['refund_notes']) ?><?php endif; ?></div>
                    <?php elseif ($cancel['refund_status'] === 'not_required'): ?>
                        <div class="rw-catatan">Tidak ada pengembalian dana berdasarkan ketentuan refund dan pembayaran terverifikasi.</div>
                    <?php elseif (in_array($cancel['refund_status'], ['pending','processing'], true)): ?>
                        <div class="rw-catatan">Pengembalian dana menunggu penyelesaian oleh staf.</div>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if (!empty($cancel['staff_notes'])): ?><div class="rw-catatan">Catatan staf: <?= h($cancel['staff_notes']) ?></div><?php endif; ?>
            </div>
        <?php endif; ?>

        <?php foreach ($extensions as $r): ?>
            <div class="rw-kartu rw-pengajuan rw-st-<?= h($r['extension_status']) ?>">
                <div class="rw-kartu-kepala"><h3>Perpanjangan</h3><?= rwBadgePengajuan($r['extension_status']) ?></div>
                <dl class="rw-kv">
                    <div><dt><?= $r['extension_status'] === 'approved' ? 'Tanggal selesai baru' : 'Tanggal selesai yang diajukan' ?></dt><dd><?= tglIndo($r['requested_end_date']) ?></dd></div>
                    <?php if ($r['extension_status'] !== 'rejected'): ?>
                        <div><dt><?= $r['extension_status'] === 'approved' ? 'Biaya tambahan' : 'Estimasi biaya tambahan' ?></dt><dd><?= rupiah($r['additional_cost']) ?></dd></div>
                    <?php endif; ?>
                </dl>
                <?php if ($r['extension_status'] === 'rejected'): ?><div class="rw-catatan">Tidak ada biaya tambahan untuk pengajuan ini.</div><?php endif; ?>
                <?php if (!empty($r['staff_notes'])): ?><div class="rw-catatan">Catatan staf: <?= h($r['staff_notes']) ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php foreach ($reschedules as $r): ?>
            <div class="rw-kartu rw-pengajuan rw-st-<?= h($r['reschedule_status']) ?>">
                <div class="rw-kartu-kepala"><h3>Ubah jadwal</h3><?= rwBadgePengajuan($r['reschedule_status']) ?></div>
                <dl class="rw-kv">
                    <div><dt>Jadwal sebelum pengajuan</dt><dd><?= tglIndo($r['old_start_date']) ?> s/d <?= tglIndo($r['old_end_date']) ?></dd></div>
                    <div><dt><?= $r['reschedule_status'] === 'approved' ? 'Jadwal baru disetujui' : 'Jadwal yang diajukan' ?></dt><dd><?= tglIndo($r['new_start_date']) ?> s/d <?= tglIndo($r['new_end_date']) ?></dd></div>
                    <?php if (!empty($r['customer_reason'])): ?><div><dt>Alasan</dt><dd><?= h($r['customer_reason']) ?></dd></div><?php endif; ?>
                </dl>
                <?php if ($r['reschedule_status'] === 'rejected'): ?><div class="rw-catatan">Jadwal penyewaan tidak berubah karena pengajuan ini ditolak.</div>
                <?php elseif ($r['reschedule_status'] === 'pending'): ?><div class="rw-catatan">Jadwal baru berlaku setelah pengajuan disetujui staf atau admin.</div><?php endif; ?>
                <?php if (!empty($r['staff_notes'])): ?><div class="rw-catatan">Catatan staf: <?= h($r['staff_notes']) ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if ($bisaAjukan): ?>
        <div class="rw-aksi-pengajuan">
            <?php if ($canExtend): ?>
            <button type="button" class="ak-btn" data-request="extend" aria-expanded="false" aria-controls="request-extend">Perpanjangan</button>
            <?php endif; ?>
            <?php if ($canCancel): ?>
            <button type="button" class="ak-btn" data-request="cancel" aria-expanded="false" aria-controls="request-cancel">Pembatalan</button>
            <?php endif; ?>
            <?php if ($canReschedule): ?>
            <button type="button" class="ak-btn" data-request="reschedule" aria-expanded="false" aria-controls="request-reschedule">Ubah Jadwal</button>
            <?php endif; ?>
        </div>

        <?php if ($canCancel): ?>
        <div id="request-cancel" class="rw-kartu rw-form" hidden>
            <h3>Ajukan pembatalan</h3>
            <p class="rw-muted">Pengajuan diproses setelah disetujui staf atau admin. Refund dihitung berdasarkan tanggal pengajuan dan pembayaran yang telah diverifikasi.</p>
            <form method="post" action="../booking/proses_pembatalan.php">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_code" value="<?= h($b['booking_code']) ?>">
                <div class="ak-field"><label for="cancel-reason">Alasan pembatalan</label><textarea id="cancel-reason" name="reason" maxlength="1000" required></textarea></div>
                <button class="ak-btn" type="submit">Kirim Pengajuan Pembatalan</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($canExtend): ?>
        <div id="request-extend" class="rw-kartu rw-form" hidden>
            <h3>Ajukan perpanjangan</h3>
            <p class="rw-muted">Pengajuan diproses setelah disetujui staf atau admin. Biaya tambahan dihitung dari tarif harian dan jumlah hari tambahan.</p>
            <form method="post" action="../booking/proses_perpanjangan.php">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_code" value="<?= h($b['booking_code']) ?>">
                <div class="ak-field"><label for="extend-end">Tanggal selesai baru</label><input id="extend-end" type="date" name="requested_end_date" min="<?= h(date('Y-m-d', strtotime($b['end_date'].' +1 day'))) ?>" required></div>
                <div class="ak-field"><label for="extend-notes">Catatan (opsional)</label><textarea id="extend-notes" name="customer_notes" maxlength="1000"></textarea></div>
                <button class="ak-btn" type="submit">Kirim Pengajuan Perpanjangan</button>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($canReschedule): ?>
        <div id="request-reschedule" class="rw-kartu rw-form" hidden>
            <h3>Ajukan ubah jadwal</h3>
            <p class="rw-muted">Pengajuan diproses setelah disetujui staf atau admin. Durasi sewa harus tetap sama (<?= (int)hitungHariSewa($b['start_date'], $b['end_date']) ?> hari).</p>
            <form method="post" action="../booking/proses_reschedule.php">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_code" value="<?= h($b['booking_code']) ?>">
                <div class="ak-field"><label for="res-start">Tanggal mulai baru</label><input id="res-start" type="date" name="new_start_date" min="<?= h($today) ?>" required></div>
                <div class="ak-field"><label for="res-end">Tanggal selesai baru</label><input id="res-end" type="date" name="new_end_date" min="<?= h($today) ?>" required></div>
                <div class="ak-field"><label for="res-reason">Alasan (opsional)</label><textarea id="res-reason" name="customer_reason" maxlength="1000"></textarea></div>
                <button class="ak-btn" type="submit">Kirim Pengajuan Ubah Jadwal</button>
            </form>
        </div>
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
        <?php endif; ?>

        <?php if ($b['pickup_method'] === 'doorstep_delivery' && in_array($b['booking_status'], ['confirmed', 'ongoing'], true)): ?>
            <?= rwKartuBantuan($conn, $b['booking_code']) ?>
        <?php endif; ?>

        <div class="kt-aksi">
            <?php if (in_array($b['booking_status'], ['confirmed', 'ongoing'], true)): ?>
                <a class="btn-primary" href="../pass.php?code=<?= urlencode($b['booking_code']); ?>">Lihat Digital Rental Pass</a>
            <?php endif; ?>
            <a class="kt-btn kt-btn-outline" href="../aduan/index.php?code=<?= urlencode($b['booking_code']); ?>">Ajukan Aduan</a>
            <a class="kt-btn kt-btn-outline" href="index.php">&larr; Kembali ke riwayat</a>
        </div>
    </div>
</main>
<?= rwSkripSalin(); ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
