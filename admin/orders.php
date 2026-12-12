<?php
require __DIR__ . '/_layout.php';

$statuses        = ['waiting_payment', 'processing', 'shipped', 'completed', 'cancelled'];
$paymentStatuses = ['unpaid', 'submitted', 'verified', 'rejected'];
$needsPayment    = ['processing', 'shipped', 'completed']; // status yang mewajibkan pembayaran terverifikasi

// --- Update status pesanan ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id      = (int)($_POST['id'] ?? 0);
    $status  = $_POST['status'] ?? '';
    $payment = $_POST['payment_status'] ?? '';

    try {
        if (!in_array($status, $statuses, true) || !in_array($payment, $paymentStatuses, true)) {
            throw new UserError('Status tidak valid.');
        }

        $pdo->beginTransaction();

        $st = $pdo->prepare("SELECT status FROM orders WHERE id=? FOR UPDATE");
        $st->execute([$id]);
        $current = $st->fetchColumn();

        if ($current === false) {
            throw new UserError('Pesanan tidak ditemukan.');
        }
        if ($current === 'cancelled') {
            throw new UserError('Pesanan yang sudah dibatalkan tidak dapat diubah lagi.');
        }

        // Pembayaran diverifikasi -> pesanan otomatis masuk "Diproses"
        $autoProcessed = false;
        if ($payment === 'verified' && $status === 'waiting_payment') {
            $status        = 'processing';
            $autoProcessed = true;
        }

        // Pesanan tidak boleh diproses/dikirim sebelum pembayaran terverifikasi
        if (in_array($status, $needsPayment, true) && $payment !== 'verified') {
            throw new UserError('Verifikasi pembayaran dulu sebelum pesanan diproses atau dikirim.');
        }

        // Dibatalkan -> kembalikan stok semua item
        if ($status === 'cancelled') {
            $lines = $pdo->prepare("SELECT variant_id, qty FROM order_items WHERE order_id=?");
            $lines->execute([$id]);

            $restock = $pdo->prepare("UPDATE variants SET stock=stock+? WHERE id=?");
            foreach ($lines->fetchAll() as $line) {
                $restock->execute([$line['qty'], $line['variant_id']]);
            }
        }

        $upd = $pdo->prepare("UPDATE orders SET status=?,payment_status=? WHERE id=?");
        $upd->execute([$status, $payment, $id]);

        $pdo->commit();

        if ($status === 'cancelled') {
            flash('success', 'Pesanan dibatalkan dan stok dikembalikan.');
        } elseif ($autoProcessed) {
            flash('success', 'Pembayaran diverifikasi. Status pesanan otomatis menjadi Diproses.');
        } else {
            flash('success', 'Pesanan diperbarui.');
        }
    } catch (UserError $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Gagal memperbarui pesanan. Silakan coba lagi.');
    }

    redirect('/admin/orders.php');
}

// --- Data pesanan + item-itemnya ---
$orders = $pdo->query(
    "SELECT o.*,u.name customer
     FROM orders o JOIN users u ON u.id=o.user_id
     ORDER BY o.created_at DESC"
)->fetchAll();

$itemsByOrder = [];
if ($orders) {
    $ids          = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $st = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders) ORDER BY id");
    $st->execute($ids);

    foreach ($st->fetchAll() as $row) {
        $itemsByOrder[$row['order_id']][] = $row;
    }
}

admin_header('Orders');
?>
<h1 class="page-title">Orders</h1>

<table class="table">
    <thead>
        <tr>
            <th>Order / Customer</th>
            <th>Detail pesanan</th>
            <th>Total</th>
            <th>Payment proof</th>
            <th>Status</th>
            <th>Update</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td>
                    <strong><?= e($o['order_number']) ?></strong><br>
                    <?= e($o['customer']) ?><br>
                    <small><?= e($o['created_at']) ?></small>
                </td>

                <td>
                    <details>
                        <summary>Lihat detail</summary>

                        <p>
                            <strong>Penerima:</strong> <?= e($o['recipient']) ?><br>
                            <strong>Telepon:</strong> <?= e($o['phone']) ?><br>
                            <strong>Alamat:</strong><br>
                            <?= nl2br(e($o['address'])) ?><br>
                            <?= e($o['city']) ?> <?= e($o['postal_code'] ?? '') ?>
                        </p>

                        <p>
                            <strong>Item:</strong><br>
                            <?php foreach ($itemsByOrder[$o['id']] ?? [] as $item): ?>
                                <?= e($item['product_name']) ?> (<?= e($item['size'] . ' / ' . $item['fit']) ?>) × <?= (int)$item['qty'] ?><br>
                            <?php endforeach; ?>
                        </p>

                        <p>
                            Subtotal: <?= rupiah((int)$o['subtotal']) ?><br>
                            Diskon: <?= rupiah((int)$o['discount']) ?><br>
                            Ongkir: <?= rupiah((int)$o['shipping']) ?>
                        </p>
                    </details>
                </td>

                <td><?= rupiah($o['total']) ?></td>

                <td>
                    <?php if ($o['payment_proof']): ?>
                        <a target="_blank" href="<?= BASE_URL ?>/uploads/payments/<?= rawurlencode($o['payment_proof']) ?>">View proof</a>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>

                <td>
                    <?= e(order_status_label($o['status'])) ?><br>
                    <small><?= e($o['payment_status']) ?></small>
                </td>

                <td>
                    <?php if ($o['status'] === 'cancelled'): ?>
                        <small>Pesanan dibatalkan. Tidak dapat diubah.</small>
                    <?php else: ?>
                        <form method="post" data-confirm-cancel="Batalkan pesanan ini? Stok akan dikembalikan dan pesanan tidak bisa diubah lagi.">
                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                            <input type="hidden" name="id" value="<?= $o['id'] ?>">

                            <select name="status">
                                <?php foreach ($statuses as $s): ?>
                                    <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= e(order_status_label($s)) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <select name="payment_status">
                                <?php foreach ($paymentStatuses as $s): ?>
                                    <option <?= $o['payment_status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                <?php endforeach; ?>
                            </select>

                            <button class="btn" style="padding:8px;margin-top:5px">Save</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?>
            <tr><td colspan="6">Belum ada pesanan.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
<?php admin_footer(); ?>
