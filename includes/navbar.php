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
                <a href="<?= BASE_URL ?>/<?= h(($_SESSION['role'] ?? '') === 'staff' ? 'staff/index.php' : (($_SESSION['role'] ?? '') === 'admin' ? 'admin/index.php' : 'customer/index.php')) ?>" class="btn-login">
                    <?= h($_SESSION['full_name'] ?? 'Akun Saya') ?>
                </a>
                <a href="<?= BASE_URL ?>/customer/logout.php" class="btn-login">Logout</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/customer/login.php" class="btn-login">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
