<?php require_once __DIR__ . '/cart_functions.php'; ?>
<nav class="navbar">
    <div class="container navbar-container">
        <!-- Logo -->
        <a href="<?= BASE_URL ?>/index.php" class="logo">Camp<span>Go.</span></a>
        <!-- Menu Navigasi -->
        <ul class="nav-menu">
            <li><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
            <li><a href="<?= BASE_URL ?>/customer/katalog.php">Katalog</a></li>
            <li><a href="<?= BASE_URL ?>/customer/artikel.php">Artikel</a></li>
            <li><a href="<?= BASE_URL ?>/index.php#tentang">Tentang Kami</a></li>
            <li><a href="<?= BASE_URL ?>/index.php#kontak">Kontak</a></li>
        </ul>
        <!-- Tombol Login / Akun -->
        <div class="nav-button" style="flex-wrap:wrap">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (cgCartOwner() > 0): ?>
                    <a href="<?= h(url('customer/cart/index.php')) ?>" class="btn-login" aria-label="Keranjang, <?= cgCartCount() ?> unit atau paket" title="Keranjang sewa" style="display:inline-flex;align-items:center;gap:5px;white-space:nowrap">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h2l2.5 13h13L22 7H5"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                        <?= cgCartCount() ?>
                    </a>
                <?php endif; ?>
                <?php
                $navRole = $_SESSION['role'] ?? '';
                $navNama = $_SESSION['full_name'] ?? 'Akun Saya';
                $navHuruf = function_exists('mb_substr')
                    ? mb_strtoupper(mb_substr($navNama, 0, 1, 'UTF-8'), 'UTF-8')
                    : strtoupper(substr($navNama, 0, 1));
                $navPeran = ['staff' => 'Staff', 'admin' => 'Admin'][$navRole] ?? 'Pelanggan';
                ?>
                <details class="nav-user">
                    <summary class="nav-user-btn">
                        <span class="nav-avatar" aria-hidden="true"><?= h($navHuruf) ?></span>
                        <span class="nav-user-nama"><?= h($navNama) ?></span>
                        <span class="nav-caret" aria-hidden="true"></span>
                    </summary>

                    <div class="nav-user-menu">
                        <div class="nav-user-head">
                            <strong><?= h($navNama) ?></strong>
                            <span><?= h($navPeran) ?></span>
                        </div>

                        <?php if ($navRole === 'staff' || $navRole === 'admin'): ?>
                            <a href="<?= BASE_URL ?>/<?= $navRole === 'admin' ? 'admin/index.php' : 'staff/index.php' ?>">Dashboard <?= h($navPeran) ?></a>
                            <a href="<?= BASE_URL ?>/staff/profile.php">Profil Saya</a>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>/customer/index.php">Akun Saya</a>
                            <a href="<?= BASE_URL ?>/customer/history/index.php">Riwayat Sewa</a>
                            <a href="<?= BASE_URL ?>/customer/profile.php">Profil</a>
                            <a href="<?= BASE_URL ?>/customer/pass.php">Digital Rental Pass</a>
                            <a href="<?= BASE_URL ?>/customer/aduan/index.php">Aduan</a>
                        <?php endif; ?>

                        <a class="nav-logout" href="<?= BASE_URL ?>/customer/logout.php">Keluar</a>
                    </div>
                </details>

                <script>
                    // Tutup menu akun saat klik di luar atau tekan Esc
                    document.addEventListener('click', function (e) {
                        document.querySelectorAll('details.nav-user[open]').forEach(function (d) {
                            if (!d.contains(e.target)) { d.removeAttribute('open'); }
                        });
                    });
                    document.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape') {
                            document.querySelectorAll('details.nav-user[open]').forEach(function (d) { d.removeAttribute('open'); });
                        }
                    });
                </script>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/customer/login.php" class="btn-login">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
