<?php
// Digital Rental Pass. Bisa dibuka tanpa login: masukkan kode booking + email/telepon.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/riwayat_functions.php';
require_once __DIR__ . '/../includes/booking_service.php';

$kode = trim($_REQUEST['code'] ?? '');
$kontak = trim($_POST['kontak'] ?? '');
$pass = null;
$dicoba = false;

if ($kode !== '') {
    $loginId = (isLoggedIn() && ($_SESSION['role'] ?? '') === 'customer') ? currentUserId() : null;

    // Pembatasan tebak-tebakan kode: maks. 8 percobaan tamu per 10 menit (per session)
    $_SESSION['pass_tries'] = array_filter($_SESSION['pass_tries'] ?? [], fn($t) => $t > time() - 600);
    $bolehCoba = $loginId !== null || count($_SESSION['pass_tries']) < 8;

    if ($loginId !== null || $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$bolehCoba) {
            flash('error', 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.');
        } else {
            if ($loginId === null) {
                if (!csrf_valid()) {
                    flash('error', 'Sesi formulir kedaluwarsa. Silakan coba lagi.');
                    redirect('customer/pass.php');
                }
                $_SESSION['pass_tries'][] = time();
            }
            $dicoba = true;
            $pass = ambilPass($conn, $kode, $kontak, $loginId);
        }
    }
}

$pageTitle = 'Digital Rental Pass - CampGo';
$extraCss = ['katalog.css', 'akun.css', 'riwayat.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>
<main class="kt-page ak-page rw-page">

    <section class="kt-head">
        <div class="container">
            <h1>Digital Rental Pass</h1>
            <p>Kartu pengambilan barang. Tunjukkan ke staf CampGo saat serah terima.</p>
        </div>
    </section>

    <div class="container kt-body">
        <?= flash_render(); ?>

<?php if ($pass): $b = $pass['booking']; ?>
        <div class="rw-pass">
            <div class="rw-pass-top">
                <span class="rw-pass-logo">Camp<span>Go.</span></span>
                <span>Digital Rental Pass</span>
            </div>

            <div class="rw-pass-body">
                <p class="rw-muted rw-center">Tunjukkan kartu ini ke staf CampGo saat pengambilan barang</p>
                <div class="rw-kode"><?= h($b['booking_code']); ?></div>
                <p class="rw-center">Kode verifikasi: <span class="rw-verif"><?= h($pass['kode_verifikasi']); ?></span>
                   <span class="rw-muted">(pengganti QR, versi dummy)</span></p>
            </div>

            <div class="rw-pass-body rw-pass-bawah">
                <dl class="rw-info">
                    <div><dt>Nama</dt><dd><?= h($b['customer_name']); ?></dd></div>
                    <div><dt>Telepon</dt><dd><?= h($b['customer_phone']); ?></dd></div>
                    <div><dt>Periode sewa</dt><dd><?= tglIndo($b['start_date']); ?> s/d <?= tglIndo($b['end_date']); ?></dd></div>
                    <div><dt>Pengambilan</dt><dd><?= h(label_status('pickup', $b['pickup_method'])); ?></dd></div>
                    <?php if ($pass['delivery'] && $pass['delivery']['delivery_schedule']): ?>
                        <div><dt>Jadwal</dt><dd><?= h(tglJamIndo($pass['delivery']['delivery_schedule'])); ?></dd></div>
                    <?php endif; ?>
                </dl>

                <div class="rw-scroll"><table class="rw-tbl">
                    <tr><th>Checklist serah terima</th><th class="rw-num">Jumlah</th></tr>
                    <?php foreach ($pass['paket'] as $p): ?>
                        <tr><td><strong>Paket <?= h($p['package_name']); ?></strong></td><td class="rw-num">x<?= (int)$p['quantity']; ?></td></tr>
                        <?php foreach ($pass['isi_paket'] as $ip) { if ($ip['booking_package_id'] == $p['booking_package_id']) { ?>
                        <tr><td>&#9744; <?= h($ip['equipment_name']); ?></td><td class="rw-num"><?= (int)$ip['quantity']; ?></td></tr>
                        <?php } } ?>
                    <?php endforeach; ?>
                    <?php foreach ($pass['barang_satuan'] as $it): ?>
                        <tr><td>&#9744; <?= h($it['equipment_name']); ?></td><td class="rw-num"><?= (int)$it['quantity']; ?></td></tr>
                    <?php endforeach; ?>
                </table></div>

                <p class="rw-muted">Bawa kartu identitas asli sebagai jaminan. Kartu dikembalikan setelah barang diperiksa.</p>
            </div>
        </div>

        <div class="rw-aksi-pass rw-no-print">
            <button type="button" class="kt-btn" onclick="window.print()">Cetak Pass</button>
            <?php if (isLoggedIn() && ($_SESSION['role'] ?? '') === 'customer'): ?>
                <a class="kt-btn kt-btn-outline" href="history/index.php">Kembali ke riwayat</a>
            <?php endif; ?>
        </div>
        <p class="rw-muted rw-center rw-no-print">Di jendela cetak, pilih &quot;Simpan sebagai PDF&quot; kalau ingin menyimpan pass ini.</p>

        <?php if ($b['pickup_method'] === 'doorstep_delivery'): ?>
            <?= rwKartuBantuan($conn, $b['booking_code']) ?>
        <?php endif; ?>
<?php else: ?>
        <div class="rw-formpass">
        <?php if ($dicoba): ?>
            <div class="flash flash-error">Pass tidak ditemukan. Pastikan kode booking dan email/nomor telepon benar, dan booking sudah terkonfirmasi.</div>
        <?php endif; ?>
        <form class="ak-card" method="POST" action="pass.php">
            <?= csrf_field(); ?>
            <h2>Cari pass</h2>
            <p class="ak-note">Masukkan kode booking dan email atau nomor telepon yang kamu pakai saat reservasi.</p>
            <div class="ak-field"><label for="code">Kode booking</label>
                <input type="text" id="code" name="code" value="<?= h($kode); ?>" placeholder="CG-261121-ABCDE" required></div>
            <div class="ak-field"><label for="kontak">Email atau nomor telepon</label>
                <input type="text" id="kontak" name="kontak" value="<?= h($kontak); ?>" required></div>
            <button class="ak-btn" type="submit">Tampilkan Pass</button>
        </form>
        </div>
<?php endif; ?>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
