<?php
// =================================
// CAMPGO - PROFIL STAFF / ADMIN (Frontend 1 / Naila)
// Isi: data akun, tugas hari ini, aktivitas terbaru, dan ganti password.
// Staff dan Admin memakai halaman yang sama (Admin otomatis boleh, Master Doc 2.3).
// Ganti password memakai handler Backend 2: customer/proses_ganti_password.php.
// =================================
require_once __DIR__ . '/../includes/panel_functions.php';
require_once __DIR__ . '/../includes/profil_functions.php';
require_once __DIR__ . '/../includes/tampilan_functions.php';

requireRole('staff');

$user = dbFetchOne($conn, 'SELECT full_name, email, phone, role, created_at FROM users WHERE user_id = ?', 'i', [currentUserId()]);
$tugas = profilTugasHariIni($conn);

try {
    $aktivitas = dbFetchAll($conn, 'SELECT action, target_table, target_id, description, created_at
                                    FROM activity_logs WHERE user_id = ?
                                    ORDER BY created_at DESC, log_id DESC LIMIT 10', 'i', [currentUserId()]);
} catch (Throwable $e) {
    $aktivitas = [];
}

$huruf = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr((string)$user['full_name'], 0, 1, 'UTF-8'), 'UTF-8')
    : strtoupper(substr((string)$user['full_name'], 0, 1));

$panelTitle = 'Profil Saya';
$activeMenu = 'profil';
$extraCss = ['profil.css'];

include __DIR__ . '/../includes/panel_header.php';
?>

<?= flash_render(); ?>

<div class="pf-wrap">

    <div class="pf-atas">
        <div class="pf-avatar" aria-hidden="true"><?= h($huruf) ?></div>
        <div>
            <h2><?= h($user['full_name']) ?></h2>
            <p><?= h(ucfirst($user['role'])) ?> CampGo<?php if ($user['created_at']): ?> &middot; bergabung <?= h(tglIndo($user['created_at'])) ?><?php endif; ?></p>
        </div>
    </div>

    <div class="pf-dua">

        <div class="pf-kolom">
            <section class="pf-panel">
                <h2>Data akun</h2>
                <dl class="pf-fakta">
                    <div><dt>Nama</dt><dd><?= h($user['full_name']) ?></dd></div>
                    <div><dt>Email</dt><dd><?= h($user['email']) ?></dd></div>
                    <div><dt>Telepon</dt><dd><?= h($user['phone'] ?: '-') ?></dd></div>
                    <div><dt>Peran</dt><dd><?= h(ucfirst($user['role'])) ?></dd></div>
                </dl>
                <p class="pf-sub">Untuk mengubah nama, email, atau peran, hubungi admin.</p>
            </section>

            <section class="pf-panel">
                <h2>Ganti password</h2>
                <form action="<?= h(url('customer/proses_ganti_password.php')) ?>" method="POST">
                    <?= csrf_field(); ?>
                    <div class="pf-field">
                        <label for="password_lama">Password lama</label>
                        <input type="password" id="password_lama" name="password_lama" autocomplete="current-password" required>
                    </div>
                    <div class="pf-field">
                        <label for="password_baru">Password baru</label>
                        <input type="password" id="password_baru" name="password_baru" minlength="8" maxlength="72" autocomplete="new-password" required>
                        <span class="pf-hint">Minimal 8 karakter.</span>
                    </div>
                    <div class="pf-field">
                        <label for="password_ulang">Ulangi password baru</label>
                        <input type="password" id="password_ulang" name="password_ulang" minlength="8" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <button class="pf-btn" type="submit">Ganti Password</button>
                </form>
            </section>
        </div>

        <div class="pf-kolom">
            <section class="pf-panel">
                <h2>Tugas hari ini</h2>
                <ul class="pf-daftar">
                    <?php foreach ($tugas as $t): ?>
                        <li>
                            <a href="<?= h(url($t[2])) ?>"><?= h($t[0]) ?></a>
                            <strong class="<?= $t[1] > 0 ? 'pf-aktif' : '' ?>"><?= (int)$t[1] ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="pf-panel">
                <h2>Aktivitas terbaru</h2>
                <?php if ($aktivitas): ?>
                    <ul class="pf-log">
                        <?php foreach ($aktivitas as $a): ?>
                            <li>
                                <span class="pf-log-aksi"><?= h(profilLabelAksi($a['action'])) ?><?= $a['target_table'] ? ' &middot; ' . h($a['target_table']) . ($a['target_id'] ? ' #' . (int)$a['target_id'] : '') : '' ?></span>
                                <?php if (trim((string)$a['description']) !== ''): ?>
                                    <span class="pf-log-ket"><?= h($a['description']) ?></span>
                                <?php endif; ?>
                                <small><?= h(tglJamIndo($a['created_at'], true)) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="pf-kosong">Belum ada aktivitas tercatat.</p>
                <?php endif; ?>
            </section>
        </div>

    </div>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
