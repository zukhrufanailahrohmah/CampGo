<?php
require_once __DIR__ . '/../includes/rental_operations_service.php';
/** @var mysqli $conn */
requireRole('staff');
$module = (string)($_GET['module'] ?? 'cancellations');
$config = [
  'cancellations' => ['name' => 'Pembatalan & Refund', 'pk' => 'cancellation_id', 'status' => 'cancellation_status', 'date' => 'created_at'],
  'extensions' => ['name' => 'Perpanjangan Sewa', 'pk' => 'extension_id', 'status' => 'extension_status', 'date' => 'created_at'],
  'reschedules' => ['name' => 'Perubahan Jadwal', 'pk' => 'reschedule_id', 'status' => 'reschedule_status', 'date' => 'created_at']
];
if (!isset($config[$module])) {
  http_response_code(404);
  exit('Modul tidak dikenal.');
}
$c = $config[$module];
$back = 'staff/requests.php?module=' . $module;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  campgoPost($back);
  campgoBack($back, function () use ($conn, $module) {
    $id = campgoId($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($module === 'cancellations' && $action === 'refund_completed') {
      return campgoTransact($conn, function () use ($conn, $id) {
        $r = dbFetchOne($conn, 'SELECT * FROM cancellations WHERE cancellation_id=? FOR UPDATE', 'i', [$id]);
        if (!$r || $r['cancellation_status'] !== 'approved' || !in_array($r['refund_status'], ['pending','processing'], true)) campgoFail('Refund tidak dalam status pending.');
        dbExecute($conn, "UPDATE cancellations SET refund_status='completed',refunded_at=NOW(),refund_notes=? WHERE cancellation_id=?", 'si', [campgoText($_POST['notes'] ?? '', 1000, true), $id]);
        campgoLog($conn, 'refund_completed', 'cancellations', $id);
        return 'Status refund berhasil ditandai selesai.';
      });
    }
    return campgoProcess($conn, $module, $id, $action, $_POST);
  });
}
$rows = dbFetchAll($conn, "SELECT q.*,b.booking_code,b.booking_status,b.customer_name,b.start_date,b.end_date FROM `$module` q JOIN bookings b ON b.booking_id=q.booking_id ORDER BY q.created_at DESC LIMIT 200");
$panelTitle = $c['name'];
$activeMenu = $module === 'cancellations' ? 'pembatalan' : ($module === 'extensions' ? 'perpanjangan' : 'reschedule');
$extraCss = ['app-pages.css'];
include __DIR__ . '/../includes/panel_header.php'; ?>
<div class="page-wrap">
  <h1><?= h($c['name']) ?></h1>
  <p class="pn-lead">
    <?php if ($module === 'cancellations'): ?>
      Kelola pengajuan pembatalan dan proses refund pelanggan.
    <?php elseif ($module === 'extensions'): ?>
      Tinjau permintaan perpanjangan sewa dan biaya tambahan pelanggan.
    <?php else: ?>
      Kelola pengajuan perubahan tanggal penyewaan pelanggan.
    <?php endif; ?>
  </p><?= flash_render() ?>
  <div class="pn-stats"><?php $pnCounts = array_count_values(array_column($rows, $c['status']));
                        foreach (['pending' => 'Menunggu keputusan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $pnKey => $pnLabel): ?><div class="pn-stat"><span><?= h($pnLabel) ?></span><strong><?= $pnCounts[$pnKey] ?? 0 ?></strong><small>Dari pengajuan terbaru yang ditampilkan</small></div><?php endforeach; ?></div>
  <div class="pn-toolbar"><input type="search" aria-label="Cari pengajuan" placeholder="Cari booking, customer, status..." data-pn-search="pnRequests" data-pn-count="pnRequestCount"><span id="pnRequestCount" class="muted" aria-live="polite"></span></div>
  <div class="table-scroll">
    <table class="tbl" id="pnRequests">
      <tr>
        <th>Booking</th>
        <th>Customer</th>
        <th>Detail pengajuan</th>
        <th>Status</th>
        <th>Aksi staff</th>
      </tr>
      <?php foreach ($rows as $r): $quote = $module === 'cancellations' && $r['cancellation_status'] === 'pending' ? campgoCancellationQuote($conn, $r) : null; ?><tr data-pn-row>
          <td><a href="<?= h(url('staff/transactions/detail.php?code=' . urlencode($r['booking_code']))) ?>"><?= h($r['booking_code']) ?></a><br><?= h(label_status('booking', $r['booking_status'])) ?></td>
          <td><?= h($r['customer_name']) ?></td>
          <td><?php if ($module === 'cancellations'): ?>Alasan: <?= h($r['reason']) ?><br><?php if ($quote): ?>Estimasi refund: <?= $quote['waiting'] ? 'Menunggu verifikasi pembayaran' : rupiah($quote['refund']) . ' (' . $quote['percent'] . '% dari pembayaran terverifikasi)' ?><?php else: ?>Refund: <?= rupiah($r['refund_amount']) ?> (<?= h(['not_required'=>'Tidak diperlukan','pending'=>'Menunggu','processing'=>'Diproses','completed'=>'Selesai'][$r['refund_status']] ?? $r['refund_status']) ?>)<?php if ($r['refund_status'] === 'completed'): ?><br>Catatan refund: <?= h($r['refund_notes'] ?? '') ?><?php endif; ?><?php endif; ?>
            <?php elseif ($module === 'extensions'): ?><?= tgl($r['old_end_date']) ?> → <?= tgl($r['requested_end_date']) ?><br><?php if ($r['extension_status'] === 'rejected'): ?>Tidak ada biaya tambahan untuk pengajuan ini.<?php else: ?><?= $r['extension_status'] === 'approved' ? 'Biaya tambahan' : 'Estimasi biaya tambahan' ?>: <?= rupiah($r['additional_cost']) ?><?php endif; ?>
            <?php else: ?>Jadwal sebelum pengajuan: <?= tgl($r['old_start_date']) ?>–<?= tgl($r['old_end_date']) ?><br><?= $r['reschedule_status'] === 'approved' ? 'Jadwal baru disetujui' : 'Jadwal yang diajukan' ?>: <?= tgl($r['new_start_date']) ?>–<?= tgl($r['new_end_date']) ?><?php if ($r['reschedule_status'] === 'rejected'): ?><br>Jadwal penyewaan tidak berubah karena pengajuan ini ditolak.<?php endif; ?><?php if (!empty($r['customer_reason'])): ?><br>Alasan: <?= h($r['customer_reason']) ?><?php endif; ?><?php endif; ?><br><span class="muted"><?= h($r['staff_notes'] ?? '') ?></span></td>
          <td><span class="badge badge-<?= h(['pending' => 'waiting_verification', 'approved' => 'confirmed', 'rejected' => 'rejected'][$r[$c['status']]] ?? '') ?>"><?= h(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$r[$c['status']]] ?? $r[$c['status']]) ?></span></td>
          <td><?php if ($r[$c['status']] === 'pending'): ?><form method="post" class="pn-request-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r[$c['pk']] ?>"><label>Catatan</label><textarea name="notes"></textarea><?php if ($module === 'cancellations'): ?><?php if ($quote['waiting']): ?><p class="muted">Persetujuan pembatalan belum tersedia. Periksa bukti pembayaran dahulu di <a href="<?= h(url('staff/transactions/detail.php?code=' . urlencode($r['booking_code']))) ?>">Transaksi</a>.</p><?php else: ?><p class="muted">Refund dihitung otomatis saat persetujuan.</p><?php endif; ?><?php endif; ?><div class="pn-actions"><button class="btn" name="action" value="approve" <?= ($quote && $quote['waiting']) ? 'disabled aria-disabled="true" style="opacity:0.45;cursor:not-allowed;" title="Verifikasi pembayaran dahulu"' : '' ?>>Setujui</button> <button class="btn btn-danger" name="action" value="reject">Tolak</button></div>
              </form><?php elseif ($module === 'cancellations' && $r['cancellation_status'] === 'approved' && in_array($r['refund_status'], ['pending','processing'], true)): ?><form method="post" class="pn-request-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r[$c['pk']] ?>"><textarea name="notes" required placeholder="Catatan pengembalian dana"></textarea><p class="muted">Tandai selesai hanya setelah dana dikembalikan. Sistem tidak mentransfer uang.</p><button class="btn" name="action" value="refund_completed">Tandai refund selesai</button></form><?php else: ?>Sudah diproses<?php endif; ?></td>
        </tr><?php endforeach; ?>
      <?php if (!$rows): ?><tr>
          <td colspan="5" class="pn-empty"><strong>Belum ada pengajuan</strong>Pengajuan pelanggan akan tampil di sini.</td>
        </tr><?php endif; ?><tr data-pn-no-match hidden>
        <td colspan="5" class="pn-empty">Tidak ada hasil pencarian.</td>
      </tr>
    </table>
  </div>
</div><?php include __DIR__ . '/../includes/panel_footer.php'; ?>