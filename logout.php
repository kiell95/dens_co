<?php
require_once __DIR__ . '/includes/functions.php';

// Logout hanya lewat form POST (dengan token CSRF), bukan lewat link biasa.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

verify_csrf();

$_SESSION = [];
session_destroy();

header('Location: ' . BASE_URL . '/index.php');
exit;
