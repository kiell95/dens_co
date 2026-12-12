<?php
require_once __DIR__ . '/functions.php';
$flash = take_flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($page_title ?? 'Premium Denim') ?> — DENS CO.</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<div class="announcement">COMPLIMENTARY SHIPPING FOR ORDERS OVER RP 1.500.000</div>

<header class="site-header">
    <a class="brand" href="<?= BASE_URL ?>/index.php">DENS<span>CO.</span></a>

    <nav class="main-nav">
        <a href="<?= BASE_URL ?>/index.php">Home</a>
        <a href="<?= BASE_URL ?>/shop.php">Shop</a>
        <a href="<?= BASE_URL ?>/shop.php?category=Jeans">Denim</a>
        <a href="<?= BASE_URL ?>/shop.php?category=Jackets">Jackets</a>
    </nav>

    <div class="header-actions">
        <a href="<?= BASE_URL ?>/cart.php" aria-label="Cart">Bag <span class="cart-count"><?= cart_count() ?></span></a>

        <?php if (current_user()): ?>
            <a href="<?= BASE_URL ?>/orders.php">Account</a>
            <?php if (is_admin()): ?>
                <a href="<?= BASE_URL ?>/admin/index.php">Admin</a>
            <?php endif; ?>
            <form method="post" action="<?= BASE_URL ?>/logout.php" class="inline-form">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <button type="submit" class="link-button">Logout</button>
            </form>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/login.php">Login</a>
        <?php endif; ?>

        <button class="menu-toggle" type="button" aria-label="Open menu">☰</button>
    </div>
</header>

<?php if ($flash): ?>
    <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<main>
