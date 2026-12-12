# DENS CO. — Premium Denim Store

DENS CO. adalah project UAS dari Kelompok 4 yang beranggotakan:
- Akmal
- Devan
- Fajar
- Rizki
- Robby

Full-stack starter e-commerce built with PHP Native + MySQL for XAMPP.

## Requirements
- PHP 8.0+
- MySQL / MariaDB
- XAMPP (Apache + MySQL)
- Browser

## Setup
1. Extract `dens_co.zip` into `C:\xampp\htdocs\`.
2. Start Apache and MySQL from XAMPP.
3. Open phpMyAdmin: `http://localhost/phpmyadmin`.
4. Import `database/dens_co.sql`.
5. Check database settings in `config/database.php` (default XAMPP: user `root`, empty password).
6. Open `http://localhost/dens_co_store/`.

## Update database (jika sudah pernah import versi lama)
Jalankan berurutan di phpMyAdmin (pilih database `dens_co`, tab SQL/Import).
Keduanya aman dan tidak menghapus data:
1. `database/update_v2.sql` : kolom batas pemakaian voucher.
2. `database/update_v3.sql` : role disederhanakan jadi `customer` dan `admin`
   (akun `staff`/`owner` yang mungkin ada diubah menjadi `admin`).

Jika import dari awal memakai `dens_co.sql` terbaru, langkah ini tidak perlu.

## Login admin
- URL: `http://localhost/dens_co_store/admin/login.php`
- Email: `admin@densco.test`
- Password: `password`

Gunakan akun admin hanya untuk pengelolaan toko. Segera ganti password demo setelah berhasil masuk. Akun customer tidak memiliki akses ke dashboard admin.

## Included
- Customer registration/login
- Product catalogue, search and category filter
- Product detail with size/fit selection
- Shopping cart
- Checkout with manual bank transfer
- Payment proof upload
- Customer order history and tracking
- Dedicated admin login (role `admin`), dashboard ringkasan, product CRUD (dengan varian awal), tambah varian dan update stok, order status/payment verification
- Voucher management
- Sales report

## Notes
- Shipping fee is entered as a fixed manual amount in `config/app.php`.
- Payment gateway, courier API and automatic offline stock sync are intentionally excluded to match the project report.
- Replace demo product image paths in `assets/images/` with licensed product photography.
