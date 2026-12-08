<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/booking_service.php';

requireRole('staff'); // admin otomatis boleh

$status = $_GET['status'] ?? 'all';
$valid = ['pending_payment', 'waiting_verification', 'confirmed', 'ongoing', 'completed', 'cancelled', 'rejected'];

if ($status === 'all') {
    $rows = dbFetchAll($conn, 'SELECT b.*, p.payment_method, p.payment_status FROM bookings b
                               LEFT JOIN payments p ON p.booking_id = b.booking_id AND p.payment_type = \'full_payment\'
                               ORDER BY b.created_at DESC LIMIT 200');
} elseif (in_array($status, $valid, true)) {
    $rows = dbFetchAll($conn, 'SELECT b.*, p.payment_method, p.payment_status FROM bookings b
                               LEFT JOIN payments p ON p.booking_id = b.booking_id AND p.payment_type = \'full_payment\'
                               WHERE b.booking_status = ? ORDER BY b.created_at DESC LIMIT 200', 's', [$status]);
} else {
    $status = 'all';
    $rows = dbFetchAll($conn, 'SELECT b.*, p.payment_method, p.payment_status FROM bookings b LEFT JOIN payments p ON p.booking_id=b.booking_id AND p.payment_type=\'full_payment\' ORDER BY b.created_at DESC LIMIT 200');
}

// Denda / perpanjangan yang buktinya menunggu verifikasi (tidak mengubah status booking)
$tambahan = dbFetchAll($conn, "SELECT p.payment_type, p.amount, b.booking_code, b.customer_name FROM payments p
                               JOIN bookings b ON b.booking_id = p.booking_id
                               WHERE p.payment_type <> 'full_payment' AND p.payment_status = 'waiting_verification'
                               ORDER BY p.payment_id");

$counts = [];
foreach (dbFetchAll($conn, 'SELECT booking_status, COUNT(*) AS n FROM bookings GROUP BY booking_status') as $r) {
    $counts[$r['booking_status']] = (int)$r['n'];
}
$panelTitle = 'Transaksi';
$activeMenu = 'transaksi';
$extraCss = ['app-pages.css'];
include __DIR__ . '/../../includes/panel_header.php';
?>
<div class="page-wrap">
    <p class="pn-eyebrow">Operasional / Reservasi</p>
    <h1>Manajemen transaksi</h1>
    <p class="pn-lead">Pantau pesanan, verifikasi pembayaran dan buka detail reservasi pelanggan.</p>
    <?= flash_render(); ?>
    <div class="pn-stats">
        <div class="pn-stat"><span>Total reservasi</span><strong><?= array_sum($counts) ?></strong><small>Seluruh status booking</small></div>
        <div class="pn-stat"><span>Menunggu pembayaran</span><strong><?= $counts['pending_payment'] ?? 0 ?></strong><small>Belum mengirim pembayaran</small></div>
        <div class="pn-stat"><span>Menunggu verifikasi</span><strong><?= $counts['waiting_verification'] ?? 0 ?></strong><small>Perlu diperiksa oleh petugas</small></div>
    </div>
    <?php if ($tambahan): ?>
    <section class="card"><h2>Denda / perpanjangan menunggu verifikasi</h2>
        <?php foreach ($tambahan as $t): ?><p><a href="detail.php?code=<?= urlencode($t['booking_code']) ?>"><?= h($t['booking_code']) ?></a> · <?= h($t['customer_name']) ?> · <?= h($t['payment_type']) ?> · <?= rupiah($t['amount']) ?></p><?php endforeach; ?>
    </section>
    <?php endif; ?>
    <section class="card">
        <h2>Daftar reservasi</h2>
        <div class="pn-toolbar"><input type="search" aria-label="Cari transaksi" placeholder="Cari kode booking, customer, atau telepon..." data-pn-search="pnTransactions" data-pn-count="pnTxCount"><span class="muted" id="pnTxCount" aria-live="polite"><?= count($rows) ?> data ditampilkan</span></div>
        <nav class="pn-tabs" aria-label="Filter status transaksi">
        <?php foreach (['all'=>'Semua'] + array_combine($valid, array_map(fn($s)=>label_status('booking',$s),$valid)) as $k=>$v): ?>
            <a href="?status=<?= h($k) ?>" <?= $status === $k ? 'aria-current="page"' : '' ?>><?= h($v) ?> (<?= $k==='all' ? array_sum($counts) : ($counts[$k]??0) ?>)</a>
        <?php endforeach; ?>
        </nav>
        <div class="table-scroll"><table class="tbl" id="pnTransactions">
            <thead><tr><th>Kode booking</th><th>Customer</th><th>Periode sewa</th><th>Total</th><th>Metode</th><th>Status booking</th><th>Status bayar</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr data-pn-row>
                <td><a href="detail.php?code=<?= urlencode($r['booking_code']) ?>"><?= h($r['booking_code']) ?></a></td>
                <td><strong><?= h($r['customer_name']) ?></strong><br><span class="muted"><?= h($r['customer_phone']) ?></span></td>
                <td><?= tgl($r['start_date']) ?> – <?= tgl($r['end_date']) ?></td><td><strong><?= rupiah($r['total_amount']) ?></strong></td>
                <td><?= h(label_status('method',$r['payment_method'])) ?></td><td><?= badge('booking',$r['booking_status']) ?></td><td><?= badge('payment',$r['payment_status']) ?></td>
                <td><a class="btn btn-light" href="detail.php?code=<?= urlencode($r['booking_code']) ?>">Detail →</a></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="pn-empty"><strong>Belum ada transaksi</strong>Tidak ada reservasi pada filter ini.</td></tr><?php endif; ?>
            <tr data-pn-no-match hidden><td colspan="8" class="pn-empty"><strong>Data tidak ditemukan</strong>Coba kata kunci lain.</td></tr>
            </tbody>
        </table></div>
        <p class="muted">Maksimal 200 reservasi terbaru pada filter ini. Pencarian berlaku pada daftar yang ditampilkan.</p>
    </section>
</div>
<?php include __DIR__ . '/../../includes/panel_footer.php'; ?>
