<?php
require __DIR__ . '/_layout.php';

$rows = $pdo->query(
    "SELECT DATE(created_at) day, COUNT(*) orders_count, SUM(total) revenue
     FROM orders
     WHERE status IN ('processing','shipped','completed')
     GROUP BY DATE(created_at)
     ORDER BY day DESC
     LIMIT 30"
)->fetchAll();

$total = 0;
foreach ($rows as $r) {
    $total += $r['revenue'];
}

admin_header('Sales report');
?>
<h1 class="page-title">Sales report</h1>

<div class="stat">
    <small>Revenue in displayed period</small>
    <strong><?= rupiah((int)$total) ?></strong>
</div>

<table class="table">
    <thead>
        <tr>
            <th>Date</th>
            <th>Orders</th>
            <th>Revenue</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['day']) ?></td>
                <td><?= (int)$r['orders_count'] ?></td>
                <td><?= rupiah((int)$r['revenue']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php admin_footer(); ?>
