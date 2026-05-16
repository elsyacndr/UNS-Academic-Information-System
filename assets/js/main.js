/**
 * assets/js/main.js
 * JavaScript utama untuk PTIK UNS Academic Information System
 */

// ===== SIDEBAR TOGGLE (Mobile) =====
document.addEventListener('DOMContentLoaded', function () {

    const sidebarToggle  = document.getElementById('sidebarToggle');
    const sidebar        = document.getElementById('sidebar');
    const mainContent    = document.querySelector('.main-content');

    // Buat overlay element untuk menutup sidebar di mobile
    let overlay = document.querySelector('.sidebar-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);
    }

    // Toggle sidebar saat tombol diklik
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });
    }

    // Tutup sidebar saat overlay diklik
    overlay.addEventListener('click', function () {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
    });

    // ===== LIVE CLOCK =====
    const clockEl = document.getElementById('liveClock');
    if (clockEl) {
        function updateClock() {
            const now = new Date();
            const options = {
                weekday: 'short',
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            };
            clockEl.textContent = now.toLocaleString('id-ID', options);
        }
        updateClock();
        setInterval(updateClock, 1000); // update setiap detik
    }

    // ===== AUTO DISMISS ALERT =====
    // Alert otomatis hilang setelah 5 detik
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });

    // ===== CONFIRM DELETE =====
    // Semua tombol dengan class 'btn-delete' akan minta konfirmasi
    document.querySelectorAll('.btn-delete').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            const name = this.dataset.name || 'data ini';
            if (!confirm('Yakin ingin menghapus ' + name + '?\nTindakan ini tidak dapat dibatalkan.')) {
                e.preventDefault();
            }
        });
    });

    // ===== PREVIEW FOTO =====
    // Preview foto sebelum diupload
    const photoInput = document.getElementById('photoInput');
    const photoPreview = document.getElementById('photoPreview');
    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                // Validasi tipe file
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WEBP.');
                    this.value = '';
                    return;
                }
                // Validasi ukuran (max 2MB)
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran file terlalu besar. Maksimal 2MB.');
                    this.value = '';
                    return;
                }
                // Tampilkan preview
                const reader = new FileReader();
                reader.onload = function (e) {
                    photoPreview.src = e.target.result;
                    photoPreview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // ===== SEARCH REALTIME (opsional, untuk tabel kecil) =====
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        // Jika ada form search, submit otomatis setelah berhenti mengetik
        let searchTimer;
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                // Hanya auto-submit jika panjang >= 3 karakter atau kosong
                const val = searchInput.value.trim();
                if (val.length >= 3 || val.length === 0) {
                    searchInput.closest('form').submit();
                }
            }, 600);
        });
    }

    // ===== HITUNG NILAI AKHIR OTOMATIS =====
    // Di form input nilai, hitung nilai akhir secara realtime
    const tugasInput = document.getElementById('tugas');
    const utsInput   = document.getElementById('uts');
    const uasInput   = document.getElementById('uas');
    const finalInput = document.getElementById('final_score');
    const gradeInput = document.getElementById('grade');

    function hitungNilai() {
        if (!tugasInput || !utsInput || !uasInput) return;

        const tugas = parseFloat(tugasInput.value) || 0;
        const uts   = parseFloat(utsInput.value)   || 0;
        const uas   = parseFloat(uasInput.value)    || 0;

        // Formula: 30% tugas + 30% UTS + 40% UAS
        const final = (tugas * 0.30) + (uts * 0.30) + (uas * 0.40);
        const finalRounded = Math.round(final * 100) / 100;

        if (finalInput) finalInput.value = finalRounded.toFixed(2);

        // Hitung grade
        let grade = '';
        if (finalRounded >= 85)      grade = 'A';
        else if (finalRounded >= 80) grade = 'A-';
        else if (finalRounded >= 75) grade = 'B+';
        else if (finalRounded >= 70) grade = 'B';
        else if (finalRounded >= 65) grade = 'B-';
        else if (finalRounded >= 60) grade = 'C+';
        else if (finalRounded >= 55) grade = 'C';
        else if (finalRounded >= 50) grade = 'D';
        else                         grade = 'E';

        if (gradeInput) gradeInput.value = grade;
    }

    if (tugasInput) tugasInput.addEventListener('input', hitungNilai);
    if (utsInput)   utsInput.addEventListener('input', hitungNilai);
    if (uasInput)   uasInput.addEventListener('input', hitungNilai);

    // ===== TOOLTIP BOOTSTRAP =====
    const tooltipEls = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipEls.forEach(function (el) {
        new bootstrap.Tooltip(el);
    });

});
