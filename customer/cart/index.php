<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/cart_functions.php';
require_once __DIR__ . '/../../includes/katalog_functions.php';
requireRole('customer');
if (cgCartOwner() <= 0) redirect('customer/katalog.php');
$cart = cgCartRead();
$rows = [];
$daily = 0;
$invalid = false;
foreach ($cart as $kind => $entries) {
    foreach ($entries as $id => $qty) {
        $p = cgCartProduct($conn, $kind, (int)$id);
        $available = $p && (int)$p['available'];
        $invalid = $invalid || !$available;
        if ($available) $daily += (float)$p['price_per_day'] * $qty;
        $rows[] = ['kind' => $kind, 'id' => (int)$id, 'qty' => $qty, 'product' => $p, 'available' => $available];
    }
}
$pageTitle = 'Keranjang Sewa - CampGo';
$extraCss = ['app-pages.css','katalog.css','reservasi.css'];
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<main class="cg-rent">
    <section class="cr-hero"><div class="container"><a href="<?= h(url('customer/katalog.php')) ?>">Katalog / Keranjang</a><h1>Keranjang sewa</h1><p>Siapkan perlengkapan untuk petualanganmu. Tanggal dan stok diperiksa saat reservasi.</p></div></section>
    <div class="container cr-body">
        <?= flash_render() ?>
        <?php if (!$rows): ?>
            <section class="cr-card cr-empty"><div class="cr-empty-icon" aria-hidden="true">🛒</div><h2>Keranjang masih kosong</h2><p>Jelajahi perlengkapan dan paket camping untuk mulai menyewa.</p><a class="cr-btn cr-primary" href="<?= h(url('customer/katalog.php')) ?>">Jelajahi katalog</a></section>
        <?php else: ?>
        <div class="cr-layout">
            <section class="cr-card"><div class="cr-section-head"><div><h2>Perlengkapan pilihan</h2><p><?= count($rows) ?> jenis pilihan dalam keranjang</p></div><a class="cr-link" href="<?= h(url('customer/katalog.php')) ?>">+ Tambah pilihan</a></div>
            <?php foreach ($rows as $r): $p = $r['product']; ?>
                <article class="cr-cart-row">
                    <div class="cr-thumb"><?= ktFotoHtml($p['image_path'] ?? '', $p['nama'] ?? 'Barang tidak tersedia') ?></div>
                    <div class="cr-item-info"><span class="cr-tag"><?= $r['kind'] === 'packages' ? 'Paket toko' : 'Perlengkapan' ?></span><h3><?= h($p['nama'] ?? 'Barang tidak ditemukan') ?></h3><?php if ($r['available']): ?><p><?= h(rupiah($p['price_per_day'])) ?> / hari</p><?php else: ?><p class="cr-error">Tidak tersedia. Hapus pilihan ini untuk melanjutkan.</p><?php endif; ?></div>
                    <form class="cr-cart-actions" action="<?= h(url('customer/cart/action.php')) ?>" method="post">
                        <?= csrf_field() ?><input type="hidden" name="kind" value="<?= h($r['kind']) ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <label class="cr-small" for="qty-<?= h($r['kind']) ?>-<?= $r['id'] ?>">Jumlah</label>
                        <input id="qty-<?= h($r['kind']) ?>-<?= $r['id'] ?>" class="cr-qty-input" type="number" name="qty" min="1" max="<?= MAX_QTY_PER_ITEM ?>" value="<?= (int)$r['qty'] ?>" required>
                        <?php if ($r['available']): ?><button class="cr-btn cr-outline cr-small" type="submit" name="action" value="update">Simpan</button><?php endif; ?>
                        <button class="cr-remove" type="submit" name="action" value="remove" formnovalidate>Hapus</button>
                    </form>
                </article>
            <?php endforeach; ?>
            </section>
            <aside class="cr-card cr-summary"><h2>Ringkasan keranjang</h2><div class="cr-summary-line"><span>Jumlah pilihan</span><strong><?= cgCartCount() ?> unit/paket</strong></div><div class="cr-total"><span>Estimasi per hari</span><strong><?= h(rupiah($daily)) ?></strong></div><p class="cr-small">Belum termasuk durasi sewa dan biaya antar. Keranjang tidak menahan stok.</p>
                <?php if (!$invalid): ?><a class="cr-btn cr-primary cr-full" href="<?= h(url('customer/booking/form.php?from=cart')) ?>">Lanjutkan reservasi →</a><?php else: ?><p class="cr-error" role="alert">Hapus pilihan yang tidak tersedia terlebih dahulu.</p><?php endif; ?>
                <a class="cr-btn cr-outline cr-full" href="<?= h(url('customer/katalog.php')) ?>">Lanjut pilih barang</a>
            </aside>
        </div>
        <?php endif; ?>
    </div>
</main>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
