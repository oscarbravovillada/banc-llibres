<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/helpers/Database.php';
require_once __DIR__ . '/src/helpers/Auth.php';
require_once __DIR__ . '/src/helpers/LogProfessors.php';

Auth::requireLogin();
Auth::requireAdmin();

$titolPagina  = 'Log d\'activitat';
$paginaActiva = 'log_activitat';

// Filtres
$filtreUsuari = (int)($_GET['usuari_id'] ?? 0);
$filtreAccio  = trim($_GET['accio'] ?? '');
$filtreDies   = (int)($_GET['dies'] ?? 30);
$filtreDies   = in_array($filtreDies, [7, 14, 30, 60, 90, 0]) ? $filtreDies : 30;

$pagina     = max(1, (int)($_GET['p'] ?? 1));
$perPagina  = 50;
$offset     = ($pagina - 1) * $perPagina;

// Construir WHERE
$where  = ['1=1'];
$params = [];

if ($filtreUsuari) {
    $where[]  = 'l.usuari_id = ?';
    $params[] = $filtreUsuari;
}
if ($filtreAccio) {
    $where[]  = 'l.accio LIKE ?';
    $params[] = '%' . $filtreAccio . '%';
}
if ($filtreDies > 0) {
    $where[]  = 'l.creat_at >= DATE_SUB(NOW(), INTERVAL ? DAY)';
    $params[] = $filtreDies;
}

$whereStr = implode(' AND ', $where);

// Total per paginació
$total = (int) Database::fetchOne(
    "SELECT COUNT(*) n FROM log_professors l WHERE {$whereStr}",
    $params
)['n'];

$totalPagines = max(1, (int)ceil($total / $perPagina));

// Registres paginats
$logs = Database::fetchAll(
    "SELECT l.id, l.accio, l.detalls, l.ip, l.url, l.creat_at,
            CONCAT(u.nom, ' ', u.cognoms) AS nom_usuari,
            u.rol AS usuari_rol
     FROM log_professors l
     JOIN usuaris u ON u.id = l.usuari_id
     WHERE {$whereStr}
     ORDER BY l.creat_at DESC
     LIMIT {$perPagina} OFFSET {$offset}",
    $params
);

// Per al filtre d'usuaris
$professors = Database::fetchAll(
    "SELECT id, CONCAT(nom, ' ', cognoms) AS nom_complet, rol
     FROM usuaris WHERE actiu = 1 ORDER BY cognoms, nom"
);

// Resum per professor (últims 30 dies)
$resum = Database::fetchAll(
    "SELECT CONCAT(u.nom, ' ', u.cognoms) AS nom_usuari, u.rol,
            COUNT(*) AS total_accions,
            MAX(l.creat_at) AS ultima_accio
     FROM log_professors l
     JOIN usuaris u ON u.id = l.usuari_id
     WHERE l.creat_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
     GROUP BY l.usuari_id
     ORDER BY total_accions DESC
     LIMIT 10"
);

include __DIR__ . '/src/views/layout_top.php'; ?>

<!-- Filtres -->
<div class="card mb-4">
  <div class="card-body" style="padding:1rem">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-sm-3">
        <label class="form-label form-label-sm">Professor</label>
        <select name="usuari_id" class="form-select form-select-sm">
          <option value="">Tots els professors</option>
          <?php foreach ($professors as $p): ?>
          <option value="<?= $p['id'] ?>" <?= $filtreUsuari == $p['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($p['nom_complet']) ?>
            <?= $p['rol'] === 'admin' ? ' (Admin)' : '' ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-3">
        <label class="form-label form-label-sm">Acció conté</label>
        <input type="text" name="accio" class="form-control form-control-sm"
               value="<?= htmlspecialchars($filtreAccio) ?>" placeholder="prestec, devolucio...">
      </div>
      <div class="col-sm-2">
        <label class="form-label form-label-sm">Període</label>
        <select name="dies" class="form-select form-select-sm">
          <option value="7"  <?= $filtreDies==7  ? 'selected':'' ?>>Últims 7 dies</option>
          <option value="14" <?= $filtreDies==14 ? 'selected':'' ?>>Últims 14 dies</option>
          <option value="30" <?= $filtreDies==30 ? 'selected':'' ?>>Últims 30 dies</option>
          <option value="60" <?= $filtreDies==60 ? 'selected':'' ?>>Últims 60 dies</option>
          <option value="90" <?= $filtreDies==90 ? 'selected':'' ?>>Últims 90 dies</option>
          <option value="0"  <?= $filtreDies==0  ? 'selected':'' ?>>Tot l'historial</option>
        </select>
      </div>
      <div class="col-sm-auto">
        <button type="submit" class="btn btn-primary btn-sm">
          <i class="bi bi-funnel-fill"></i> Filtrar
        </button>
        <a href="<?= BASE_URL ?>/log_activitat.php" class="btn btn-secondary btn-sm ms-1">
          <i class="bi bi-x"></i> Netejar
        </a>
      </div>
      <div class="col-sm-auto ms-auto">
        <small class="text-muted"><strong><?= $total ?></strong> registres</small>
      </div>
    </form>
  </div>
</div>

<div class="row g-4">

  <!-- Log principal -->
  <div class="col-lg-9">
    <div class="card">
      <div class="card-header-bl">
        <i class="bi bi-journal-text"></i> Accions registrades
        <small class="ms-2 fw-normal opacity-75">
          Pàg. <?= $pagina ?> / <?= $totalPagines ?>
        </small>
      </div>
      <div class="table-responsive">
        <table class="table table-bl mb-0" style="font-size:.85rem">
          <thead>
            <tr>
              <th>Data i hora</th>
              <th>Professor</th>
              <th>Acció</th>
              <th>Detalls</th>
              <th>IP</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$logs): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Cap registre per als filtres seleccionats.</td></tr>
            <?php endif; ?>
            <?php foreach ($logs as $l): ?>
            <tr>
              <td style="white-space:nowrap;color:var(--bs-secondary-color)">
                <?= date('d/m/Y', strtotime($l['creat_at'])) ?><br>
                <small><?= date('H:i:s', strtotime($l['creat_at'])) ?></small>
              </td>
              <td>
                <span class="fw-semibold"><?= htmlspecialchars($l['nom_usuari']) ?></span>
                <?php if ($l['usuari_rol'] === 'admin'): ?>
                  <span class="badge ms-1" style="background:#7c3aed;color:#fff;font-size:.68rem">Admin</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= self_badgeAccio($l['accio']) ?>" style="font-size:.75rem">
                  <?= htmlspecialchars($l['accio']) ?>
                </span>
              </td>
              <td style="max-width:280px;word-break:break-word">
                <?= htmlspecialchars($l['detalls'] ?? '') ?>
              </td>
              <td style="font-family:'IBM Plex Mono',monospace;font-size:.78rem;color:var(--bs-secondary-color)">
                <?= htmlspecialchars($l['ip'] ?? '') ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Paginació -->
      <?php if ($totalPagines > 1): ?>
      <div class="d-flex justify-content-center py-3">
        <nav>
          <ul class="pagination pagination-sm mb-0">
            <?php for ($i = max(1, $pagina-3); $i <= min($totalPagines, $pagina+3); $i++): ?>
            <li class="page-item <?= $i == $pagina ? 'active' : '' ?>">
              <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['p'=>$i])) ?>">
                <?= $i ?>
              </a>
            </li>
            <?php endfor; ?>
          </ul>
        </nav>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Resum per professor -->
  <div class="col-lg-3">
    <div class="card">
      <div class="card-header-bl" style="font-size:.88rem">
        <i class="bi bi-bar-chart-fill"></i> Top activitat (30 dies)
      </div>
      <div class="list-group list-group-flush">
        <?php if (!$resum): ?>
          <div class="list-group-item text-muted" style="font-size:.83rem">Sense dades</div>
        <?php endif; ?>
        <?php foreach ($resum as $r): ?>
        <a href="?usuari_id=<?= array_search($r['nom_usuari'],
            array_column($professors, 'nom_complet', 'id')) ?: '' ?>"
           class="list-group-item list-group-item-action py-2 px-3"
           style="font-size:.83rem;text-decoration:none">
          <div class="d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><?= htmlspecialchars($r['nom_usuari']) ?></span>
            <span class="badge" style="background:#1a4fa0;color:#fff"><?= $r['total_accions'] ?></span>
          </div>
          <div style="font-size:.72rem;color:var(--bs-secondary-color)">
            Última: <?= date('d/m H:i', strtotime($r['ultima_accio'])) ?>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Exportar CSV -->
    <div class="card mt-3">
      <div class="card-body py-2 px-3">
        <a href="<?= BASE_URL ?>/admin/export_log.php?<?= http_build_query(array_filter([
            'usuari_id' => $filtreUsuari,
            'accio'     => $filtreAccio,
            'dies'      => $filtreDies,
        ])) ?>" class="btn btn-sm btn-outline-secondary w-100">
          <i class="bi bi-file-earmark-arrow-down"></i> Exportar CSV
        </a>
      </div>
    </div>
  </div>

</div>

<?php
// Helper local per donar color al badge de l'acció
function self_badgeAccio(string $accio): string {
    if (str_contains($accio, 'prestec'))        return 'badge-estat-actiu';
    if (str_contains($accio, 'devolucio'))      return 'badge-estat-bo';
    if (str_contains($accio, 'incidencia'))     return 'badge-estat-deteriorat';
    if (str_contains($accio, 'substitucio'))    return 'badge-estat-perdut';
    if (str_contains($accio, 'login'))          return 'badge-estat-nou';
    return '';
}
?>

<style>
.badge-estat-nou        { background:#1a4fa0;color:#fff }
.badge-estat-actiu      { background:#059669;color:#fff }
.badge-estat-bo         { background:#0891b2;color:#fff }
.badge-estat-deteriorat { background:#d97706;color:#fff }
.badge-estat-perdut     { background:#dc2626;color:#fff }
</style>

<?php include __DIR__ . '/src/views/layout_bottom.php'; ?>
