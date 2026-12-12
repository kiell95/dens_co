<?php
require __DIR__ . '/_layout.php';

// --- Simpan / aktifkan-nonaktifkan / hapus voucher ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? 'save';

    if ($action === 'toggle') {
        $s = $pdo->prepare("UPDATE vouchers SET is_active = 1 - is_active WHERE id=?");
        $s->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Status voucher diperbarui.');
    } elseif ($action === 'delete') {
        $s = $pdo->prepare("DELETE FROM vouchers WHERE id=?");
        $s->execute([(int)($_POST['id'] ?? 0)]);
        flash('success', 'Voucher dihapus.');
    } else {
        $code     = strtoupper(trim($_POST['code'] ?? ''));
        $type     = $_POST['type'] ?? '';
        $value    = (float)($_POST['value'] ?? 0);
        $minBuy   = max(0, (int)($_POST['min_purchase'] ?? 0));
        $maxDisc  = max(0, (int)($_POST['max_discount'] ?? 0));
        $limit    = max(0, (int)($_POST['usage_limit'] ?? 0));
        $expires  = trim($_POST['expires_at'] ?? '') ?: null;

        $error = null;
        if (!preg_match('/^[A-Z0-9_-]{3,40}$/', $code)) {
            $error = 'Kode voucher 3-40 karakter: huruf, angka, strip (-) atau underscore (_).';
        } elseif (!in_array($type, ['percent', 'fixed'], true)) {
            $error = 'Tipe voucher tidak valid.';
        } elseif ($value <= 0) {
            $error = 'Nilai voucher harus lebih dari 0.';
        } elseif ($type === 'percent' && $value > 100) {
            $error = 'Voucher persen tidak boleh lebih dari 100%.';
        } elseif ($expires !== null && !DateTime::createFromFormat('Y-m-d', $expires)) {
            $error = 'Format tanggal kedaluwarsa tidak valid.';
        }

        if ($error) {
            flash('error', $error);
        } else {
            // Kode yang sudah ada diperbarui; status aktif & jumlah pemakaian tidak berubah
            $s = $pdo->prepare(
                "INSERT INTO vouchers(code,type,value,min_purchase,max_discount,usage_limit,expires_at,is_active)
                 VALUES(?,?,?,?,?,?,?,1)
                 ON DUPLICATE KEY UPDATE
                    type=VALUES(type),
                    value=VALUES(value),
                    min_purchase=VALUES(min_purchase),
                    max_discount=VALUES(max_discount),
                    usage_limit=VALUES(usage_limit),
                    expires_at=VALUES(expires_at)"
            );
            $s->execute([$code, $type, $value, $minBuy, $maxDisc, $limit, $expires]);
            flash('success', 'Voucher disimpan.');
        }
    }

    redirect('/admin/vouchers.php');
}

$rows  = $pdo->query("SELECT * FROM vouchers ORDER BY id DESC")->fetchAll();
$today = date('Y-m-d');

admin_header('Vouchers');
?>
<h1 class="page-title">Vouchers</h1>

<form method="post" class="form-card" style="margin:20px 0;max-width:none">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="save">

    <div class="form-row">
        <label>CODE</label>
        <input class="field" name="code" required>
    </div>
    <div class="form-row">
        <label>TYPE</label>
        <select name="type">
            <option value="percent">Percent (1-100)</option>
            <option value="fixed">Fixed amount (Rp)</option>
        </select>
    </div>
    <div class="form-row">
        <label>VALUE</label>
        <input class="field" type="number" name="value" min="1" step="any" required>
    </div>
    <div class="form-row">
        <label>MINIMUM PURCHASE</label>
        <input class="field" type="number" name="min_purchase" min="0" value="0">
    </div>
    <div class="form-row">
        <label>MAX DISCOUNT (0 = no limit)</label>
        <input class="field" type="number" name="max_discount" min="0" value="0">
    </div>
    <div class="form-row">
        <label>USAGE LIMIT (0 = unlimited)</label>
        <input class="field" type="number" name="usage_limit" min="0" value="0">
    </div>
    <div class="form-row">
        <label>EXPIRY DATE</label>
        <input class="field" type="date" name="expires_at">
    </div>

    <button class="btn">Save voucher</button>
</form>

<table class="table">
    <thead>
        <tr>
            <th>Code</th>
            <th>Value</th>
            <th>Min / Max</th>
            <th>Used</th>
            <th>Expiry</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $r): ?>
            <?php
            $expired   = $r['expires_at'] !== null && $r['expires_at'] < $today;
            $exhausted = (int)$r['usage_limit'] > 0 && (int)$r['used_count'] >= (int)$r['usage_limit'];
            ?>
            <tr>
                <td><strong><?= e($r['code']) ?></strong></td>
                <td>
                    <?php if ($r['type'] === 'percent'): ?>
                        <?= e(rtrim(rtrim((string)$r['value'], '0'), '.')) ?>%
                    <?php else: ?>
                        <?= rupiah((float)$r['value']) ?>
                    <?php endif; ?>
                </td>
                <td>
                    Min <?= rupiah((int)$r['min_purchase']) ?><br>
                    <small>Max diskon: <?= (int)$r['max_discount'] > 0 ? rupiah((int)$r['max_discount']) : 'tanpa batas' ?></small>
                </td>
                <td><?= (int)$r['used_count'] ?> / <?= (int)$r['usage_limit'] > 0 ? (int)$r['usage_limit'] : '∞' ?></td>
                <td><?= e($r['expires_at'] ?? 'No expiry') ?></td>
                <td>
                    <?php if (!$r['is_active']): ?>
                        Nonaktif
                    <?php elseif ($expired): ?>
                        Kedaluwarsa
                    <?php elseif ($exhausted): ?>
                        Kuota habis
                    <?php else: ?>
                        Aktif
                    <?php endif; ?>
                </td>
                <td class="actions">
                    <form method="post" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button style="border:0;background:none;cursor:pointer"><?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                    <form method="post" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button data-confirm="Hapus voucher ini?" class="danger" style="border:0;background:none;cursor:pointer">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
            <tr><td colspan="7">Belum ada voucher.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
<?php admin_footer(); ?>
