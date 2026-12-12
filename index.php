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
        <h1>DENIM,<br>MADE TO LAST.</h1>
        <p>Built with intention. Designed for everyday character. Discover timeless essentials from DENS CO.</p>
        <a class="btn btn-light" href="<?= BASE_URL ?>/shop.php">Explore collection&nbsp; →</a>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <div>
            <div class="eyebrow">Curated for you</div>
            <h2>Latest collection</h2>
            <p class="section-sub">Everyday pieces. Exceptional character.</p>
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
        <div class="eyebrow">Our philosophy</div>
        <h2>Character gets better with time.</h2>
        <p class="section-sub">We believe in pieces that become part of your story. Thoughtful fits, honest details, and denim made to be worn again and again.</p>
        <a class="btn" href="<?= BASE_URL ?>/shop.php">Discover DENS CO.</a>
    </div>
    <img src="https://images.unsplash.com/photo-1543076447-215ad9ba6923?auto=format&fit=crop&w=1000&q=85" alt="Denim editorial">
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
