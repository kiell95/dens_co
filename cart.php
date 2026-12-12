<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// --- Update / hapus item ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';
    $vid    = (int)($_POST['variant_id'] ?? 0);

    if ($action === 'remove') {
        unset($_SESSION['cart'][$vid]);
    } elseif ($action === 'update' && isset($_SESSION['cart'][$vid])) {
        $_SESSION['cart'][$vid]['qty'] = max(1, min(10, (int)$_POST['qty']));
    }

    redirect('/cart.php');
}

// --- Samakan keranjang dengan harga & stok terbaru ---
$notes = refresh_cart($pdo);
if ($notes) {
    flash('error', implode(' ', $notes));
}

// --- Hitung total ---
$cart     = $_SESSION['cart'] ?? [];
$subtotal = 0;

foreach ($cart as $it) {
    $subtotal += $it['price'] * $it['qty'];
}

$shipping = ($subtotal >= 1500000 || $subtotal === 0) ? 0 : SHIPPING_FEE;

$page_title = 'Your bag';
require __DIR__ . '/includes/header.php';
?>
<div class="page-wrap">
    <div class="eyebrow">Your selection</div>
    <h1 class="page-title">Shopping bag</h1>

    <?php if (!$cart): ?>
        <div class="empty">
            <h2>Your bag is waiting.</h2>
            <p class="muted">Explore the latest DENS CO. collection.</p>
            <a class="btn" href="<?= BASE_URL ?>/shop.php">Continue shopping</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Size / Fit</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart as $vid => $it): ?>
                            <tr>
                                <td><?= e($it['name']) ?></td>
                                <td><?= e($it['size'] . ' / ' . $it['fit']) ?></td>
                                <td><?= rupiah($it['price']) ?></td>
                                <td>
                                    <form method="post" class="actions">
                                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="variant_id" value="<?= (int)$vid ?>">
                                        <input type="hidden" name="action" value="update">
                                        <input class="field" style="width:65px;padding:7px" type="number" name="qty" min="1" max="10" value="<?= (int)$it['qty'] ?>">
                                        <button class="btn" style="padding:8px">Update</button>
                                    </form>
                                </td>
                                <td>
                                    <form method="post">
                                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="variant_id" value="<?= (int)$vid ?>">
                                        <input type="hidden" name="action" value="remove">
                                        <button class="danger" style="border:0;background:none;cursor:pointer">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <aside class="summary">
                <div class="eyebrow">Order summary</div>
                <div class="summary-line">
                    <span>Subtotal</span>
                    <strong><?= rupiah($subtotal) ?></strong>
                </div>
                <div class="summary-line">
                    <span>Shipping</span>
                    <strong><?= $shipping ? rupiah($shipping) : 'Free' ?></strong>
                </div>
                <div class="summary-line summary-total">
                    <span>Total</span>
                    <strong><?= rupiah($subtotal + $shipping) ?></strong>
                </div>
                <a class="btn" style="width:100%;margin-top:20px" href="<?= BASE_URL ?>/checkout.php">Proceed to checkout</a>
            </aside>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
