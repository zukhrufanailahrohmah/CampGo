<?php
// Komponen tampilan bersama Dashboard Admin/Staff.
// Hanya membaca data. Tidak mengubah status booking, stok, atau pembayaran.
// Kolom grafik dan tabel mengikuti struktur bookings yang telah diperiksa.

$dashboardIcons = [
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/><circle cx="9" cy="7" r="4"/>',
    'user' => '<circle cx="12" cy="7" r="4"/><path d="M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2"/>',
    'staff' => '<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"/>',
    'box' => '<path d="M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10M7.5 5l9 4"/>',
    'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 15h2M14 15h2"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'chart' => '<path d="M3 3v18h18M8 16v-4M13 16V7M18 16V4"/>',
    'truck' => '<path d="M1 5h14v12H1zM15 9h4l4 4v4h-8"/><circle cx="5.5" cy="18" r="2.5"/><circle cx="18.5" cy="18" r="2.5"/>',
    'wallet' => '<rect x="3" y="5" width="18" height="15" rx="3"/><path d="M3 9h18M15 14h3"/>',
    'arrow' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
];
$dashIcon = static function ($key) use ($dashboardIcons) {
    return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($dashboardIcons[$key] ?? $dashboardIcons['calendar']) . '</svg>';
};

// Nama status yang belum dikenal tetap ditampilkan, bukan disembunyikan.
$statusLabels = [
    'pending' => 'Menunggu', 'pending_payment' => 'Menunggu pembayaran',
    'waiting_payment' => 'Menunggu pembayaran', 'pending_verification' => 'Menunggu verifikasi',
    'waiting_verification' => 'Menunggu verifikasi', 'confirmed' => 'Terkonfirmasi',
    'ongoing' => 'Sedang disewa', 'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan', 'rejected' => 'Ditolak',
];
$dashStatus = static function ($status) use ($statusLabels) {
    return $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', (string)$status));
};

$statusRows = [];
$latestRows = [];
// Gunakan query baca tetap; tidak ada input dari pengguna dalam SQL.
$result = $conn->query('SELECT booking_status, COUNT(*) AS total FROM bookings GROUP BY booking_status ORDER BY total DESC, booking_status');
if ($result === false) { throw new RuntimeException('Data status booking tidak dapat dibaca.'); }
while ($row = $result->fetch_assoc()) { $statusRows[] = $row; }
$result->free();
$result = $conn->query('SELECT booking_id, booking_code, customer_name, start_date, end_date, total_amount, booking_status FROM bookings ORDER BY booking_id DESC LIMIT 6');
if ($result === false) { throw new RuntimeException('Data booking tidak dapat dibaca.'); }
while ($row = $result->fetch_assoc()) { $latestRows[] = $row; }
$result->free();
// Gunakan tanggal server database yang sama dengan kartu jadwal sewa.
$dbToday = dbFetchOne($conn, 'SELECT CURDATE() AS today')['today'];
$today = new DateTimeImmutable($dbToday);
$trend = [];
for ($i = 6; $i >= 0; $i--) {
    $day = $today->modify('-' . $i . ' days')->format('Y-m-d');
    $trend[$day] = 0;
}
$result = $conn->query("SELECT DATE(created_at) AS day, COUNT(*) AS total FROM bookings WHERE created_at >= CURDATE() - INTERVAL 6 DAY AND created_at < CURDATE() + INTERVAL 1 DAY GROUP BY DATE(created_at)");
if ($result === false) { throw new RuntimeException('Data tren reservasi tidak dapat dibaca.'); }
while ($row = $result->fetch_assoc()) {
    if (array_key_exists($row['day'], $trend)) { $trend[$row['day']] = (int)$row['total']; }
}
$result->free();
$trendMax = max(1, max($trend));
$trendTotal = array_sum($trend);
$dashMoney = static function ($value) { return 'Rp ' . number_format((float)$value, 0, ',', '.'); };
$dashDate = static function ($value) { return (new DateTimeImmutable($value))->format('d/m/Y'); };
$totalBookings = array_sum(array_column($statusRows, 'total'));
$isAdminDashboard = $dashboardMode === 'admin';
// Indikator baca-saja. Pendapatan dummy = pembayaran paid (bruto, sebelum refund).
$paidTotal = (float)(dbFetchOne($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM payments WHERE payment_status='paid'")['total'] ?? 0);
$cancelledTotal = (int)(dbFetchOne($conn, "SELECT COUNT(*) AS total FROM bookings WHERE booking_status='cancelled'")['total'] ?? 0);
$cancelledRate = $totalBookings ? 100 * $cancelledTotal / $totalBookings : 0;
// Sama dengan cekKetersediaan() untuk satu hari: jumlah kebutuhan fisik (termasuk isi paket).
// Hanya perlengkapan berstatus available masuk kapasitas yang dapat disewakan.
$stockRows = dbFetchAll($conn, "SELECT e.equipment_id, e.equipment_name,
    GREATEST(0,CAST(e.stock_total AS SIGNED)-CAST(e.stock_unavailable AS SIGNED)) AS capacity, COALESCE(a.allocated,0) AS allocated
    FROM equipment e LEFT JOIN (
        SELECT bd.equipment_id, SUM(bd.quantity) AS allocated
        FROM booking_details bd JOIN bookings b ON b.booking_id=bd.booking_id
        WHERE b.booking_status IN ('pending_payment','waiting_verification','confirmed','ongoing')
          AND b.start_date <= CURDATE() AND b.end_date >= CURDATE()
        GROUP BY bd.equipment_id
    ) a ON a.equipment_id=e.equipment_id
    WHERE e.item_status='available' ORDER BY e.equipment_name");
$stockCapacity = 0; $stockAllocated = 0;
foreach ($stockRows as $stockRow) {
    $stockCapacity += (int)$stockRow['capacity'];
    $stockAllocated += (int)$stockRow['allocated'];
}
$stockRate = $stockCapacity > 0 ? 100 * $stockAllocated / $stockCapacity : null;
$dashPercent = static function ($value) { return number_format($value, 1, ',', '.') . '%'; };


include __DIR__ . '/panel_header.php';
?>
<div class="cgdb">
    <section class="cgdb-hero">
        <div>
            <span class="cgdb-eyebrow"><?= $isAdminDashboard ? 'PANEL ADMIN' : 'PANEL STAFF' ?> &middot; CAMPGO</span>
            <h2>Halo, <?= h($_SESSION['full_name'] ?? 'Pengguna') ?>!</h2>
            <p><?= $isAdminDashboard ? 'Pantau performa dan pengelolaan persewaan CampGo dalam satu tempat.' : 'Pantau reservasi, pengajuan pelanggan, dan kegiatan operasional persewaan.' ?></p>
        </div>
        <a class="cgdb-hero-link" href="<?= h(url($isAdminDashboard ? 'admin/reports/index.php' : 'staff/transactions/index.php')) ?>">
            <?= $isAdminDashboard ? 'Lihat laporan' : 'Kelola transaksi' ?> <?= $dashIcon('arrow') ?>
        </a>
    </section>

    <div class="cgdb-section-heading">
        <div><h2>Ringkasan <?= $isAdminDashboard ? 'bisnis' : 'operasional' ?></h2><p>Data terkini dari database CampGo.</p></div>
    </div>
    <div class="cgdb-stats">
        <?php foreach ($cards as $card): ?>
            <a class="cgdb-card cgdb-stat" href="<?= h(url($card['path'])) ?>">
                <div class="cgdb-stat-top"><span><?= h($card['label']) ?></span><span class="cgdb-icon"><?= $dashIcon($card['icon']) ?></span></div>
                <strong<?= !empty($card['money']) ? ' class="cgdb-money"' : '' ?>><?= !empty($card['money']) ? h($dashMoney($card['value'])) : number_format($card['value'], 0, ',', '.') ?></strong>
                <span class="cgdb-note"><?= h($card['note']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <section class="cgdb-card cgdb-block cgdb-performance" aria-labelledby="cgdb-performance-title">
        <div class="cgdb-block-title"><div><h2 id="cgdb-performance-title">Pembayaran, pembatalan &amp; stok</h2><p>Ringkasan pembayaran dan pembatalan seluruh periode; alokasi stok untuk hari ini.</p></div><span class="cgdb-icon"><?= $dashIcon('chart') ?></span></div>
        <div class="cgdb-performance-grid">
            <div class="cgdb-metric"><span>Penerimaan pembayaran (dummy)</span><strong><?= h($dashMoney($paidTotal)) ?></strong><small>Total pembayaran berstatus paid, termasuk pembayaran tambahan; bruto sebelum refund.</small></div>
            <div class="cgdb-metric"><span>Reservasi dibatalkan</span><strong><?= $cancelledTotal ?> <em><?= h($dashPercent($cancelledRate)) ?></em></strong><small><?= $cancelledTotal ?> dari <?= (int)$totalBookings ?> reservasi seluruh periode.</small></div>
            <div class="cgdb-metric"><span>Tingkat alokasi stok hari ini</span><strong><?= $stockRate === null ? '—' : h($dashPercent($stockRate)) ?></strong><small><?= $stockAllocated ?> dari <?= $stockCapacity ?> unit efektif dialokasikan. Termasuk reservasi menunggu pembayaran.</small></div>
        </div>
    </section>

    <section class="cgdb-card cgdb-block cgdb-trend">
        <div class="cgdb-block-title"><div><h2>Reservasi baru &middot; 7 hari terakhir</h2><p>Berdasarkan tanggal pembuatan booking, semua status termasuk pembatalan.</p></div><span class="cgdb-trend-total"><?= number_format($trendTotal, 0, ',', '.') ?> booking</span></div>
        <div class="cgdb-trend-chart" role="list" aria-label="Jumlah reservasi baru per hari">
            <?php foreach ($trend as $day => $count): ?>
                <div class="cgdb-trend-day" role="listitem" aria-label="<?= h($dashDate($day)) ?>: <?= $count ?> booking">
                    <div class="cgdb-trend-column"><strong><?= $count ?></strong><div class="cgdb-trend-bar" style="height:<?= round(100 * $count / $trendMax, 2) ?>%" aria-hidden="true"></div></div>
                    <span><?= h((new DateTimeImmutable($day))->format('d/m')) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (!$trendTotal): ?><p class="cgdb-trend-note">Belum ada reservasi baru dalam tujuh hari terakhir.</p><?php endif; ?>
    </section>

    <div class="cgdb-grid">
        <section class="cgdb-card cgdb-block">
            <div class="cgdb-block-title"><div><h2>Distribusi status reservasi</h2><p>Seluruh periode &middot; <?= number_format($totalBookings, 0, ',', '.') ?> booking</p></div><span class="cgdb-icon"><?= $dashIcon('chart') ?></span></div>
            <?php if (!$statusRows): ?>
                <div class="cgdb-empty"><span class="cgdb-icon"><?= $dashIcon('chart') ?></span><strong>Belum ada reservasi</strong><p>Grafik akan terisi setelah pelanggan membuat reservasi.</p></div>
            <?php else: ?>
                <div class="cgdb-bars">
                    <?php foreach ($statusRows as $row):
                        $count = (int)$row['total'];
                        $percent = $totalBookings > 0 ? round(100 * $count / $totalBookings, 1) : 0;
                    ?>
                        <div class="cgdb-bar-row">
                            <div class="cgdb-bar-label"><span><?= h($dashStatus($row['booking_status'])) ?></span><strong><?= $count ?> (<?= number_format($percent, 1, ',', '.') ?>%)</strong></div>
                            <div class="cgdb-track" aria-hidden="true"><div class="cgdb-fill" style="width:<?= $percent ?>%"></div></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <section class="cgdb-card cgdb-block">
            <div class="cgdb-block-title"><div><h2>Akses cepat</h2><p>Buka menu sesuai kebutuhan.</p></div></div>
            <div class="cgdb-shortcuts">
                <?php foreach ($shortcuts as [$label, $description, $path, $icon]): ?>
                    <a class="cgdb-shortcut" href="<?= h(url($path)) ?>"><span class="cgdb-icon"><?= $dashIcon($icon) ?></span><span><strong><?= h($label) ?></strong><small><?= h($description) ?></small></span><span class="cgdb-shortcut-arrow"><?= $dashIcon('arrow') ?></span></a>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <section class="cgdb-card cgdb-block cgdb-stock">
        <div class="cgdb-block-title"><div><h2>Alokasi stok per perlengkapan</h2><p><?= h($dashDate($dbToday)) ?> &middot; Stok efektif = stok total dikurangi stok tidak tersedia. Alokasi mencakup isi paket dan barang satuan.</p></div><a class="cgdb-text-link" href="<?= h(url('staff/equipment/index.php')) ?>">Inventaris <?= $dashIcon('arrow') ?></a></div>
        <?php if (!$stockRows): ?>
            <div class="cgdb-empty"><strong>Belum ada perlengkapan yang tersedia</strong><p>Tambahkan atau aktifkan perlengkapan melalui inventaris.</p></div>
        <?php else: ?>
            <div class="cgdb-table-scroll"><table class="cgdb-table cgdb-stock-table"><thead><tr><th scope="col">Perlengkapan</th><th scope="col">Stok efektif</th><th scope="col">Dialokasikan</th><th scope="col">Sisa</th><th scope="col">Tingkat alokasi</th></tr></thead><tbody>
            <?php foreach ($stockRows as $row):
                $cap = (int)$row['capacity']; $used = (int)$row['allocated'];
                $rate = $cap > 0 ? 100 * $used / $cap : null;
            ?>
                <tr><td><strong><?= h($row['equipment_name']) ?></strong></td><td><?= $cap ?></td><td><?= $used ?></td><td><?= max(0,$cap-$used) ?></td><td><div class="cgdb-stock-rate"><div class="cgdb-track" aria-hidden="true"><div class="cgdb-fill" style="width:<?= $rate === null ? 0 : min(100,max(0,$rate)) ?>%"></div></div><span><?= $rate === null ? '—' : h($dashPercent($rate)) ?></span></div><?php if ($used > $cap): ?><small class="cgdb-stock-warning">Alokasi melebihi stok efektif</small><?php endif; ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
            <p class="cgdb-trend-note">Indikator alokasi mengikuti periode dan status aktif booking; bukan hitungan barang fisik yang sudah diambil pelanggan.</p>
        <?php endif; ?>
    </section>

    <section class="cgdb-card cgdb-block cgdb-recent">
        <div class="cgdb-block-title"><div><h2>Reservasi terbaru</h2><p>Maksimal enam booking, diurutkan berdasarkan ID terbaru.</p></div><a class="cgdb-text-link" href="<?= h(url('staff/transactions/index.php')) ?>">Lihat semua <?= $dashIcon('arrow') ?></a></div>
        <?php if (!$latestRows): ?>
            <div class="cgdb-empty"><span class="cgdb-icon"><?= $dashIcon('calendar') ?></span><strong>Belum ada transaksi</strong><p>Reservasi baru akan muncul di sini.</p></div>
        <?php else: ?>
            <div class="cgdb-table-scroll"><table class="cgdb-table"><thead><tr><th scope="col">Kode booking</th><th scope="col">Customer</th><th scope="col">Periode sewa</th><th scope="col">Total booking</th><th scope="col">Status booking</th></tr></thead><tbody>
                <?php foreach ($latestRows as $booking): ?>
                    <tr><td><strong><?= h($booking['booking_code']) ?></strong></td><td><?= h($booking['customer_name']) ?></td><td><?= h($dashDate($booking['start_date'])) ?> &ndash; <?= h($dashDate($booking['end_date'])) ?></td><td><?= h($dashMoney($booking['total_amount'])) ?></td><td><span class="cgdb-pill" data-status="<?= h($booking['booking_status']) ?>"><?= h($dashStatus($booking['booking_status'])) ?></span></td></tr>
                <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
</div>
<?php include __DIR__ . '/panel_footer.php'; ?>
