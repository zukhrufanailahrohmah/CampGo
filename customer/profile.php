<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/artikel_functions.php';

requireRole('customer');

$user = dbFetchOne($conn, 'SELECT full_name, email, phone, address, created_at FROM users WHERE user_id = ?', 'i', [currentUserId()]);
$old = pull_old();

$huruf = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr((string)$user['full_name'], 0, 1, 'UTF-8'), 'UTF-8')
    : strtoupper(substr((string)$user['full_name'], 0, 1));

$pageTitle = 'Profil - CampGo';
$extraCss = ['katalog.css', 'akun.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>
<main class="kt-page ak-page">
    <div class="container kt-body">

        <nav class="kt-crumb" aria-label="Navigasi halaman">
            <a href="<?= h(url('customer/index.php')) ?>">Akun Saya</a>
            <span>/</span>
            <strong>Profil</strong>
        </nav>

        <div class="ak-ringkas">
            <div class="ak-avatar" aria-hidden="true"><?= h($huruf); ?></div>
            <div>
                <h1>Profil Saya</h1>
                <p><?= h($user['email']); ?><?php if ($user['created_at']): ?> &middot; Anggota sejak <?= h(atTanggal($user['created_at'])); ?><?php endif; ?></p>
            </div>
        </div>

        <?= flash_render(); ?>

        <div class="ak-cols">

            <form class="ak-card" action="proses_profile.php" method="POST">
                <?= csrf_field(); ?>
                <h2>Data pribadi</h2>
                <p class="ak-note">Data ini dipakai untuk kontak saat pengambilan atau pengantaran barang.</p>

                <div class="ak-field">
                    <label for="email">Email (tidak dapat diubah)</label>
                    <input type="email" id="email" value="<?= h($user['email']); ?>" disabled>
                </div>
                <div class="ak-field">
                    <label for="full_name">Nama Lengkap</label>
                    <input type="text" id="full_name" name="full_name" maxlength="120" autocomplete="name" value="<?= h($old['full_name'] ?? $user['full_name']); ?>" required>
                </div>
                <div class="ak-field">
                    <label for="phone">Nomor Telepon</label>
                    <input type="text" id="phone" name="phone" maxlength="25" inputmode="tel" autocomplete="tel" value="<?= h($old['phone'] ?? $user['phone']); ?>" required>
                </div>
                <div class="ak-field">
                    <label for="address">Alamat</label>
                    <textarea id="address" name="address" rows="3" autocomplete="street-address" required><?= h($old['address'] ?? $user['address']); ?></textarea>
                </div>

                <button class="ak-btn" type="submit">Simpan Perubahan</button>
            </form>

            <form class="ak-card" action="proses_ganti_password.php" method="POST">
                <?= csrf_field(); ?>
                <h2>Ganti password</h2>
                <p class="ak-note">Gunakan password baru yang belum pernah kamu pakai.</p>

                <div class="ak-field">
                    <label for="password_lama">Password Lama</label>
                    <input type="password" id="password_lama" name="password_lama" autocomplete="current-password" required>
                </div>
                <div class="ak-field">
                    <label for="password_baru">Password Baru</label>
                    <input type="password" id="password_baru" name="password_baru" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <span class="ak-hint">Minimal 8 karakter.</span>
                </div>
                <div class="ak-field">
                    <label for="password_ulang">Ulangi Password Baru</label>
                    <input type="password" id="password_ulang" name="password_ulang" minlength="8" maxlength="72" autocomplete="new-password" required>
                </div>

                <button class="ak-btn" type="submit">Ganti Password</button>
            </form>

        </div>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
