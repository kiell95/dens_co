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

// Ukuran yang tersedia, mengikuti kategori yang dipilih
$sizeSql = "SELECT DISTINCT v.size
            FROM variants v JOIN products p ON p.id=v.product_id
            WHERE p.is_active=1 AND v.stock>0";
if ($category !== '') {
    $sizeSql .= " AND p.category=?";
}
$st = $pdo->prepare($sizeSql);
$st->execute($category !== '' ? [$category] : []);
$sizes = $st->fetchAll(PDO::FETCH_COLUMN);

// Kelompokkan: angka = celana, huruf = atasan
$letterOrder = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];
$groups = ['Celana' => [], 'Atasan' => [], 'Lainnya' => []];
foreach ($sizes as $sz) {
    if (is_numeric($sz)) {
        $groups['Celana'][] = $sz;
    } elseif (in_array(strtoupper($sz), $letterOrder, true)) {
        $groups['Atasan'][] = $sz;
    } else {
        $groups['Lainnya'][] = $sz;
    }
}
sort($groups['Celana'], SORT_NUMERIC);
usort($groups['Atasan'], fn($a, $b) =>
    array_search(strtoupper($a), $letterOrder) <=> array_search(strtoupper($b), $letterOrder));
$groups = array_filter($groups);

// Ukuran lama diabaikan jika tidak ada di kategori yang baru dipilih
if ($size !== '' && !in_array($size, $sizes, true)) {
    $size = '';
}

if ($size !== '') {
    $sql .= " AND EXISTS (SELECT 1 FROM variants v WHERE v.product_id=products.id AND v.size=? AND v.stock>0)";
    $params[] = $size;
}

$sql .= " ORDER BY created_at DESC";

$st = $pdo->prepare($sql);
$st->execute($params);
$products = $st->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<div class="page-wrap">
    <div class="page-heading">
        <div>
            <div class="eyebrow">DENS CO. collection</div>
            <h1 class="page-title">Semua Produk</h1>
            <p class="section-sub">Temukan denim yang cocok untuk gayamu.</p>
        </div>
        <span class="muted"><?= count($products) ?> produk</span>
    </div>

    <form class="filters" method="get">
        <input class="field filter-field" name="q" placeholder="Cari produk..." value="<?= e($q) ?>">

        <select class="filter-field" name="category" data-auto-submit>
            <option value="">Kategori</option>
            <?php foreach (['Jeans', 'Jackets', 'Shirts', 'Accessories'] as $c): ?>
                <option <?= $category === $c ? 'selected' : '' ?>><?= $c ?></option>
            <?php endforeach; ?>
        </select>

        <select class="filter-field" name="size" data-auto-submit>
            <option value="">Ukuran</option>
            <?php foreach ($groups as $label => $list): ?>
                <optgroup label="<?= $label ?>">
                    <?php foreach ($list as $sz): ?>
                        <option <?= $size === $sz ? 'selected' : '' ?>><?= e($sz) ?></option>
                    <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
        </select>

        <noscript><button class="btn" type="submit">Filter</button></noscript>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/shop.php">Hapus filter</a>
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
