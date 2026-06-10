<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/helpers/Database.php';
require_once __DIR__ . '/../src/helpers/Auth.php';

Auth::requireLogin();
Auth::requireAdmin();

$titolPagina  = 'Contrasenyes CSV';
$paginaActiva = 'descarregar_contrasenyes';

// Descàrrega directa inline (absorbeix download.php)
if (isset($_GET['descarregar'])) {
    $file = basename($_GET['descarregar']);
    $path = __DIR__ . '/../private/exports/' . $file;
    if ($file && preg_match('/^[\w\-]+\.csv$/i', $file) && file_exists($path)) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        readfile($path);
        exit;
    }
    http_response_code(404); die("Fitxer no trobat");
}

// Visualitzar PDF inline (absorbeix veure_pdf.php)
if (isset($_GET['pdf'])) {
    $fitxer = basename($_GET['pdf']);
    $ruta   = PDF_DIR . $fitxer;
    if ($fitxer && preg_match('/^[\w\-]+\.pdf$/i', $fitxer) && file_exists($ruta)) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $fitxer . '"');
        readfile($ruta);
        exit;
    }
    http_response_code(404); die("PDF no trobat");
}

$dir   = __DIR__ . '/../private/exports/';
$files = glob($dir . '*.csv') ?: [];
sort($files);

include __DIR__ . '/../src/views/layout_top.php';
?>

<div class="card" style="max-width:680px;margin:0 auto">
  <div class="card-header-bl">
    <i class="bi bi-file-earmark-arrow-down"></i> Contrasenyes CSV
  </div>
  <div class="card-body">

    <?php if (empty($files)): ?>
      <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle me-1"></i>
        Encara no s'ha generat cap fitxer de contrasenyes.
        Importa alumnes per crear-los automàticament.
      </div>
    <?php else: ?>
      <p class="text-muted mb-3" style="font-size:.9rem">Selecciona un fitxer per descarregar-lo:</p>
      <?php foreach ($files as $file): ?>
      <div class="d-flex align-items-center justify-content-between px-3 py-2 mb-2 rounded-3"
           style="background:var(--bl-codi-bg)">
        <div>
          <i class="bi bi-file-earmark-spreadsheet me-2" style="color:#2e7d32"></i>
          <strong style="font-family:'IBM Plex Mono',monospace;font-size:.9rem">
            <?= htmlspecialchars(basename($file)) ?>
          </strong>
        </div>
        <a class="btn btn-sm btn-primary"
           href="<?= BASE_URL ?>/admin/descarregar_contrasenyes.php?descarregar=<?= urlencode(basename($file)) ?>">
          <i class="bi bi-download"></i> Descarregar
        </a>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <a href="<?= BASE_URL ?>/index.php" class="btn btn-secondary mt-3">
      <i class="bi bi-arrow-left"></i> Tornar
    </a>
  </div>
</div>

<?php include __DIR__ . '/../src/views/layout_bottom.php'; ?>
