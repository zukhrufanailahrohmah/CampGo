<?php
// =================================
// CAMPGO - ADUAN CUSTOMER, SISI STAF/ADMIN (Frontend 1 / Naila)
// Daftar aduan dan form tanggapan. Data dan validasi: includes/complaint_service.php (Backend 2).
// Form dikirim ke proses_tanggapan.php: complaint_id, status, tanggapan.
// =================================
require_once __DIR__ . '/../../includes/panel_functions.php';
require_once __DIR__ . '/../../includes/complaint_service.php';
require_once __DIR__ . '/../../includes/riwayat_functions.php';

requireRole('staff');

$filter = (string)($_GET['status'] ?? '');
$semua = daftarAduan($conn);
$jumlah = ['' => count($semua)];
foreach (COMPLAINT_STATUSES as $kode => $label) {
    $jumlah[$kode] = count(array_filter($semua, fn($a) => $a['complaint_status'] === $kode));
}
$daftar = isset(COMPLAINT_STATUSES[$filter])
    ? array_values(array_filter($semua, fn($a) => $a['complaint_status'] === $filter))
    : $semua;

$panelTitle = 'Aduan Customer';
$activeMenu = 'aduan';
$extraCss = ['aduan.css'];
include __DIR__ . '/../../includes/panel_header.php';
?>

<?= flash_render(); ?>

<div class="ad-wrap">

    <nav class="ad-filter" aria-label="Filter status aduan">
        <a href="index.php" class="<?= isset(COMPLAINT_STATUSES[$filter]) ? '' : 'aktif' ?>">Semua <span><?= (int)$jumlah[''] ?></span></a>
        <?php foreach (COMPLAINT_STATUSES as $kode => $label): ?>
            <a href="index.php?status=<?= h($kode) ?>" class="<?= $filter === $kode ? 'aktif' : '' ?>"><?= h($label) ?> <span><?= (int)$jumlah[$kode] ?></span></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$daftar): ?>
        <div class="ad-kosong">Tidak ada aduan<?= isset(COMPLAINT_STATUSES[$filter]) ? ' dengan status ini' : '' ?>.</div>
    <?php endif; ?>

    <?php foreach ($daftar as $a): ?>
        <article class="ad-kartu ad-st-<?= h($a['complaint_status']) ?>">
            <div class="ad-kepala">
                <div>
                    <h2><?= h($a['subject']) ?></h2>
                    <p class="ad-meta">
                        <?= h($a['full_name']) ?> &middot;
                        <a href="<?= h(url('staff/transactions/detail.php?code=' . urlencode($a['booking_code']))) ?>"><?= h($a['booking_code']) ?></a> &middot;
                        <?= h(tglJamIndo($a['created_at'])) ?>
                    </p>
                </div>
                <span class="ad-status ad-status-<?= h($a['complaint_status']) ?>"><?= h(COMPLAINT_STATUSES[$a['complaint_status']] ?? $a['complaint_status']) ?></span>
            </div>

            <p class="ad-isi"><?= nl2br(h($a['message'])) ?></p>

            <form class="ad-form" action="proses_tanggapan.php" method="POST">
                <?= csrf_field(); ?>
                <input type="hidden" name="complaint_id" value="<?= (int)$a['complaint_id'] ?>">
                <div class="ad-baris">
                    <div class="ad-field">
                        <label for="status-<?= (int)$a['complaint_id'] ?>">Status</label>
                        <select id="status-<?= (int)$a['complaint_id'] ?>" name="status" required>
                            <?php foreach (COMPLAINT_STATUSES as $kode => $label): ?>
                                <option value="<?= h($kode) ?>" <?= $a['complaint_status'] === $kode ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="ad-field ad-lebar">
                        <label for="tanggapan-<?= (int)$a['complaint_id'] ?>">Tanggapan</label>
                        <textarea id="tanggapan-<?= (int)$a['complaint_id'] ?>" name="tanggapan" rows="3" maxlength="2000" required><?= h((string)($a['staff_response'] ?? '')) ?></textarea>
                    </div>
                </div>
                <div class="ad-bawah">
                    <?php if (!empty($a['handled_at'])): ?><small>Terakhir ditanggapi <?= h(tglJamIndo($a['handled_at'])) ?></small><?php else: ?><span></span><?php endif; ?>
                    <button class="ad-btn" type="submit">Simpan Tanggapan</button>
                </div>
            </form>
        </article>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../../includes/panel_footer.php'; ?>
