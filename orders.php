<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$st = $pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
$st->execute([current_user()['id']]);
$orders = $st->fetchAll();

$page_title = 'My orders';
require __DIR__ . '/includes/header.php';
?>
<div class="page-wrap">
    <h1 class="page-title">Status Pesanan</h1>

    <?php if (!$orders): ?>
        <div class="empty">
            Belum ada pesanan. <a href="<?= BASE_URL ?>/shop.php"><u>Mulai belanja</u></a>
        </div>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>No. Order</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><?= e($o['order_number']) ?></td>
                        <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                        <td><?= rupiah((int)$o['total']) ?></td>
                       <td><span class="status <?= order_status_class($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></td>
                        <td><a href="<?= BASE_URL ?>/order.php?id=<?= (int)$o['id'] ?>"><u>Detail</u></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
