document.addEventListener('DOMContentLoaded', () => {
    const navToggle = document.querySelector('.navbar-toggler');
    const mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        mainNav.addEventListener('shown.bs.collapse', () => navToggle.setAttribute('aria-label', 'Tutup menu navigasi'));
        mainNav.addEventListener('hidden.bs.collapse', () => navToggle.setAttribute('aria-label', 'Buka menu navigasi'));
    }

    document.querySelectorAll('.btn-logout').forEach((link) => {
        link.addEventListener('click', (ev) => {
            ev.preventDefault();
            if (typeof Swal === 'undefined') {
                if (window.confirm('Keluar dari sistem? Sesi login Anda akan diakhiri.')) {
                    window.location.href = link.href;
                }
                return;
            }
            Swal.fire({
                title: 'Keluar dari sistem?',
                text: 'Sesi login Anda akan diakhiri.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#17467b',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Logout',
                cancelButtonText: 'Batal'
            }).then((res) => {
                if (res.isConfirmed) {
                    window.location.href = link.href;
                }
            });
        });
    });

    document.querySelectorAll('.btn-hapus').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = btn.closest('form');
            const label = btn.dataset.label || 'data ini';
            if (typeof Swal === 'undefined') {
                if (form && window.confirm(`Yakin ingin menghapus data ${label}? Data akan dihapus permanen.`)) {
                    form.submit();
                }
                return;
            }
            Swal.fire({
                title: 'Yakin ingin menghapus?',
                text: `Data ${label} akan dihapus permanen.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#17467b',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed && form) {
                    form.submit();
                }
            });
        });
    });
});
