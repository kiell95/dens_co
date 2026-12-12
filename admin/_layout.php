<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

function admin_header(string $title = 'Admin'): void
{
    global $page_title;
    $page_title = $title;

    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="admin-shell">
        <aside class="admin-side">
            <h2>DENS CO. <small>ADMIN</small></h2>
            <a href="<?= BASE_URL ?>/admin/index.php">Dashboard</a>
            <a href="<?= BASE_URL ?>/admin/products.php">Products</a>
            <a href="<?= BASE_URL ?>/admin/stock.php">Stock management</a>
            <a href="<?= BASE_URL ?>/admin/orders.php">Orders</a>
            <a href="<?= BASE_URL ?>/admin/vouchers.php">Vouchers</a>
            <a href="<?= BASE_URL ?>/admin/reports.php">Sales report</a>
            <a href="<?= BASE_URL ?>/index.php">View store ↗</a>
            <form method="post" action="<?= BASE_URL ?>/logout.php" class="inline-form">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <button type="submit" class="link-button">Logout</button>
            </form>
        </aside>
        <section class="admin-content">
    <?php
}

function admin_footer(): void
{
    ?>
        </section>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
}
