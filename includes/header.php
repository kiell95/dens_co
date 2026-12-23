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

<div class="announcement" id="announce">
    <span class="msg is-active">DIKIRIM DALAM 24 JAM</span>
    <span class="msg">PENGIRIMAN KE SELURUH INDONESIA</span>
    <span class="msg">BUKA SETIAP HARI</span>
</div>

<?php
$is_admin_area = str_contains($_SERVER['SCRIPT_NAME'], '/admin/');
$current = basename($_SERVER['SCRIPT_NAME']);
$active  = fn(string $file) => $current === $file ? ' is-active' : '';
?>
<?php if ($is_admin_area): ?>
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
<?php else: ?>
<header class="site-header store">
    <div class="header-left">
        <button class="menu-toggle" type="button" aria-label="Open menu">☰</button>
        <nav class="main-nav">
            <a class="nav-link<?= $active('index.php') ?>" href="<?= BASE_URL ?>/index.php">Home</a>
            <a class="nav-link<?= $active('shop.php') ?>" href="<?= BASE_URL ?>/shop.php">Shop</a>
        </nav>
    </div>

    <a class="brand" href="<?= BASE_URL ?>/index.php">DENS<span>CO.</span></a>

    <div class="header-actions">
        <a class="nav-link icon-link<?= $active('cart.php') ?>" href="<?= BASE_URL ?>/cart.php" aria-label="Keranjang" title="Keranjang">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2 2h2l2.7 12.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L22 7H5.1"/></svg>
            <span class="cart-count"><?= cart_count() ?></span>
        </a>

        <?php if (current_user()): ?>
            <a class="nav-link icon-link<?= $active('orders.php') ?>" href="<?= BASE_URL ?>/orders.php" aria-label="History" title="History">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.7 9.7 0 0 0-6.7 2.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
            </a>
            <?php if (is_admin()): ?>
                <a class="nav-link" href="<?= BASE_URL ?>/admin/index.php">Admin</a>
            <?php endif; ?>
            <form method="post" action="<?= BASE_URL ?>/logout.php" class="logout-form">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <button type="submit" class="nav-link icon-link" aria-label="Logout" title="Logout">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                </button>
            </form>
        <?php else: ?>
            <a class="nav-link icon-link<?= $active('login.php') ?>" href="<?= BASE_URL ?>/login.php" aria-label="Login" title="Login">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
            </a>
        <?php endif; ?>
    </div>
</header>
<?php endif; ?>

<?php if ($flash): ?>
    <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<main>
