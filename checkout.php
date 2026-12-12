<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

// Saat halaman dibuka, samakan keranjang dengan harga & stok terbaru.
// (Saat submit, data dibaca ulang langsung dari database di dalam transaksi.)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $notes = refresh_cart($pdo);
    if ($notes) {
        flash('error', implode(' ', $notes));
    }
}

$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
    flash('error', 'Keranjang masih kosong.');
    redirect('/cart.php');
}

// --- Proses pesanan ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name    = trim($_POST['recipient'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city    = trim($_POST['city'] ?? '');
    $code    = trim($_POST['postal_code'] ?? '');
    $voucher = trim($_POST['voucher'] ?? '');

    if (!$name || !$phone || !$address || !$city) {
        flash('error', 'Lengkapi alamat pengiriman.');
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Kunci stok & baca ulang data terbaru tiap item dari database
            $lockStock = $pdo->prepare("SELECT size, fit, stock FROM variants WHERE id=? FOR UPDATE");
            $getProduct = $pdo->prepare("SELECT name, price, is_active FROM products WHERE id=?");

            $lines        = [];
            $subtotal     = 0;
            $priceChanges = [];

            foreach ($cart as $vid => $it) {
                $lockStock->execute([$it['variant_id']]);
                $variant = $lockStock->fetch();

                $getProduct->execute([$it['product_id']]);
                $product = $getProduct->fetch();

                if (!$variant || !$product || !$product['is_active']) {
                    throw new UserError($it['name'] . ' sudah tidak tersedia. Hapus dari keranjang lalu coba lagi.');
                }
                if ((int)$variant['stock'] < (int)$it['qty']) {
                    throw new UserError('Stok ' . $product['name'] . ' tidak mencukupi.');
                }

                // Harga berubah sejak ditambahkan ke keranjang -> minta pelanggan cek ulang
                if ((int)$product['price'] !== (int)$it['price']) {
                    $_SESSION['cart'][$vid]['price'] = (int)$product['price'];
                    $priceChanges[] = $product['name'] . ' kini ' . rupiah((int)$product['price']);
                }

                $lines[] = [
                    'product_id' => $it['product_id'],
                    'variant_id' => $it['variant_id'],
                    'name'       => $product['name'],
                    'size'       => $variant['size'],
                    'fit'        => $variant['fit'],
                    'price'      => (int)$product['price'],
                    'qty'        => (int)$it['qty'],
                ];
                $subtotal += (int)$product['price'] * (int)$it['qty'];
            }

            if ($priceChanges) {
                throw new UserError(
                    'Harga berubah: ' . implode(', ', $priceChanges) . '. Periksa kembali pesananmu lalu klik Place order lagi.'
                );
            }

            // 2. Diskon voucher (opsional)
            $discount = 0;
            if ($voucher !== '') {
                $v = $pdo->prepare(
                    "SELECT * FROM vouchers
                     WHERE code=? AND is_active=1 AND (expires_at IS NULL OR expires_at>=CURDATE())
                     FOR UPDATE"
                );
                $v->execute([$voucher]);
                $v = $v->fetch();

                if (!$v) {
                    throw new UserError('Kode voucher tidak valid atau sudah kedaluwarsa.');
                }
                if ($subtotal < $v['min_purchase']) {
                    throw new UserError('Minimal belanja untuk voucher ini ' . rupiah((int)$v['min_purchase']) . '.');
                }
                if ((int)$v['usage_limit'] > 0 && (int)$v['used_count'] >= (int)$v['usage_limit']) {
                    throw new UserError('Kuota voucher ini sudah habis.');
                }

                $discount = $v['type'] === 'percent'
                    ? min($subtotal * $v['value'] / 100, $v['max_discount'] ?: $subtotal)
                    : min($v['value'], $subtotal);
                $discount = (int)round(min($discount, $subtotal));

                $pdo->prepare("UPDATE vouchers SET used_count=used_count+1 WHERE id=?")->execute([$v['id']]);
            }

            // 3. Ongkir & total
            $shipping = $subtotal >= 1500000 ? 0 : SHIPPING_FEE;
            $total    = max(0, $subtotal - $discount + $shipping);

            // 4. Simpan order
            $ins = $pdo->prepare(
                "INSERT INTO orders(user_id,order_number,recipient,phone,address,city,postal_code,subtotal,discount,shipping,total,status)
                 VALUES(?,?,?,?,?,?,?,?,?,?,?,'waiting_payment')"
            );
            $number = 'DCO-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $ins->execute([
                current_user()['id'], $number, $name, $phone, $address, $city, $code,
                $subtotal, $discount, $shipping, $total,
            ]);
            $oid = (int)$pdo->lastInsertId();

            // 5. Simpan item & kurangi stok
            $oi = $pdo->prepare(
                "INSERT INTO order_items(order_id,product_id,variant_id,product_name,size,fit,price,qty)
                 VALUES(?,?,?,?,?,?,?,?)"
            );
            $upd = $pdo->prepare("UPDATE variants SET stock=stock-? WHERE id=?");

            foreach ($lines as $line) {
                $oi->execute([
                    $oid, $line['product_id'], $line['variant_id'], $line['name'],
                    $line['size'], $line['fit'], $line['price'], $line['qty'],
                ]);
                $upd->execute([$line['qty'], $line['variant_id']]);
            }

            $pdo->commit();
            unset($_SESSION['cart']);
            redirect('/order.php?id=' . $oid);
        } catch (UserError $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', $e->getMessage());
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', 'Pesanan gagal diproses. Silakan coba lagi.');
        }
    }
}

// --- Ringkasan untuk tampilan (baca ulang karena harga di keranjang bisa baru diperbarui) ---
$cart     = $_SESSION['cart'] ?? [];
$subtotal = 0;
foreach ($cart as $it) {
    $subtotal += $it['price'] * $it['qty'];
}

$page_title = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<div class="page-wrap">
    <div class="eyebrow">Almost yours</div>
    <h1 class="page-title">Checkout</h1>

    <div class="cart-layout">
        <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

            <div class="form-row">
                <label>RECIPIENT NAME</label>
                <input class="field" name="recipient" value="<?= e(current_user()['name']) ?>" required>
            </div>
            <div class="form-row">
                <label>PHONE NUMBER</label>
                <input class="field" name="phone" required>
            </div>
            <div class="form-row">
                <label>FULL ADDRESS</label>
                <textarea name="address" rows="3" required></textarea>
            </div>
            <div class="form-row">
                <label>CITY</label>
                <input class="field" name="city" required>
            </div>
            <div class="form-row">
                <label>POSTAL CODE</label>
                <input class="field" name="postal_code">
            </div>
            <div class="form-row">
                <label>VOUCHER CODE (OPTIONAL)</label>
                <input class="field" name="voucher">
            </div>

            <button class="btn" type="submit">Place order</button>
        </form>

        <aside class="summary">
            <div class="eyebrow">Payment method</div>
            <h3>Manual bank transfer</h3>
            <p class="section-sub">Instruksi rekening akan ditampilkan setelah pesanan dibuat.</p>

            <div class="summary-line">
                <span>Items</span>
                <strong><?= count($cart) ?></strong>
            </div>
            <div class="summary-line">
                <span>Subtotal</span>
                <strong><?= rupiah($subtotal) ?></strong>
            </div>
            <div class="summary-line">
                <span>Shipping</span>
                <strong><?= rupiah($subtotal >= 1500000 ? 0 : SHIPPING_FEE) ?></strong>
            </div>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
