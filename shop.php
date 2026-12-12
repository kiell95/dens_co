<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = 'Shop';
$q          = trim($_GET['q'] ?? '');
$category   = trim($_GET['category'] ?? '');
$size       = trim($_GET['size'] ?? '');

// Produk yang belum punya varian (ukuran/stok) dianggap belum siap dijual
$sql    = "SELECT * FROM products
           WHERE is_active=1
             AND EXISTS (SELECT 1 FROM variants v WHERE v.product_id=products.id)";
$params = [];

if ($q !== '') {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($category !== '') {
    $sql .= " AND category=?";
    $params[] = $category;
}

if ($size !== '') {
    $sql .= " AND EXISTS (SELECT 1 FROM variants v WHERE v.product_id=products.id AND v.size=? AND v.stock>0)";
    $params[] = $size;
}

$sql .= " ORDER BY created_at DESC";

$st = $pdo->prepare($sql);
$st->execute($params);
$products = $st->fetchAll();

// Daftar ukuran yang tersedia untuk dropdown filter
$sizes = $pdo->query(
    "SELECT DISTINCT v.size
     FROM variants v JOIN products p ON p.id=v.product_id
     WHERE p.is_active=1 AND v.stock>0
     ORDER BY v.size"
)->fetchAll(PDO::FETCH_COLUMN);

require __DIR__ . '/includes/header.php';
?>
<div class="page-wrap">
    <div class="page-heading">
        <div>
            <div class="eyebrow">DENS CO. collection</div>
            <h1 class="page-title">Shop all</h1>
            <p class="section-sub">Find your everyday denim essential.</p>
        </div>
        <span class="muted"><?= count($products) ?> products</span>
    </div>

    <form class="filters" method="get">
        <input class="field filter-field" name="q" placeholder="Search products..." value="<?= e($q) ?>">

        <select class="filter-field" name="category">
            <option value="">All categories</option>
            <?php foreach (['Jeans', 'Jackets', 'Shirts', 'Accessories'] as $c): ?>
                <option <?= $category === $c ? 'selected' : '' ?>><?= $c ?></option>
            <?php endforeach; ?>
        </select>

        <select class="filter-field" name="size">
            <option value="">All sizes</option>
            <?php foreach ($sizes as $sz): ?>
                <option <?= $size === $sz ? 'selected' : '' ?>><?= e($sz) ?></option>
            <?php endforeach; ?>
        </select>

        <button class="btn" type="submit">Filter</button>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/shop.php">Reset</a>
    </form>

    <div class="product-grid">
        <?php foreach ($products as $p): ?>
            <a class="product-card" href="<?= BASE_URL ?>/product.php?id=<?= (int)$p['id'] ?>">
                <img src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>">
                <div class="meta">
                    <div class="tag"><?= e($p['category']) ?></div>
                    <h3><?= e($p['name']) ?></h3>
                    <div class="price"><?= rupiah((int)$p['price']) ?></div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (!$products): ?>
        <div class="empty">Produk tidak ditemukan.</div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
