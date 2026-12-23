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

// Filter Shop: langsung diterapkan saat pilihan diganti
document.querySelectorAll('[data-auto-submit]').forEach((el) => {
    el.addEventListener('change', () => el.form.submit());
});

const msgs = document.querySelectorAll('#announce .msg');
let i = 0;
setInterval(() => {
    msgs[i].classList.remove('is-active');
    i = (i + 1) % msgs.length;
    msgs[i].classList.add('is-active');
}, 1500); 