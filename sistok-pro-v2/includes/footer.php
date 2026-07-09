<!-- JS Libraries (CDN) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?=BASE_URL?>/assets/js/app.js"></script>

<script>
/* ── Flash Messages dari PHP Session ──────────────── */
<?php if(!empty($_SESSION['flash_success'])): ?>
document.addEventListener('DOMContentLoaded',()=>{
  Swal.fire({icon:'success',title:'Berhasil!',text:<?=json_encode($_SESSION['flash_success'])?>,
    timer:3000,timerProgressBar:true,showConfirmButton:false,
    toast:true,position:'top-end',customClass:{popup:'rounded-3'}});
});
<?php unset($_SESSION['flash_success']); endif; ?>

<?php if(!empty($_SESSION['flash_error'])): ?>
document.addEventListener('DOMContentLoaded',()=>{
  Swal.fire({icon:'error',title:'Gagal!',text:<?=json_encode($_SESSION['flash_error'])?>,
    timer:4000,timerProgressBar:true,showConfirmButton:false,
    toast:true,position:'top-end',customClass:{popup:'rounded-3'}});
});
<?php unset($_SESSION['flash_error']); endif; ?>

/* ── Logout Confirmation ───────────────────────────── */
function confirmLogout(e) {
  e.preventDefault();
  Swal.fire({
    title:'Konfirmasi Keluar',text:'Yakin ingin keluar dari sistem?',icon:'question',
    showCancelButton:true,confirmButtonColor:'#ef4444',cancelButtonColor:'#64748b',
    confirmButtonText:'<i class="fas fa-right-from-bracket me-1"></i>Ya, Keluar',
    cancelButtonText:'Batal',customClass:{popup:'rounded-3'}
  }).then(r=>{ if(r.isConfirmed) window.location.href='<?=BASE_URL?>/logout.php'; });
}
</script>

<?php if(isset($extraJs)) echo $extraJs; ?>
</body>
</html>
