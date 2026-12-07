<?php
// includes/footer.php
$extraScripts = $extraScripts ?? '';
$flash = get_flash();
?>
</main>

<footer class="site-footer py-3 px-3 px-md-4 small mt-auto">
    <div class="footer-inner d-flex flex-wrap justify-content-between gap-1">
        <span>&copy; 2026 Prodi Sistem Informasi FTI UKDW</span>
        <span>Sistem Informasi Akademik &middot; SIA2026</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<?php if ($flash): ?>
<script>
if (typeof Swal === 'undefined') {
    window.alert(<?= json_encode($flash['pesan']) ?>);
} else {
Swal.fire({
    icon: <?= json_encode($flash['status'] === 'error' ? 'error' : 'success') ?>,
    title: <?= json_encode($flash['status'] === 'error' ? 'Gagal' : 'Berhasil') ?>,
    text: <?= json_encode($flash['pesan']) ?>,
    confirmButtonColor: '#17467b',
    timer: 3000,
    timerProgressBar: true
});
}
</script>
<?php endif; ?>
<?= $extraScripts ?>
</body>
</html>
