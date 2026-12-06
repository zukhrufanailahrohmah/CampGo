<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/cart_functions.php';
requireRole('customer');
if (cgCartOwner() <= 0) redirect('customer/katalog.php');
require_post_csrf('customer/cart/index.php');
$action = $_POST['action'] ?? '';
$kind = $_POST['kind'] ?? '';
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$qty = filter_var($_POST['qty'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => MAX_QTY_PER_ITEM]]);
if (!in_array($kind, ['items','packages'], true) || !$id || !in_array($action, ['add','update','remove'], true)) {
    flash('error', 'Pilihan keranjang tidak valid.');
    redirect('customer/cart/index.php');
}
$cart = cgCartRead();
if ($action === 'remove') {
    unset($cart[$kind][$id]);
    cgCartWrite($cart);
    flash('success', 'Pilihan dihapus dari keranjang.');
} elseif ($qty === false || $qty === null) {
    flash('error', 'Jumlah tidak valid.');
} else {
    $product = cgCartProduct($conn, $kind, $id);
    $next = $action === 'add' ? ($cart[$kind][$id] ?? 0) + $qty : $qty;
    if (!$product || !(int)$product['available']) {
        flash('error', 'Barang atau paket tidak tersedia.');
    } elseif ($next > MAX_QTY_PER_ITEM) {
        flash('error', 'Jumlah melebihi batas per pilihan (' . MAX_QTY_PER_ITEM . ').');
    } elseif ($action === 'update' && !isset($cart[$kind][$id])) {
        flash('error', 'Pilihan belum ada di keranjang.');
    } else {
        $cart[$kind][$id] = $next;
        cgCartWrite($cart);
        flash('success', $action === 'add' ? 'Pilihan ditambahkan ke keranjang.' : 'Jumlah diperbarui.');
    }
}
redirect('customer/cart/index.php');
