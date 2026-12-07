<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/booking_service.php';
require_once __DIR__ . '/../../includes/riwayat_functions.php';

requireRole('customer');
$riwayat = riwayatBooking($conn, currentUserId());

$pageTitle = 'Riwayat Sewa - CampGo';
$extraCss = ['katalog.css', 'akun.css', 'riwayat.css'];
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<main class="kt-page ak-page rw-page">

    <section class="kt-head">
        <div class="container">
            <h1>Riwayat sewa</h1>
            <p>Pantau status booking, pembayaran, pembatalan, dan perpanjangan sewamu di sini.</p>
            <a class="btn-primary" href="../booking/form.php">+ Reservasi Baru</a>
        </div>
    </section>

    <div class="container kt-body">
        <?= flash_render(); ?>

        <?php if (!$riwayat): ?>
            <div class="kt-kosong">
                <p>Belum ada reservasi. Pilih perlengkapan di katalog, lalu buat reservasi pertamamu.</p>
                <a class="kt-btn" href="<?= h(url('customer/katalog.php')) ?>">Lihat katalog</a>
            </div>
        <?php else: ?>
            <div class="rw-list">
                <?php foreach ($riwayat as $r): ?>
                    <article class="rw-item">
                        <div>
                            <a class="rw-kode-link" href="detail.php?code=<?= urlencode($r['booking_code']); ?>"><?= h($r['booking_code']); ?></a>
                            <p class="rw-meta"><?= tglIndo($r['start_date'], true); ?> - <?= tglIndo($r['end_date'], true); ?></p>
                            <p class="rw-meta"><?= h(label_status('pickup', $r['pickup_method'])); ?></p>
                        </div>

                        <div>
                            <div class="rw-total"><?= rupiah($r['total_amount']); ?></div>
                            <div class="rw-badges">
                                <?= badge('booking', $r['booking_status']); ?>
                                <?= badge('payment', $r['payment_status']); ?>
                            </div>
                            <div class="rw-badges">
                                <?= rwPengajuan('Pembatalan', $r['cancellation_status'] ?? null); ?>
                                <?= rwPengajuan('Perpanjangan', $r['extension_status'] ?? null); ?>
                            </div>
                        </div>

                        <a class="kt-btn kt-btn-outline" href="detail.php?code=<?= urlencode($r['booking_code']); ?>">Lihat detail</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
