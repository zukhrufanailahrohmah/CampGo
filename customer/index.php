<?php
require_once __DIR__ . '/../includes/auth.php';

requireRole('customer');

$pageTitle = 'Akun Saya - CampGo';
$extraCss = ['katalog.css', 'akun.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>
<main class="kt-page ak-page">

    <section class="kt-head">
        <div class="container">
            <h1>Halo, <?= h($_SESSION['full_name']); ?>!</h1>
            <p>Selamat datang di layanan persewaan alat camping!</p>
        </div>
    </section>

    <div class="container kt-body">

        <?= flash_render(); ?>

        <div class="ak-menu">
            <div class="ak-tile">
                <h3>Sewa Alat</h3>
                <p>Pilih perlengkapan atau paket dan buat reservasi.</p>
                <a class="kt-btn" href="booking/form.php">Buat Reservasi</a>
            </div>
            <div class="ak-tile">
                <h3>Riwayat Sewa</h3>
                <p>Lihat status booking, pembayaran, dan Digital Rental Pass.</p>
                <a class="kt-btn kt-btn-outline" href="history/index.php">Lihat Riwayat</a>
            </div>
            <div class="ak-tile">
                <h3>Profil</h3>
                <p>Ubah data pribadi dan password.</p>
                <a class="kt-btn kt-btn-outline" href="profile.php">Edit Profil</a>
            </div>
            <div class="ak-tile">
                <h3>Digital Rental Pass</h3>
                <p>Tunjukkan kode booking saat pengambilan barang.</p>
                <a class="kt-btn kt-btn-outline" href="pass.php">Buka Pass</a>
            </div>
        </div>

        <p class="kt-catatan">Belum tahu mau sewa apa? Lihat dulu
            <a href="<?= h(url('customer/katalog.php')) ?>">katalog perlengkapan</a>.</p>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
