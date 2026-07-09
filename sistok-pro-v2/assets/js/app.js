/**
 * SiStok Pro v2 — Custom JavaScript Utilities
 */

// ── Format Rupiah ─────────────────────────────────────────────
function formatRupiah(angka) {
    return 'Rp ' + parseInt(angka || 0).toLocaleString('id-ID');
}

// ── Format Number Indonesia ────────────────────────────────────
function formatNumber(angka) {
    return parseInt(angka || 0).toLocaleString('id-ID');
}

// ── Toast Notification (shorthand) ────────────────────────────
function toastSuccess(msg) {
    Swal.fire({
        icon: 'success', title: 'Berhasil!', text: msg,
        timer: 3000, timerProgressBar: true, showConfirmButton: false,
        toast: true, position: 'top-end', customClass: { popup: 'rounded-3' }
    });
}

function toastError(msg) {
    Swal.fire({
        icon: 'error', title: 'Gagal!', text: msg,
        timer: 4000, timerProgressBar: true, showConfirmButton: false,
        toast: true, position: 'top-end', customClass: { popup: 'rounded-3' }
    });
}

// ── Confirm Delete (global override) ──────────────────────────
function confirmDelete(url, nama) {
    Swal.fire({
        title: 'Hapus Data?',
        html: `Yakin ingin menghapus <strong>${nama || 'data ini'}</strong>?<br>
               <small class="text-muted">Tindakan ini tidak dapat dibatalkan.</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<i class="fas fa-trash me-1"></i>Ya, Hapus',
        cancelButtonText: '<i class="fas fa-times me-1"></i>Batal',
        customClass: { popup: 'rounded-3', confirmButton: 'rounded-2', cancelButton: 'rounded-2' }
    }).then(result => {
        if (result.isConfirmed) window.location.href = url;
    });
}

// ── Confirm Toggle Status ──────────────────────────────────────
function confirmToggle(url, nama, status) {
    const aksi = status == '1' ? 'Nonaktifkan' : 'Aktifkan';
    const color = status == '1' ? '#64748b' : '#10b981';
    Swal.fire({
        title: aksi + ' User?',
        text: `${aksi} akun ${nama}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: color,
        cancelButtonColor: '#ef4444',
        confirmButtonText: `Ya, ${aksi}`,
        cancelButtonText: 'Batal',
        customClass: { popup: 'rounded-3' }
    }).then(result => {
        if (result.isConfirmed) window.location.href = url;
    });
}

// ── Sidebar Toggle (Mobile) ────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    // Close sidebar on outside click (mobile)
    document.addEventListener('click', e => {
        const sidebar = document.getElementById('sidebar');
        const toggler = document.getElementById('sidebarToggler');
        if (sidebar && toggler && !sidebar.contains(e.target) && !toggler.contains(e.target)) {
            sidebar.classList.remove('show');
        }
    });

    // Initialize all Bootstrap tooltips
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        new bootstrap.Tooltip(el, { trigger: 'hover' });
    });

    // Auto-dismiss alerts after 5 seconds
    document.querySelectorAll('.alert-dismissible').forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });
});

// ── Print Page ────────────────────────────────────────────────
function printPage() {
    window.print();
}

// ── DataTables Default Indonesian Language ─────────────────────
const dtLang = {
    search: '🔍 Filter & Cari:',
    searchPlaceholder: 'Ketik untuk mencari...',
    lengthMenu: 'Tampilkan _MENU_ data',
    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
    infoEmpty: 'Tidak ada data',
    infoFiltered: '(difilter dari _MAX_ total)',
    zeroRecords: 'Tidak ada data yang cocok',
    paginate: {
        first: '«', last: '»', next: '›', previous: '‹'
    },
    emptyTable: 'Belum ada data tersedia'
};
