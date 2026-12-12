// Toggle menu navigasi (mobile)
document.querySelector('.menu-toggle')?.addEventListener('click', () => {
    document.querySelector('.main-nav')?.classList.toggle('open');
});

// Konfirmasi sebelum aksi berbahaya (mis. arsipkan produk)
document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (e) => {
        if (!confirm(el.dataset.confirm)) {
            e.preventDefault();
        }
    });
});

// Konfirmasi khusus form pesanan admin: hanya muncul jika status dipilih "cancelled"
document.querySelectorAll('form[data-confirm-cancel]').forEach((form) => {
    form.addEventListener('submit', (e) => {
        if (form.elements.status.value === 'cancelled' && !confirm(form.dataset.confirmCancel)) {
            e.preventDefault();
        }
    });
});
