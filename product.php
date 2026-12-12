<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// --- Ambil produk ---
$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("SELECT * FROM products WHERE id=? AND is_active=1");
$st->execute([$id]);
$p = $st->fetch();

if (!$p) {
    http_response_code(404);
    exit('Produk tidak ditemukan');
}

// --- Ambil varian (size / fit) ---
$variants = $pdo->prepare("SELECT * FROM variants WHERE product_id=? ORDER BY size");
$variants->execute([$id]);
$variants = $variants->fetchAll();

// --- Tambah ke keranjang ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $vid = (int)($_POST['variant_id'] ?? 0);
    $qty = max(1, min(10, (int)($_POST['qty'] ?? 1)));

    $v = $pdo->prepare("SELECT * FROM variants WHERE id=? AND product_id=?");
    $v->execute([$vid, $id]);
    $v = $v->fetch();

    if ($v && $v['stock'] > 0) {
        // Jika varian yang sama sudah ada di keranjang, jumlahnya ditambah (maks. 10 dan sesuai stok)
        $inCart = (int)($_SESSION['cart'][$vid]['qty'] ?? 0);

        $_SESSION['cart'][$vid] = [
            'variant_id' => $vid,
            'product_id' => $id,
            'name'       => $p['name'],
            'price'      => (int)$p['price'],
            'size'       => $v['size'],
            'fit'        => $v['fit'],
            'qty'        => min($inCart + $qty, 10, (int)$v['stock']),
            'image_url'  => $p['image_url'],
        ];

        flash('success', 'Produk ditambahkan ke keranjang.');
        redirect('/cart.php');
    }

    flash('error', 'Variasi tidak tersedia.');
}

$page_title = $p['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="page-wrap">
    <div class="detail-grid">
        <div>
            <img class="detail-image" src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>">
        </div>

        <div class="detail-info">
            <div class="eyebrow"><?= e($p['category']) ?> / DENS CO.</div>
            <h1><?= e($p['name']) ?></h1>
            <div class="price"><?= rupiah((int)$p['price']) ?></div>
            <p class="section-sub"><?= nl2br(e($p['description'])) ?></p>

            <form method="post">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

                <div class="form-row">
                    <label>SIZE / FIT</label>
                    <select name="variant_id" required>
                        <?php foreach ($variants as $v): ?>
                            <option value="<?= (int)$v['id'] ?>" <?= $v['stock'] < 1 ? 'disabled' : '' ?>>
                                <?= e($v['size']) ?> / <?= e($v['fit']) ?> — <?= (int)$v['stock'] ?> available
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <label>QUANTITY</label>
                    <input class="field" type="number" name="qty" min="1" max="10" value="1">
                </div>

                <button class="btn" type="submit" <?= !$variants ? 'disabled' : '' ?>>Add to bag</button>
            </form>

            <div class="notice">Secure checkout · Manual bank transfer · Order tracking available after purchase.</div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
