<?php
/**
 * includes/alert.php
 * Komponen flash message / alert Bootstrap
 * Dipanggil di setiap halaman setelah navbar
 */

$flash = getFlash(); // ambil dan hapus flash dari session
if ($flash):
    $type    = $flash['type'];    // success, danger, warning, info
    $message = $flash['message'];

    // Mapping icon sesuai tipe alert
    $icons = [
        'success' => 'bi-check-circle-fill',
        'danger'  => 'bi-exclamation-triangle-fill',
        'warning' => 'bi-exclamation-circle-fill',
        'info'    => 'bi-info-circle-fill',
    ];
    $icon = $icons[$type] ?? 'bi-info-circle-fill';
?>
<div class="alert alert-<?= $type ?> alert-dismissible fade show d-flex align-items-center gap-2 mx-0 mb-3"
     role="alert" style="border-radius:10px;">
    <i class="bi <?= $icon ?>"></i>
    <span><?= clean($message) ?></span>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
