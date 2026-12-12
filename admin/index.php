<?php
require __DIR__ . '/_layout.php';

// --- Angka ringkasan ---
$sales = (int)$pdo->query(
    "SELECT COALESCE(SUM(total),0) FROM orders WHERE status IN ('processing','shipped','completed')"
)->fetchColumn();

$orders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

$products = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();

$pending = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='waiting_payment'")->fetchColumn();

$lowStock = (int)$pdo->query(
    "SELECT COUNT(*)
     FROM variants v JOIN products p ON p.id=v.product_id
     WHERE p.is_active=1 AND v.stock<=3"
)->fetchColumn();

// --- Pesanan terbaru ---
$recent = $pdo->query(
    "SELECT o.id,o.order_number,o.total,o.status,o.payment_status,o.created_at,u.name customer
     FROM orders o JOIN users u ON u.id=o.user_id
     ORDER BY o.created_at DESC
     LIMIT 6"
)->fetchAll();

admin_header('Admin dashboard');
?>
<div class="eyebrow">DENS CO. MANAGEMENT</div>
<h1 class="page-title">Dashboard</h1>

<div class="stat-grid">
    <div class="stat"><small>Total penjualan diproses</small><strong><?= rupiah($sales) ?></strong></div>
    <div class="stat"><small>Total pesanan</small><strong><?= $orders ?></strong></div>
    <div class="stat"><small>Produk aktif</small><strong><?= $products ?></strong></div>
    <div class="stat"><small>Menunggu pembayaran</small><strong><?= $pending ?></strong></div>
    <div class="stat"><small>Varian stok menipis (≤ 3)</small><strong><?= $lowStock ?></strong></div>
</div>

<h2>Selamat datang, <?= e(current_user()['name']) ?></h2>
<p class="section-sub">Kelola operasional toko DENS CO. melalui menu berikut.</p>

<div class="actions" style="flex-wrap:wrap;margin:20px 0">
    <a class="btn" href="<?= BASE_URL ?>/admin/orders.php">Proses pesanan</a>
    <a class="btn" href="<?= BASE_URL ?>/admin/products.php">Tambah produk</a>
    <a class="btn" href="<?= BASE_URL ?>/admin/stock.php">Atur stok</a>
    <a class="btn" href="<?= BASE_URL ?>/admin/reports.php">Lihat laporan</a>
</div>

<h2>Pesanan terbaru</h2>
<table class="table">
    <thead>
        <tr>
            <th>Nomor pesanan</th>
            <th>Pelanggan</th>
            <th>Total</th>
            <th>Status</th>
            <th>Tanggal</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($recent as $r): ?>
            <tr>
                <td><?= e($r['order_number']) ?></td>
                <td><?= e($r['customer']) ?></td>
                <td><?= rupiah((int)$r['total']) ?></td>
                <td>
                    <?= e(order_status_label($r['status'])) ?><br>
                    <small><?= e($r['payment_status']) ?></small>
                </td>
                <td><?= e($r['created_at']) ?></td>
                <td><a href="<?= BASE_URL ?>/admin/orders.php">Kelola</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?>
            <tr><td colspan="6">Belum ada transaksi.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
<?php admin_footer(); ?>
