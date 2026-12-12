<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (current_user() && is_admin()) {
    redirect('/admin/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = $pdo->prepare("SELECT * FROM users WHERE email=? AND role='admin' LIMIT 1");
    $st->execute([$email]);
    $user = $st->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'    => (int)$user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];
        redirect('/admin/index.php');
    }

    $error = 'Email atau password admin tidak sesuai.';
}

$page_title = 'Admin Login';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-wrap">
    <form class="form-card" method="post" autocomplete="on">
        <div class="eyebrow">DENS CO. MANAGEMENT</div>
        <h1>Admin sign in</h1>
        <p class="section-sub">Masuk menggunakan akun admin toko.</p>

        <?php if ($error): ?>
            <p class="alert error"><?= e($error) ?></p>
        <?php endif; ?>

        <?php $flash = take_flash(); ?>
        <?php if ($flash): ?>
            <p class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></p>
        <?php endif; ?>

        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

        <div class="form-row">
            <label>EMAIL ADMIN</label>
            <input class="field" type="email" name="email" required autofocus>
        </div>
        <div class="form-row">
            <label>PASSWORD</label>
            <input class="field" type="password" name="password" required>
        </div>

        <button class="btn" type="submit">Masuk ke dashboard</button>

        <p class="form-help"><a href="<?= BASE_URL ?>/index.php">← Kembali ke toko</a></p>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
