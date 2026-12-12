<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name  = trim($_POST['name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!$name || !$email || strlen($pass) < 8) {
        flash('error', 'Lengkapi data. Password minimal 8 karakter.');
    } else {
        try {
            $st = $pdo->prepare(
                "INSERT INTO users(name,email,phone,password,role) VALUES(?,?,?,?, 'customer')"
            );
            $st->execute([$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);

            flash('success', 'Akun berhasil dibuat. Silakan login.');
            redirect('/login.php');
        } catch (PDOException $e) {
            flash('error', 'Email sudah digunakan.');
        }
    }
}

$page_title = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<div class="page-wrap">
    <form class="form-card" method="post">
        <div class="eyebrow">Join the community</div>
        <h1>Create account</h1>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

        <div class="form-row">
            <label>FULL NAME</label>
            <input class="field" name="name" required>
        </div>
        <div class="form-row">
            <label>EMAIL</label>
            <input class="field" type="email" name="email" required>
        </div>
        <div class="form-row">
            <label>PHONE</label>
            <input class="field" name="phone">
        </div>
        <div class="form-row">
            <label>PASSWORD</label>
            <input class="field" type="password" name="password" minlength="8" required>
        </div>

        <button class="btn" type="submit">Create account</button>

        <p class="form-help">Already have an account? <a href="<?= BASE_URL ?>/login.php"><u>Login</u></a></p>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
