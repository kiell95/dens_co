<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

// --- Ambil pesanan milik user ---
$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
$st->execute([$id, current_user()['id']]);
$o = $st->fetch();

if (!$o) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan');
}

$it = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
$it->execute([$id]);
$items = $it->fetchAll();

// --- Upload bukti pembayaran ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($o['status'] !== 'waiting_payment' || $o['payment_status'] === 'verified') {
        flash('error', 'Pesanan tidak lagi menunggu pembayaran.');
        redirect('/order.php?id=' . $id);
    }

    if (!isset($_FILES['proof']) || $_FILES['proof']['error'] !== UPLOAD_ERR_OK) {
        flash('error', 'Pilih bukti transfer terlebih dahulu.');
    } else {
        $f       = $_FILES['proof'];
        $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

        if (!isset($allowed[$mime]) || $f['size'] > MAX_UPLOAD_BYTES) {
            flash('error', 'File harus JPG, PNG, atau WEBP maksimal 3MB.');
        } else {
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }

            $name = 'proof_' . $id . '_' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
            move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name);

            $up = $pdo->prepare("UPDATE orders SET payment_proof=?,payment_status='submitted' WHERE id=?");
            $up->execute([$name, $id]);

            flash('success', 'Bukti pembayaran berhasil dikirim.');
            redirect('/order.php?id=' . $id);
        }
    }
}

$page_title = 'Order detail';
require __DIR__ . '/includes/header.php';
?>
<div class="page-wrap">
    <div class="eyebrow">Order detail</div>
    <h1 class="page-title"><?= e($o['order_number']) ?></h1>
    <p><span class="status"><?= e(order_status_label($o['status'])) ?></span></p>

    <div class="cart-layout">
        <div>
            <h3>Items</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Variant</th>
                        <th>Qty</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $i): ?>
                        <tr>
                            <td><?= e($i['product_name']) ?></td>
                            <td><?= e($i['size'] . ' / ' . $i['fit']) ?></td>
                            <td><?= (int)$i['qty'] ?></td>
                            <td><?= rupiah($i['price'] * $i['qty']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <h3>Order tracking</h3>
            <p class="section-sub">Pending → Menunggu Konfirmasi → Diproses → Dikirim → Selesai</p>
        </div>

        <aside class="summary">
            <h3>Payment instructions</h3>
            <p>
                Transfer ke <strong><?= BANK_NAME ?></strong><br>
                No. rekening: <strong><?= BANK_ACCOUNT ?></strong><br>
                a.n. <?= BANK_HOLDER ?>
            </p>
            <div class="summary-total">Total: <?= rupiah((int)$o['total']) ?></div>
            <p class="form-help">Status pembayaran: <?= e($o['payment_status']) ?></p>

            <?php if ($o['payment_status'] === 'submitted'): ?>
                <p class="status">Bukti menunggu verifikasi admin</p>
            <?php elseif ($o['status'] === 'waiting_payment' && $o['payment_status'] !== 'verified'): ?>
                <?php if ($o['payment_status'] === 'rejected'): ?>
                    <p class="status">Bukti sebelumnya ditolak. Silakan upload ulang.</p>
                <?php endif; ?>
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <div class="form-row">
                        <label>UPLOAD PAYMENT PROOF</label>
                        <input class="field" type="file" name="proof" accept="image/png,image/jpeg,image/webp" required>
                    </div>
                    <button class="btn" type="submit">Submit proof</button>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
