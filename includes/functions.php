<?php
require_once __DIR__ . '/../config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error yang pesannya aman ditampilkan langsung ke pengguna
// (beda dengan error database, yang tidak boleh bocor ke layar).
class UserError extends Exception
{
}

// ---------------------------------------------------------------
// Helpers umum
// ---------------------------------------------------------------

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function rupiah(int|float $n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

// ---------------------------------------------------------------
// Flash message
// ---------------------------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = compact('type', 'message');
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---------------------------------------------------------------
// User & akses
// ---------------------------------------------------------------

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!current_user()) {
        flash('error', 'Silakan login terlebih dahulu.');
        redirect('/login.php');
    }
}

function require_admin(): void
{
    if (!current_user()) {
        flash('error', 'Silakan login sebagai admin terlebih dahulu.');
        redirect('/admin/login.php');
    }

    if (!is_admin()) {
        http_response_code(403);
        exit('Akses ditolak. Akun pelanggan tidak dapat membuka dashboard admin.');
    }
}

// ---------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST'
        && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')
    ) {
        http_response_code(419);
        exit('Permintaan tidak valid. Muat ulang halaman.');
    }
}

// ---------------------------------------------------------------
// Keranjang & pesanan
// ---------------------------------------------------------------

function cart_count(): int
{
    return array_sum(array_map(fn($x) => (int)$x['qty'], $_SESSION['cart'] ?? []));
}

function order_status_label(string $s): string
{
    return [
        'waiting_payment' => 'Menunggu Konfirmasi',
        'processing'      => 'Diproses',
        'shipped'         => 'Dikirim',
        'completed'       => 'Selesai',
        'cancelled'       => 'Dibatalkan',
    ][$s] ?? $s;
}

function order_status_class(string $s): string
{
    return [
        'waiting_payment' => 'status-waiting',
        'processing'      => 'status-processing',
        'shipped'         => 'status-shipped',
        'completed'       => 'status-completed',
        'cancelled'       => 'status-cancelled',
    ][$s] ?? '';
}

/**
 * Samakan isi keranjang dengan data terbaru di database:
 * - produk yang diarsipkan / varian yang habis dihapus dari keranjang
 * - harga, nama, ukuran, dan fit diperbarui
 * - jumlah dibatasi sesuai stok
 * Mengembalikan daftar pesan perubahan untuk ditampilkan ke pelanggan.
 */
function refresh_cart(PDO $pdo): array
{
    $notes = [];
    if (empty($_SESSION['cart'])) {
        return $notes;
    }

    $st = $pdo->prepare(
        "SELECT v.size, v.fit, v.stock, p.name, p.price, p.image_url, p.is_active
         FROM variants v JOIN products p ON p.id=v.product_id
         WHERE v.id=?"
    );

    foreach ($_SESSION['cart'] as $vid => $item) {
        $st->execute([(int)$vid]);
        $row = $st->fetch();

        if (!$row || !$row['is_active'] || (int)$row['stock'] < 1) {
            unset($_SESSION['cart'][$vid]);
            $notes[] = $item['name'] . ' dihapus dari keranjang karena sudah tidak tersedia.';
            continue;
        }

        if ((int)$row['price'] !== (int)$item['price']) {
            $notes[] = 'Harga ' . $row['name'] . ' diperbarui menjadi ' . rupiah((int)$row['price']) . '.';
        }

        $qty = min((int)$item['qty'], (int)$row['stock']);
        if ($qty < (int)$item['qty']) {
            $notes[] = 'Jumlah ' . $row['name'] . ' disesuaikan dengan stok tersedia (' . $qty . ').';
        }

        $_SESSION['cart'][$vid] = [
            'variant_id' => (int)$vid,
            'product_id' => $item['product_id'],
            'name'       => $row['name'],
            'price'      => (int)$row['price'],
            'size'       => $row['size'],
            'fit'        => $row['fit'],
            'qty'        => $qty,
            'image_url'  => $row['image_url'],
        ];
    }

    if (empty($_SESSION['cart'])) {
        unset($_SESSION['cart']);
    }

    return $notes;
}
