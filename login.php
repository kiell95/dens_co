<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $st = $pdo->prepare("SELECT * FROM users WHERE email=?");
    $st->execute([trim($_POST['email'] ?? '')]);
    $u = $st->fetch();

    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'    => $u['id'],
            'name'  => $u['name'],
            'email' => $u['email'],
            'role'  => $u['role'],
        ];
        redirect($u['role'] === 'customer' ? '/index.php' : '/admin/index.php');
    }

    flash('error', 'Email atau password tidak sesuai.');
}

$page_title = 'Login';
require __DIR__ . '/includes/header.php';
?>
<div class="page-wrap">
    <form class="form-card" method="post">
        <div class="eyebrow">Welcome back</div>
        <h1>Login</h1>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

        <div class="form-row">
            <label>EMAIL</label>
            <input class="field" type="email" name="email" required>
        </div>
        <div class="form-row">
            <label>PASSWORD</label>
            <input class="field" type="password" name="password" required>
        </div>

        <button class="btn" type="submit">Sign in</button>

        <p class="form-help">New to DENS CO.? <a href="<?= BASE_URL ?>/register.php"><u>Create account</u></a></p>
        <p class="form-help"><a href="<?= BASE_URL ?>/admin/login.php">Login khusus admin →</a></p>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
