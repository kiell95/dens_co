<?php
require __DIR__ . '/_layout.php';

// --- Tambah varian / update stok ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? 'update';

    if ($action === 'add') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $size      = trim($_POST['size'] ?? '');
        $fit       = trim($_POST['fit'] ?? 'Regular');
        $stock     = min(100000, max(0, (int)($_POST['stock'] ?? 0)));

        if ($fit === '') {
            $fit = 'Regular';
        }

        $check = $pdo->prepare("SELECT id FROM products WHERE id=? AND is_active=1");
        $check->execute([$productId]);

        if (mb_strlen($size) > 20 || mb_strlen($fit) > 40) {
            flash('error', 'Ukuran maksimal 20 karakter dan fit maksimal 40 karakter.');
        } elseif ($check->fetchColumn() && $size !== '') {
            $exists = $pdo->prepare("SELECT id FROM variants WHERE product_id=? AND size=? AND fit=?");
            $exists->execute([$productId, $size, $fit]);

            if ($exists->fetchColumn()) {
                flash('error', 'Varian ukuran dan fit tersebut sudah tersedia.');
            } else {
                $ins = $pdo->prepare("INSERT INTO variants(product_id,size,fit,stock) VALUES(?,?,?,?)");
                $ins->execute([$productId, $size, $fit, $stock]);
                flash('success', 'Varian ukuran berhasil ditambahkan.');
            }
        } else {
            flash('error', 'Pilih produk dan isi ukuran.');
        }
    } else {
        $s = $pdo->prepare("UPDATE variants SET stock=? WHERE id=?");
        $s->execute([
            min(100000, max(0, (int)($_POST['stock'] ?? 0))),
            (int)($_POST['id'] ?? 0),
        ]);
        flash('success', 'Stok diperbarui.');
    }

    redirect('/admin/stock.php');
}

$products = $pdo->query("SELECT id,name FROM products WHERE is_active=1 ORDER BY name")->fetchAll();
$selectedProduct = (int)($_GET['product'] ?? 0); // dikirim dari halaman Products setelah produk baru dibuat

$rows = $pdo->query(
    "SELECT v.*,p.name
     FROM variants v JOIN products p ON p.id=v.product_id
     WHERE p.is_active=1
     ORDER BY p.name,v.size"
)->fetchAll();

admin_header('Stock management');
?>
<h1 class="page-title">Manajemen stok</h1>
<p class="section-sub">Perbarui jumlah stok atau tambahkan varian ukuran/fit baru untuk produk yang sudah ada.</p>

<form method="post" class="form-card" style="max-width:none;margin:20px 0">
    <h3>Tambah varian produk</h3>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="add">

    <div class="form-row">
        <label>PRODUK</label>
        <select name="product_id" required>
            <?php foreach ($products as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= $selectedProduct === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-row">
        <label>UKURAN</label>
        <input class="field" name="size" placeholder="Contoh: 28, 30, M, L" required>
    </div>
    <div class="form-row">
        <label>FIT</label>
        <input class="field" name="fit" value="Regular" required>
    </div>
    <div class="form-row">
        <label>STOK AWAL</label>
        <input class="field" type="number" name="stock" min="0" value="0" required>
    </div>

    <button class="btn" type="submit">Tambah varian</button>
</form>

<table class="table">
    <thead>
        <tr>
            <th>Produk</th>
            <th>Fit</th>
            <th>Ukuran</th>
            <th>Stok tersedia</th>
            <th>Ubah stok</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['name']) ?></td>
                <td><?= e($r['fit']) ?></td>
                <td><?= e($r['size']) ?></td>
                <td><?= (int)$r['stock'] ?></td>
                <td>
                    <form method="post" class="actions">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <input class="field" style="width:85px" type="number" name="stock" min="0" value="<?= (int)$r['stock'] ?>">
                        <button class="btn" style="padding:9px">Simpan</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="5">Belum ada varian produk.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
<?php admin_footer(); ?>
