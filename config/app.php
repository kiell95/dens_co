<?php
define('APP_NAME', 'DENS CO.');

// BASE_URL otomatis mengikuti nama folder project di htdocs
// (dens_co, dens_co_store, dll), jadi tidak perlu diubah manual.
$__root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$__proj = str_replace('\\', '/', realpath(__DIR__ . '/..'));
define('BASE_URL', rtrim(substr($__proj, strlen($__root)), '/'));

define('UPLOAD_DIR', __DIR__ . '/../uploads/payments/');
define('MAX_UPLOAD_BYTES', 3 * 1024 * 1024);

define('BANK_NAME', 'BCA');
define('BANK_ACCOUNT', '1234567890');
define('BANK_HOLDER', 'DENS CO. OFFICIAL');

define('SHIPPING_FEE', 15000);
