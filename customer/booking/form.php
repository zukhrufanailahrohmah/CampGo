<?php
// CAMPGO - Checkout reservasi (Frontend 2). Kontrak Backend Irul tetap dipakai.
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/cart_functions.php';
require_once __DIR__ . '/../../includes/katalog_functions.php';
require_once __DIR__ . '/../../config/payment.php';
requireRole('customer');
$barang = dbFetchAll($conn, "SELECT e.equipment_id, e.equipment_name, e.price_per_day, e.image_path, c.category_name
    FROM equipment e JOIN categories c ON c.category_id = e.category_id
    WHERE e.item_status = 'available' ORDER BY c.category_name, e.equipment_name");
$paket = dbFetchAll($conn, "SELECT package_id, package_name, description, price_per_day, image_path FROM packages
    WHERE package_status = 'active' ORDER BY package_name");
$user = dbFetchOne($conn, 'SELECT full_name, phone, address FROM users WHERE user_id = ?', 'i', [currentUserId()]);
$old = pull_old();
$val = fn($k, $d = '') => h($old[$k] ?? $d);
// Old input mengalahkan data awal, termasuk jika semua jumlah dikosongkan.
$fromCart = array_key_exists('from_cart', $old) ? $old['from_cart'] === '1' : ($_GET['from'] ?? '') === 'cart';
$selected = $fromCart ? cgCartRead() : ['items'=>[], 'packages'=>[]];
if (!$old && !$fromCart) {
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($id) $selected[($_GET['jenis'] ?? '') === 'paket' ? 'packages' : 'items'][$id] = 1;
}
foreach (['items','packages'] as $kind) {
    if (array_key_exists($kind, $old)) $selected[$kind] = is_array($old[$kind]) ? $old[$kind] : [];
}
$pickup = ($old['pickup_method'] ?? '') === 'doorstep_delivery' ? 'doorstep_delivery' : 'pickup_at_store';
$channel = $old['payment_channel'] ?? (($old['payment_method'] ?? '') === 'cash' ? 'cash' : '');
$channel = is_string($channel) && isset(PAYMENT_CHANNELS[$channel]) ? $channel : '';
$groups = [ ['key'=>'packages','title'=>'Paket camping','rows'=>$paket,'id'=>'package_id','name'=>'package_name','desc'=>'description'], ['key'=>'items','title'=>'Perlengkapan satuan','rows'=>$barang,'id'=>'equipment_id','name'=>'equipment_name','desc'=>'category_name'] ];
$missingSelection = false;
foreach ($groups as $g) {
    $known = array_column($g['rows'], $g['id']);
    foreach ($selected[$g['key']] as $id => $qty) {
        if ((int)$qty > 0 && !in_array((int)$id, array_map('intval', $known), true)) $missingSelection = true;
    }
}
$pageTitle = 'Reservasi - CampGo';
$extraCss = ['app-pages.css','katalog.css','reservasi.css'];
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<main class="cg-rent">
    <section class="cr-hero"><div class="container"><a href="<?= h(url('customer/katalog.php')) ?>">Katalog</a> / <a href="<?= h(url('customer/cart/index.php')) ?>">Keranjang</a> / Reservasi<h1>Reservasi perlengkapan</h1><p>Atur tanggal, perlengkapan, dan cara pembayaran untuk perjalananmu.</p></div></section>
    <div class="container cr-body">
        <?= flash_render() ?>
        <?php if ($fromCart): ?><p class="cr-notice">Pilihan dari keranjang sudah dimasukkan. Kamu masih bisa mengubah jumlah atau menambah barang di bawah.</p><?php endif; ?>
        <?php if ($missingSelection): ?><p class="cr-notice" role="alert">Ada pilihan lama yang tidak tersedia lagi dan tidak ditampilkan. Periksa kembali daftar perlengkapan sebelum mengirim reservasi.</p><?php endif; ?>
        <form class="cr-layout" id="form-booking" action="<?= h(url('customer/booking/proses_booking.php')) ?>" method="POST" data-stock-url="<?= h(url('customer/booking/cek_stok.php')) ?>" data-max-days="<?= MAX_RENTAL_DAYS ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="from_cart" value="<?= $fromCart ? '1' : '0' ?>">
            <div class="cr-main">
                <section class="cr-card"><div class="cr-section-head"><div><span class="cr-step">01 · PERIODE</span><h2>Tanggal penyewaan</h2><p>Tanggal mulai dan selesai dihitung, termasuk bila sama.</p></div></div>
                    <div class="cr-grid2"><label>Mulai sewa<input type="date" name="start_date" min="<?= date('Y-m-d') ?>" value="<?= $val('start_date') ?>" required></label><label>Selesai sewa<input type="date" name="end_date" min="<?= date('Y-m-d') ?>" value="<?= $val('end_date') ?>" required></label></div>
                    <p class="cr-small">Maksimal <?= MAX_RENTAL_DAYS ?> hari sewa.</p>
                </section>
                <section class="cr-card"><div class="cr-section-head"><div><span class="cr-step">02 · PILIHAN</span><h2>Perlengkapan dan paket</h2><p>Atur jumlah unit. Nol berarti tidak disewa.</p></div><a class="cr-link" href="<?= h(url('customer/cart/index.php')) ?>">Lihat keranjang</a></div>
                    <label class="cr-search-label" for="cr-search">Cari pilihan</label><input type="search" id="cr-search" placeholder="Cari perlengkapan atau paket...">
                    <?php if (!$barang && !$paket): ?><p class="cr-notice">Belum ada perlengkapan atau paket yang tersedia.</p><?php endif; ?>
                    <?php foreach ($groups as $g): if (!$g['rows']) continue; ?>
                        <h3 class="cr-group-title"><?= h($g['title']) ?></h3>
                        <?php foreach ($g['rows'] as $row): $id = (int)$row[$g['id']]; $qty = filter_var($selected[$g['key']][$id] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>MAX_QTY_PER_ITEM]]); $qty = $qty === false ? 0 : $qty; ?>
                        <article class="cr-product" data-product="<?= h($row[$g['name']].' '.$row[$g['desc']]) ?>">
                            <div class="cr-thumb"><?= ktFotoHtml($row['image_path'] ?? '', $row[$g['name']]) ?></div>
                            <div class="cr-item-info"><h3><?= h($row[$g['name']]) ?></h3><p><?= h($row[$g['desc']]) ?></p><strong><?= h(rupiah($row['price_per_day'])) ?> <span>/ hari</span></strong></div>
                            <div class="cr-stepper"><button type="button" data-delta="-1" aria-label="Kurangi <?= h($row[$g['name']]) ?>">−</button><input class="cr-qty" type="number" min="0" max="<?= MAX_QTY_PER_ITEM ?>" name="<?= h($g['key']) ?>[<?= $id ?>]" value="<?= $qty ?>" aria-label="Jumlah <?= h($row[$g['name']]) ?>" data-name="<?= h($row[$g['name']]) ?>"><button type="button" data-delta="1" aria-label="Tambah <?= h($row[$g['name']]) ?>">+</button></div>
                        </article>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                    <p id="cr-no-results" class="cr-small" hidden>Tidak ada pilihan yang cocok.</p>
                </section>
                <section class="cr-card"><div class="cr-section-head"><div><span class="cr-step">03 · KONTAK</span><h2>Data pemesan dan pengambilan</h2><p>Pastikan informasi dapat dihubungi staf CampGo.</p></div></div>
                    <div class="cr-grid2"><label>Nama pemesan<input type="text" name="customer_name" maxlength="120" minlength="2" value="<?= $val('customer_name', $user['full_name'] ?? '') ?>" required></label><label>Nomor telepon<input type="tel" name="customer_phone" maxlength="25" value="<?= $val('customer_phone', $user['phone'] ?? '') ?>" required></label></div>
                    <fieldset class="cr-fieldset"><legend>Metode pengambilan</legend><div class="cr-grid2">
                        <label class="cr-option"><input type="radio" name="pickup_method" value="pickup_at_store" <?= $pickup === 'pickup_at_store' ? 'checked' : '' ?> required><span><strong>Ambil di toko</strong><small>Ambil sendiri sesuai jadwal.</small></span></label>
                        <label class="cr-option"><input type="radio" name="pickup_method" value="doorstep_delivery" <?= $pickup === 'doorstep_delivery' ? 'checked' : '' ?> required><span><strong>Diantar staf</strong><small>Biaya antar <?= h(rupiah(DELIVERY_FEE)) ?></small></span></label>
                    </div></fieldset>
                    <div id="row-alamat"><label>Alamat pengantaran<textarea name="delivery_address" rows="3" placeholder="Alamat lengkap dan patokan"><?= $val('delivery_address', $user['address'] ?? '') ?></textarea></label><p class="cr-small">Wajib untuk pengantaran.</p></div>
                    <label>Catatan (opsional)<textarea name="customer_notes" rows="3" placeholder="Informasi tambahan untuk staf"><?= $val('customer_notes') ?></textarea></label>
                </section>
                <section class="cr-card"><div class="cr-section-head"><div><span class="cr-step">04 · PEMBAYARAN</span><h2>Metode pembayaran</h2><p>Pilih satu metode. Pembayaran bersifat simulasi (dummy).</p></div></div>
                    <fieldset class="cr-fieldset"><legend class="cr-sr">Pilih kanal pembayaran</legend><div class="cr-grid2">
                    <?php foreach (PAYMENT_CHANNELS as $key => $p): ?>
                        <label class="cr-option"><input type="radio" name="payment_channel" value="<?= h($key) ?>" data-method="<?= h($p['method']) ?>" <?= $channel === $key ? 'checked' : '' ?> required><span><strong><?= h($p['label']) ?></strong><small><?= $p['method'] === 'cash' ? 'Dicatat oleh staf' : 'Unggah bukti setelah reservasi' ?></small></span></label>
                    <?php endforeach; ?>
                    </div></fieldset><input type="hidden" name="payment_method" value="<?= h(PAYMENT_CHANNELS[$channel]['method'] ?? 'transfer') ?>">
                </section>
            </div>
            <aside class="cr-card cr-summary"><h2>Ringkasan reservasi</h2><p class="cr-small">Estimasi resmi dari server setelah cek stok.</p>
                <div id="cr-selected" class="cr-selected"><p class="cr-small">Belum ada pilihan.</p></div>
                <div class="cr-summary-line"><span>Durasi sewa</span><strong id="cr-days">—</strong></div>
                <div class="cr-summary-line"><span>Subtotal</span><strong id="cr-subtotal">—</strong></div>
                <div class="cr-summary-line"><span>Biaya antar</span><strong id="cr-delivery">—</strong></div>
                <div class="cr-total"><span>Estimasi total</span><strong id="cr-total">—</strong></div>
                <button class="cr-btn cr-outline cr-full" type="button" id="btn-cek-stok">Cek ketersediaan & biaya</button>
                <div id="hasil-stok" class="cr-stock" role="status" aria-live="polite"></div>
                <button class="cr-btn cr-primary cr-full" type="submit" <?= !$barang && !$paket ? 'disabled' : '' ?>>Kirim reservasi →</button>
                <p class="cr-small">Harga dan stok diperiksa kembali saat reservasi disimpan. Barang belum dipesan sebelum reservasi berhasil.</p>
                <noscript><p>JavaScript tidak aktif. Estimasi AJAX tidak tersedia; server tetap memvalidasi reservasi.</p></noscript>
            </aside>
        </form>
    </div>
</main>
<script src="<?= h(url('assets/js/reservasi.js')) ?>" defer></script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
