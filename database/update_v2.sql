-- =====================================================
-- UPDATE V2 - batas pemakaian voucher
-- Aman dijalankan berulang kali (tidak menghapus data).
-- Untuk MariaDB (XAMPP). Pilih database dens_co dulu di phpMyAdmin.
-- =====================================================

ALTER TABLE vouchers
    ADD COLUMN IF NOT EXISTS usage_limit INT NOT NULL DEFAULT 0 AFTER max_discount,
    ADD COLUMN IF NOT EXISTS used_count  INT NOT NULL DEFAULT 0 AFTER usage_limit;
