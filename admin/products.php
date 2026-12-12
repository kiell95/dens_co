<?php
require __DIR__ . '/_layout.php';

$categories = ['Jeans', 'Jackets', 'Shirts', 'Accessories'];

// Nilai awal form (dipakai juga untuk mengisi ulang form jika ada error validasi)
$form = [
    'id'            => 0,
    'name'          => '',
    'category'      => '',
    'price'         => '',
    'description'   => '',
    'image_url'     => '',
    'sizes'         => '',
    'fit'           => 'Regular',
    'initial_stock' => 10,
];

// --- Simpan / arsipkan produk ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $act = $_POST['action'] ?? '';

    if ($act === 'delete') {
        $s = $pdo->prepare("UPDATE products SET is_active=0 WHERE id=?");
        $s->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Produk dinonaktifkan.');
        redirect('/admin/products.php');
    }

    if ($act === 'save') {
        $form = [
            'id'            => (int)($_POST['id'] ?? 0),
            'name'          => trim($_POST['name'] ?? ''),
            'category'      => $_POST['category'] ?? '',
            'price'         => trim($_POST['price'] ?? ''),
            'description'   => trim($_POST['description'] ?? ''),
            'image_url'     => trim($_POST['image_url'] ?? ''),
            'sizes'         => trim($_POST['sizes'] ?? ''),
            'fit'           => trim($_POST['fit'] ?? '') ?: 'Regular',
            'initial_stock' => min(100000, max(0, (int)($_POST['initial_stock'] ?? 0))),
        ];
        $price = (int)$form['price'];

        // Varian awal (hanya untuk produk baru): "28, 30, 32" -> ['28','30','32']
        $sizes = [];
        if ($form['id'] === 0 && $form['sizes'] !== '') {
            $sizes = array_values(array_unique(array_filter(
                array_map('trim', explode(',', $form['sizes'])),
                'strlen'
            )));
        }

        // --- Validasi ---
        $error = null;
        if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 180) {
            $error = 'Nama produk 2-180 karakter.';
        } elseif (!in_array($form['category'], $categories, true)) {
            $error = 'Kategori tidak valid.';
        } elseif ($price < 1 || $price > 100000000) {
            $error = 'Harga harus antara Rp 1 dan Rp 100.000.000.';
        } elseif (mb_strlen($form['description']) > 5000) {
            $error = 'Deskripsi maksimal 5000 karakter.';
        } elseif ($form['image_url'] !== ''
            && (mb_strlen($form['image_url']) > 500
                || !preg_match('#^https?://#i', $form['image_url'])
                || !filter_var($form['image_url'], FILTER_VALIDATE_URL))
        ) {
            $error = 'URL gambar harus diawali http:// atau https:// (maks. 500 karakter).';
        } elseif (count($sizes) > 20) {
            $error = 'Ukuran awal maksimal 20 ukuran.';
        } elseif (mb_strlen($form['fit']) > 40) {
            $error = 'Fit maksimal 40 karakter.';
        } else {
            foreach ($sizes as $sz) {
                if (mb_strlen($sz) > 20) {
                    $error = 'Setiap ukuran maksimal 20 karakter.';
                    break;
                }
            }
        }

        if (!$error && $form['id'] > 0) {
            $exists = $pdo->prepare("SELECT id FROM products WHERE id=?");
            $exists->execute([$form['id']]);
            if (!$exists->fetchColumn()) {
                $error = 'Produk tidak ditemukan.';
            }
        }

        if ($error) {
            // Tidak redirect: form ditampilkan lagi dengan isian yang tadi diketik
            flash('error', $error);
        } else {
            $data = [$form['name'], $form['category'], $price, $form['description'], $form['image_url']];

            if ($form['id'] > 0) {
                $s = $pdo->prepare(
                    "UPDATE products SET name=?,category=?,price=?,description=?,image_url=? WHERE id=?"
                );
                $s->execute([...$data, $form['id']]);

                flash('success', 'Produk tersimpan.');
                redirect('/admin/products.php');
            }

            // Produk baru (+ varian awal jika diisi) dalam satu transaksi
            try {
                $pdo->beginTransaction();

                $s = $pdo->prepare(
                    "INSERT INTO products(name,category,price,description,image_url) VALUES(?,?,?,?,?)"
                );
                $s->execute($data);
                $newId = (int)$pdo->lastInsertId();

                if ($sizes) {
                    $iv = $pdo->prepare("INSERT INTO variants(product_id,size,fit,stock) VALUES(?,?,?,?)");
                    foreach ($sizes as $sz) {
                        $iv->execute([$newId, $sz, $form['fit'], $form['initial_stock']]);
                    }
                }

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                flash('error', 'Produk gagal disimpan. Silakan coba lagi.');
                $newId = 0;
            }

            if ($newId > 0) {
                if ($sizes) {
                    flash('success', 'Produk dan ' . count($sizes) . ' varian ukuran tersimpan.');
                    redirect('/admin/products.php');
                }
                flash('success', 'Produk tersimpan. Tambahkan varian ukuran & stok agar produk bisa dibeli.');
                redirect('/admin/stock.php?product=' . $newId);
            }
        }
    }
}

// --- Mode edit (GET) ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM products WHERE id=?");
    $s->execute([(int)$_GET['edit']]);
    $row = $s->fetch();

    if ($row) {
        $form = [
            'id'            => (int)$row['id'],
            'name'          => $row['name'],
            'category'      => $row['category'],
            'price'         => (string)(int)$row['price'],
            'description'   => (string)$row['description'],
            'image_url'     => (string)$row['image_url'],
            'sizes'         => '',
            'fit'           => 'Regular',
            'initial_stock' => 10,
        ];
    }
}
$isEdit = $form['id'] > 0;

$products = $pdo->query(
    "SELECT p.*,
            (SELECT COUNT(*) FROM variants v WHERE v.product_id=p.id) AS variant_count,
            (SELECT COALESCE(SUM(v.stock),0) FROM variants v WHERE v.product_id=p.id) AS total_stock
     FROM products p
     WHERE p.is_active=1
     ORDER BY p.id DESC"
)->fetchAll();

admin_header('Products');
?>
<div class="actions" style="justify-content:space-between">
    <h1 class="page-title">Products</h1>
    <a class="btn" href="<?= BASE_URL ?>/admin/products.php#form">Add product</a>
</div>

<form id="form" class="form-card" style="max-width:none;margin:20px 0" method="post">
    <h3><?= $isEdit ? 'Edit product' : 'New product' ?></h3>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

    <div class="form-row">
        <label>NAME</label>
        <input class="field" name="name" value="<?= e($form['name']) ?>" maxlength="180" required>
    </div>
    <div class="form-row">
        <label>CATEGORY</label>
        <select name="category">
            <?php foreach ($categories as $c): ?>
                <option <?= $form['category'] === $c ? 'selected' : '' ?>><?= $c ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-row">
        <label>PRICE (Rp)</label>
        <input class="field" type="number" name="price" min="1" max="100000000" value="<?= e((string)$form['price']) ?>" required>
    </div>
    <div class="form-row">
        <label>DESCRIPTION</label>
        <textarea name="description" rows="3"><?= e($form['description']) ?></textarea>
    </div>
    <div class="form-row">
        <label>IMAGE URL</label>
        <input class="field" name="image_url" value="<?= e($form['image_url']) ?>" placeholder="https://...">
    </div>

    <?php if (!$isEdit): ?>
        <div class="form-row">
            <label>UKURAN AWAL (OPSIONAL, PISAHKAN DENGAN KOMA)</label>
            <input class="field" name="sizes" value="<?= e($form['sizes']) ?>" placeholder="Contoh: 28, 30, 32, 34">
        </div>
        <div class="form-row">
            <label>FIT</label>
            <input class="field" name="fit" value="<?= e($form['fit']) ?>" maxlength="40">
        </div>
        <div class="form-row">
            <label>STOK AWAL PER UKURAN</label>
            <input class="field" type="number" name="initial_stock" min="0" value="<?= (int)$form['initial_stock'] ?>">
        </div>
        <p class="form-help">Kosongkan ukuran jika ingin mengatur varian nanti di halaman Stock management.</p>
    <?php endif; ?>

    <button class="btn">Save product</button>
</form>

<table class="table">
    <thead>
        <tr>
            <th>Product</th>
            <th>Category</th>
            <th>Price</th>
            <th>Varian / Stok</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $p): ?>
            <tr>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['category']) ?></td>
                <td><?= rupiah($p['price']) ?></td>
                <td>
                    <?php if ((int)$p['variant_count'] === 0): ?>
                        <span class="danger">Belum ada varian</span><br>
                        <small><a href="<?= BASE_URL ?>/admin/stock.php?product=<?= (int)$p['id'] ?>"><u>Tambah varian</u></a> (belum tampil di toko)</small>
                    <?php else: ?>
                        <?= (int)$p['variant_count'] ?> varian · stok <?= (int)$p['total_stock'] ?>
                    <?php endif; ?>
                </td>
                <td class="actions">
                    <a href="?edit=<?= $p['id'] ?>#form">Edit</a>
                    <form method="post" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button data-confirm="Nonaktifkan produk ini?" class="danger" style="border:0;background:none">Archive</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$products): ?>
            <tr><td colspan="5">Belum ada produk.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
<?php admin_footer(); ?>
