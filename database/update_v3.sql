-- =====================================================
-- UPDATE V3 - role disederhanakan: hanya 'customer' dan 'admin'
-- Aman dijalankan berulang kali. Pilih database dens_co dulu.
-- =====================================================

-- Akun staff/owner (jika ada) dijadikan admin supaya tidak kehilangan akses.
UPDATE users SET role = 'admin' WHERE role IN ('staff', 'owner');

ALTER TABLE users
    MODIFY role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer';
