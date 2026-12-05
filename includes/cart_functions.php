<?php
// CAMPGO - Keranjang sewa (Frontend 2). Session per akun customer.
require_once __DIR__ . '/functions.php';

function cgCartOwner(): int {
    return ($_SESSION['role'] ?? '') === 'customer' ? (int)($_SESSION['user_id'] ?? 0) : 0;
}
function cgCartRead(): array {
    $owner = cgCartOwner();
    $cart = $owner > 0 ? ($_SESSION['cg_rental_cart'][$owner] ?? []) : [];
    return ['items' => $cart['items'] ?? [], 'packages' => $cart['packages'] ?? []];
}
function cgCartWrite(array $cart): void {
    if (cgCartOwner() > 0) {
        $_SESSION['cg_rental_cart'][cgCartOwner()] = $cart;
    }
}
function cgCartCount(): int {
    $cart = cgCartRead();
    return array_sum($cart['items']) + array_sum($cart['packages']);
}
function cgCartConsume(array $posted): void {
    // Hanya dipanggil setelah buatBooking berhasil; pilihan yang tidak disewa tetap ada.
    if (($posted['from_cart'] ?? '') !== '1') return;
    $cart = cgCartRead();
    foreach (['items', 'packages'] as $kind) {
        foreach ($cart[$kind] as $id => $qty) {
            $used = (int)($posted[$kind][$id] ?? 0);
            if ($used <= 0) continue;
            if ($used >= $qty) unset($cart[$kind][$id]);
            else $cart[$kind][$id] = $qty - $used;
        }
    }
    cgCartWrite($cart);
}
function cgCartProduct(mysqli $conn, string $kind, int $id): ?array {
    if ($kind === 'packages') {
        return dbFetchOne($conn, "SELECT package_id AS id, package_name AS nama, price_per_day, image_path,
            package_status = 'active' AS available FROM packages WHERE package_id = ?", 'i', [$id]);
    }
    if ($kind === 'items') {
        return dbFetchOne($conn, "SELECT equipment_id AS id, equipment_name AS nama, price_per_day, image_path,
            (item_status = 'available' AND stock_total > stock_unavailable) AS available FROM equipment WHERE equipment_id = ?", 'i', [$id]);
    }
    return null;
}
function cgCartAddControl(string $kind, int $id): void {
    if (cgCartOwner() <= 0) {
        if (empty($_SESSION['user_id'])) {
            echo '<a class="kt-btn kt-btn-outline" href="' . h(url('customer/login.php')) . '">Login untuk menambah</a>';
        }
        return;
    }
    ?>
    <form class="cg-cart-add" action="<?= h(url('customer/cart/action.php')) ?>" method="post" style="margin:0">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="kind" value="<?= h($kind) ?>">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="qty" value="1">
        <button type="submit" class="kt-btn kt-btn-outline" style="width:100%;cursor:pointer">+ Keranjang</button>
    </form>
    <?php
}
