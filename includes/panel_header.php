<?php
// =================================
// CAMPGO - HEADER + SIDEBAR PANEL STAFF/ADMIN
// Halaman yang memakai file ini harus mengisi dulu:
//   $panelTitle = "Judul Halaman";
//   $activeMenu = "dashboard";
//   $extraCss   = ['app-pages.css'];   (opsional)
// =================================

require_once __DIR__ . '/panel_functions.php';

$panelTitle = $panelTitle ?? 'Panel CampGo';
$activeMenu = $activeMenu ?? '';
$extraCss   = $extraCss ?? [];
$role       = $_SESSION['role'] ?? '';
$namaUser   = $_SESSION['full_name'] ?? 'Pengguna';

// Daftar menu: [key, label, path relatif BASE_URL]
$menuOperasional = [
    ['dashboard',    'Dashboard',    $role === 'admin' ? 'admin/index.php' : 'staff/index.php'],
    ['transaksi',    'Transaksi',    'staff/transactions/index.php'],
    ['pembatalan',   'Pembatalan',   'staff/cancellations/index.php'],
    ['perpanjangan', 'Perpanjangan', 'staff/extensions/index.php'],
    ['reschedule',   'Reschedule',   'staff/reschedules/index.php'],
    ['antar-jemput', 'Antar-Jemput', 'staff/deliveries/index.php'],
    ['pengembalian', 'Pengembalian', 'staff/returns/index.php'],
    ['inventaris',   'Inventaris',   $role === 'admin' ? 'admin/equipment/index.php?module=categories' : 'staff/manage.php?module=categories'],
    ['artikel',      'Artikel',      'staff/articles/index.php'],
    ['aduan',        'Aduan Customer', 'staff/complaints/index.php'],
    ['profil',       'Profil Saya',   'staff/profile.php'],
];

// Ikon SVG lokal; tidak membutuhkan CDN.
$pnIcons = [
    'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'transaksi' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M9 10h6M9 14h6M9 18h4"/>',
    'pembatalan' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-12 3 6 5m0-5-6 5"/>',
    'perpanjangan' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-9 3v6m-3-3h6"/>',
    'reschedule' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 2"/>',
    'antar-jemput' => '<path d="M2 5h12v12H2zm12 5h4l4 4v3h-8"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
    'pengembalian' => '<path d="m3 7 9-4 9 4v11l-9 4-9-4zM3 7l9 4 9-4M12 11v11m-4-8 3 3 5-5"/>',
    'inventaris' => '<path d="m3 7 9-4 9 4v11l-9 4-9-4zM3 7l9 4 9-4M12 11v11"/>',
    'artikel' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8m-8 4h8m-8 4h5"/>',
    'aduan' => '<path d="M21 11a8 8 0 0 1-8 8H8l-5 3 1-6a8 8 0 0 1-1-5 9 9 0 0 1 18 0Z"/><path d="M8 11h8m-8 4h5"/>',
    'profil' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
    'laporan' => '<path d="M3 3v18h18M7 17v-5m5 5V6m5 11V9"/>',
    'akun' => '<circle cx="9" cy="7" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 4v2"/>',
    'log' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2M4 3v5h5"/>'
];
$pnIcon = static function ($key) use ($pnIcons) {
    return '<svg width="19" height="19" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . ($pnIcons[$key] ?? '') . '</svg>';
};
$menuAdmin = [
    ['laporan', 'Laporan',        'admin/reports/index.php'],
    ['akun',    'Manajemen Akun', 'admin/users/index.php'],
    ['log',     'Log Aktivitas',  'admin/logs/index.php'],
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($panelTitle) ?> - CampGo</title>

    <!-- CSS Naila dimuat dulu agar font/gaya dasar ikut sama -->
    <link rel="stylesheet" href="<?= h(url('assets/css/style.css')) ?>">
    <!-- CSS tambahan milik halaman (mis. app-pages.css dari Mba Irul) -->
    <?php foreach ($extraCss as $css): ?>
        <link rel="stylesheet" href="<?= h(url('assets/css/' . $css)) ?>">
    <?php endforeach; ?>
    <!-- CSS panel (Nisa), dimuat terakhir -->
    <link rel="stylesheet" href="<?= h(url('assets/css/panel.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/panel.css') ?>">
</head>

<body class="pn-body">
    <a class="pn-skip" href="#pnContent">Lewati navigasi</a>

    <div class="pn-layout">

        <!-- SIDEBAR -->
        <aside class="pn-sidebar" id="pnSidebar">
            <a href="<?= h(url('index.php')) ?>" class="pn-logo">Camp<span>Go.</span></a>
            <p class="pn-role-label"><?= $role === 'admin' ? 'Panel Admin' : 'Panel Staff' ?></p>

            <nav class="pn-menu" aria-label="Navigasi panel">
                <?php foreach ($menuOperasional as [$key, $label, $path]): ?>
                    <a href="<?= h(url($path)) ?>"
                        class="<?= $activeMenu === $key ? 'active' : '' ?>" <?= $activeMenu === $key ? 'aria-current="page"' : '' ?>><?= $pnIcon($key) ?><span><?= h($label) ?></span></a>
                <?php endforeach; ?>

                <?php if ($role === 'admin'): ?>
                    <p class="pn-menu-title">Khusus Admin</p>
                    <?php foreach ($menuAdmin as [$key, $label, $path]): ?>
                        <a href="<?= h(url($path)) ?>"
                            class="<?= $activeMenu === $key ? 'active' : '' ?>" <?= $activeMenu === $key ? 'aria-current="page"' : '' ?>><?= $pnIcon($key) ?><span><?= h($label) ?></span></a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </nav>

            <a href="<?= h(url('customer/logout.php')) ?>" class="pn-logout">Keluar</a>
        </aside>

        <div class="pn-overlay" id="pnOverlay" aria-hidden="true"></div>

        <!-- KONTEN -->
        <div class="pn-main">

            <header class="pn-topbar">
                <button type="button" class="pn-burger" id="pnBurger" aria-label="Buka menu" aria-controls="pnSidebar" aria-expanded="false"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 6h18M3 12h18M3 18h18" />
                    </svg></button>
                <h1 class="pn-page-title"><?= h($panelTitle) ?></h1>
                <div class="pn-user"><span class="pn-avatar" aria-hidden="true"><?= h(strtoupper(substr($namaUser, 0, 1))) ?></span>
                    <div>
                        <span class="pn-user-name"><?= h($namaUser) ?></span>
                        <span class="pn-user-role"><?= h(ucfirst($role)) ?></span>
                    </div>
                </div>
            </header>

            <main class="pn-content" id="pnContent" tabindex="-1">