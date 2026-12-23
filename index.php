<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = 'Premium Denim';

// Produk yang belum punya varian (ukuran/stok) dianggap belum siap dijual
$stmt = $pdo->query(
    "SELECT * FROM products
     WHERE is_active=1
       AND EXISTS (SELECT 1 FROM variants v WHERE v.product_id=products.id)
     ORDER BY created_at DESC
     LIMIT 4"
);
$products = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-copy">
        <div class="eyebrow">The new denim standard</div>
        <h1>DENIM,<br>PAKAIAN SIAP TEMPUR.</h1>
        <p>Desain berkarakter. Dibuat dengan penuh perhatian. Temukan gaya yang tak lekang oleh waktu dari DENS CO.</p>
        <a class="btn btn-light" href="<?= BASE_URL ?>/shop.php">Explore collection&nbsp; →</a>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <div>
            <div class="eyebrow">Disarankan untukmu</div>
            <h2>Koleksi Terbaru</h2>
            <p class="section-sub">Temukan potongan terbaru yang cocok untukmu.</p>
        </div>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/shop.php">View all</a>
    </div>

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
</section>

<section class="editorial">
    <div>
        <div class="eyebrow">Filosofi kami</div>
        <h2>Character gets better with time.</h2>
        <p class="section-sub">Kami percaya pada setiap produk yang menjadi bagian dari cerita Anda. Produk yang dirancang dengan pertimbangan, detail yang jujur, dan denim yang dibuat untuk dikenakan lagi dan lagi.</p>
        <a class="btn" href="<?= BASE_URL ?>/shop.php">Discover DENS CO.</a>
    </div>
    <img src="https://images.unsplash.com/photo-1543076447-215ad9ba6923?auto=format&fit=crop&w=1000&q=85" alt="Denim editorial">
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
