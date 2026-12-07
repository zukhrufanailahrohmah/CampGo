<?php
// =================================
// CAMPGO - ADUAN CUSTOMER (Frontend 1 / Naila)
// Form dan daftar aduan. Data dan validasi: includes/complaint_service.php (Backend 2).
// Form dikirim ke proses_aduan.php: booking_code, subject, message.
// =================================
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/booking_service.php';
require_once __DIR__ . '/../../includes/complaint_service.php';
require_once __DIR__ . '/../../includes/riwayat_functions.php';

requireRole('customer');

$old = pull_old();
$booking = riwayatBooking($conn, currentUserId());
$aduan = daftarAduan($conn, currentUserId());
$dipilih = (string)($old['booking_code'] ?? ($_GET['code'] ?? ''));

$pageTitle = 'Aduan - CampGo';
$extraCss = ['katalog.css', 'akun.css', 'riwayat.css', 'aduan.css'];
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<main class="kt-page ak-page rw-page">

    <section class="kt-head">
        <div class="container">
            <h1>Aduan</h1>
            <p>Ada kendala dengan pengantaran, barang, atau pembayaran? Sampaikan di sini dan staf CampGo akan menanggapi.</p>
        </div>
    </section>

    <div class="container kt-body">
        <?= flash_render(); ?>

        <div class="ad-kolom">

            <section>
                <h2 class="rw-h2 ad-h2">Kirim aduan baru</h2>
                <?php if (!$booking): ?>
                    <div class="kt-kosong">
                        <p>Aduan dikaitkan dengan booking. Kamu belum punya booking, jadi belum bisa mengirim aduan.</p>
                        <a class="kt-btn" href="<?= h(url('customer/katalog.php')) ?>">Lihat katalog</a>
                    </div>
                <?php else: ?>
                    <form class="ak-card" action="proses_aduan.php" method="POST">
                        <?= csrf_field(); ?>
                        <div class="ak-field">
                            <label for="booking_code">Booking terkait</label>
                            <select id="booking_code" name="booking_code" required>
                                <option value="">Pilih booking</option>
                                <?php foreach ($booking as $r): ?>
                                    <option value="<?= h($r['booking_code']) ?>" <?= $dipilih === $r['booking_code'] ? 'selected' : '' ?>>
                                        <?= h($r['booking_code']) ?> &middot; <?= h(tglIndo($r['start_date'], true)) ?> - <?= h(tglIndo($r['end_date'], true)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="ak-field">
                            <label for="subject">Judul aduan</label>
                            <input type="text" id="subject" name="subject" minlength="3" maxlength="150" placeholder="Contoh: Pengantaran terlambat" value="<?= h($old['subject'] ?? '') ?>" required>
                        </div>
                        <div class="ak-field">
                            <label for="message">Isi aduan</label>
                            <textarea id="message" name="message" rows="5" minlength="10" maxlength="2000" placeholder="Ceritakan kendalanya selengkap mungkin" required><?= h($old['message'] ?? '') ?></textarea>
                            <span class="ak-hint">10 sampai 2000 karakter.</span>
                        </div>
                        <button class="ak-btn" type="submit">Kirim Aduan</button>
                    </form>
                <?php endif; ?>
            </section>

            <section>
                <h2 class="rw-h2 ad-h2">Aduan saya</h2>
                <?php if (!$aduan): ?>
                    <div class="kt-kosong"><p>Belum ada aduan yang kamu kirim.</p></div>
                <?php else: ?>
                    <?php foreach ($aduan as $a): ?>
                        <article class="rw-kartu rw-pengajuan ad-st-<?= h($a['complaint_status']) ?>">
                            <div class="rw-kartu-kepala">
                                <h3><?= h($a['subject']) ?></h3>
                                <span class="ad-status ad-status-<?= h($a['complaint_status']) ?>"><?= h(COMPLAINT_STATUSES[$a['complaint_status']] ?? $a['complaint_status']) ?></span>
                            </div>
                            <p class="rw-muted">Booking <?= h($a['booking_code']) ?> &middot; dikirim <?= h(tglJamIndo($a['created_at'])) ?></p>
                            <p><?= nl2br(h($a['message'])) ?></p>
                            <?php if (!empty($a['staff_response'])): ?>
                                <div class="rw-catatan rw-catatan-ok">
                                    <strong>Tanggapan staf</strong><?php if (!empty($a['handled_at'])): ?> <span class="rw-muted">(<?= h(tglJamIndo($a['handled_at'])) ?>)</span><?php endif; ?><br>
                                    <?= nl2br(h($a['staff_response'])) ?>
                                </div>
                            <?php else: ?>
                                <div class="rw-catatan">Belum ada tanggapan dari staf.</div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

        </div>
    </div>
</main>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
