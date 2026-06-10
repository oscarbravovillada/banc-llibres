<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/helpers/Database.php';
require_once __DIR__ . '/../src/helpers/Auth.php';

Auth::requireLogin();

$titolPagina  = "Fitxa de l'alumne";
$paginaActiva = "prestecs";

$alumne_id = (int)($_GET['id'] ?? 0);
if (!$alumne_id) {
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

Auth::requireAccessToAlumne($alumne_id);

$alumne = Database::fetchOne(
    "SELECT a.*, c.nom AS classe_nom, CONCAT(u.nom,' ',u.cognoms) AS tutor_nom
     FROM alumnes a
     JOIN classes c ON a.classe_id = c.id
     LEFT JOIN usuaris u ON c.tutor_id = u.id
     WHERE a.id = ?",
    [$alumne_id]
);
if (!$alumne) die("Alumne no trobat.");

$lot = Database::fetchOne("SELECT * FROM lots WHERE alumne_id = ?", [$alumne_id]);

// Exemplars del lot (matèries comunes)
$exemplars_lot = [];
if ($lot) {
    $exemplars_lot = Database::fetchAll(
        "SELECT e.*, l.titol, m.nom AS materia_nom
         FROM exemplars e
         JOIN llibres l ON e.llibre_id = l.id
         JOIN materies m ON l.materia_id = m.id
         WHERE e.lot_id = ?
         ORDER BY m.nom",
        [$lot['id']]
    );
}

// Optatives actives de l'alumne
$optatives = Database::fetchAll(
    "SELECT e.*, l.titol, m.nom AS materia_nom
     FROM exemplars e
     JOIN llibres l ON e.llibre_id = l.id
     JOIN materies m ON l.materia_id = m.id
     WHERE e.alumne_id = ? AND e.lot_id IS NULL
     ORDER BY m.nom",
    [$alumne_id]
);

// Recompte de llibres actius
$total_actius = array_reduce(
    array_merge($exemplars_lot, $optatives),
    fn($c, $e) => $c + ($e['disponible'] == 0 && $e['estat'] !== 'perdut' ? 1 : 0),
    0
);
$total_llibres = count($exemplars_lot) + count($optatives);

// Missatge d'acció completada
$ok = $_GET['ok'] ?? '';
$okMissatges = [
    'canvi_optativa' => 'Canvi d\'optativa registrat correctament.',
];

include __DIR__ . '/../src/views/layout_top.php'; ?>

<?php if ($ok && isset($okMissatges[$ok])): ?>
<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($okMissatges[$ok]) ?></div>
<?php endif; ?>

<!-- ── CAPÇALERA ALUMNE ───────────────────────────────────────── -->
<div class="card mb-3">
  <div class="card-header-bl">
    <i class="bi bi-person-badge"></i>
    <?= htmlspecialchars($alumne['cognoms'] . ', ' . $alumne['nom']) ?>
    <small class="ms-2 fw-normal opacity-75">
      <?= htmlspecialchars($alumne['classe_nom']) ?>
      <?php if ($alumne['tutor_nom']): ?>· <?= htmlspecialchars($alumne['tutor_nom']) ?><?php endif; ?>
    </small>
  </div>
  <div class="card-body">

    <!-- Meta info -->
    <div class="row g-3 mb-4" style="font-size:.88rem">
      <?php if ($lot): ?>
      <div class="col-sm-auto">
        <span class="text-muted d-block">Lot assignat</span>
        <span class="codi-exemplar"><?= htmlspecialchars($lot['codi']) ?></span>
      </div>
      <?php endif; ?>
      <?php if ($alumne['email_familia']): ?>
      <div class="col-sm-auto">
        <span class="text-muted d-block">Email família</span>
        <span><?= htmlspecialchars($alumne['email_familia']) ?></span>
      </div>
      <?php endif; ?>
      <div class="col-sm-auto">
        <span class="text-muted d-block">Llibres assignats</span>
        <strong><?= $total_actius ?> / <?= $total_llibres ?></strong>
      </div>
    </div>

    <!-- ── ACCIONS PRINCIPALS ─────────────────────────────── -->
    <div class="mb-1" style="font-size:.75rem;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em">
      Accions principals
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3">

      <?php if (!$lot): ?>
      <a href="<?= BASE_URL ?>/prestecs/assignar_lot.php?alumne_id=<?= $alumne_id ?>" class="btn btn-primary">
        <i class="bi bi-box-seam"></i> Assignar lot
      </a>
      <?php endif; ?>

      <a href="<?= BASE_URL ?>/prestecs/devolucio.php?alumne_id=<?= $alumne_id ?>" class="btn btn-success">
        <i class="bi bi-arrow-return-left"></i> Registrar devolució
      </a>

      <a href="<?= BASE_URL ?>/prestecs/reenviar.php?alumne_id=<?= $alumne_id ?>" class="btn btn-outline-info">
        <i class="bi bi-envelope"></i> Enviar albarà
      </a>

    </div>

    <!-- ── GESTIÓ OPTATIVES ───────────────────────────────── -->
    <div class="mb-1" style="font-size:.75rem;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em">
      Gestió d'optatives
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3">

      <a href="<?= BASE_URL ?>/prestecs/afegir_optativa.php?alumne_id=<?= $alumne_id ?>" class="btn btn-outline-primary">
        <i class="bi bi-plus-circle"></i> Afegir optativa
      </a>

      <a href="<?= BASE_URL ?>/prestecs/canviar_optativa.php?alumne_id=<?= $alumne_id ?>"
         class="btn btn-outline-primary <?= !$optatives ? 'disabled' : '' ?>"
         <?= !$optatives ? 'aria-disabled="true"' : '' ?>>
        <i class="bi bi-arrow-left-right"></i> Canviar optativa
      </a>

    </div>

    <!-- ── INCIDÈNCIES ────────────────────────────────────── -->
    <div class="mb-1" style="font-size:.75rem;font-weight:600;color:#e53935;text-transform:uppercase;letter-spacing:.05em">
      Incidències
    </div>
    <div class="d-flex flex-wrap gap-2">

      <a href="<?= BASE_URL ?>/prestecs/incidencia.php?alumne_id=<?= $alumne_id ?>&tipus=perdut"
         class="btn btn-outline-danger">
        <i class="bi bi-x-circle"></i> Marcar llibre perdut
      </a>

      <a href="<?= BASE_URL ?>/prestecs/incidencia.php?alumne_id=<?= $alumne_id ?>&tipus=deteriorament_greu"
         class="btn btn-outline-warning">
        <i class="bi bi-tools"></i> Deteriorament
      </a>

    </div>

  </div>
</div>

<!-- ── LOT COMÚ ──────────────────────────────────────────────── -->
<div class="card mb-3">
  <div class="card-header-bl"><i class="bi bi-box-seam"></i> Lot comú de matèries</div>
  <div class="card-body" style="padding:0">
    <?php if (!$lot): ?>
      <div class="alert alert-warning m-3 mb-3">
        <i class="bi bi-exclamation-triangle me-1"></i> Sense lot assignat.
      </div>
    <?php elseif (!$exemplars_lot): ?>
      <div class="text-muted p-3" style="font-size:.88rem">El lot no té exemplars.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-bl mb-0">
          <thead>
            <tr><th>Codi</th><th>Títol</th><th>Matèria</th><th>Estat</th></tr>
          </thead>
          <tbody>
            <?php foreach ($exemplars_lot as $ex): ?>
            <tr <?= $ex['estat'] === 'perdut' ? 'style="opacity:.5"' : '' ?>>
              <td><span class="codi-exemplar"><?= htmlspecialchars($ex['codi']) ?></span></td>
              <td><?= htmlspecialchars($ex['titol']) ?></td>
              <td><?= htmlspecialchars($ex['materia_nom']) ?></td>
              <td>
                <?php
                $etiquetes = [
                    'nou'        => ['nou', 'badge-estat-nou'],
                    'bo'         => ['bo', 'badge-estat-bo'],
                    'deteriorat' => ['Deteriorat', 'badge-estat-deteriorat'],
                    'perdut'     => ['Perdut', 'badge-estat-perdut'],
                    'en_transit' => ['En trànsit', 'badge-estat-pendent'],
                ];
                [$label, $cls] = $etiquetes[$ex['estat']] ?? [ucfirst($ex['estat']), ''];
                ?>
                <span class="badge <?= $cls ?>">
                  <?php if ($ex['estat'] === 'en_transit'): ?>
                    <i class="bi bi-truck me-1" style="font-size:.75rem"></i>
                  <?php endif; ?>
                  <?= $label ?>
                </span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- ── OPTATIVES ─────────────────────────────────────────────── -->
<div class="card">
  <div class="card-header-bl">
    <i class="bi bi-journal-plus"></i> Optatives
    <?php if ($optatives): ?>
      <span class="badge ms-2" style="background:#1a4fa0;color:#fff;font-size:.72rem"><?= count($optatives) ?></span>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0">
    <?php if (!$optatives): ?>
      <div class="text-muted p-3" style="font-size:.88rem">Cap optativa assignada.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-bl mb-0">
          <thead>
            <tr><th>Codi</th><th>Títol</th><th>Matèria</th><th>Estat</th></tr>
          </thead>
          <tbody>
            <?php foreach ($optatives as $ex): ?>
            <tr <?= $ex['estat'] === 'perdut' ? 'style="opacity:.5"' : '' ?>>
              <td><span class="codi-exemplar"><?= htmlspecialchars($ex['codi']) ?></span></td>
              <td><?= htmlspecialchars($ex['titol']) ?></td>
              <td><?= htmlspecialchars($ex['materia_nom']) ?></td>
              <td>
                <?php
                [$label, $cls] = $etiquetes[$ex['estat']] ?? [ucfirst($ex['estat']), ''];
                ?>
                <span class="badge <?= $cls ?>">
                  <?php if ($ex['estat'] === 'en_transit'): ?>
                    <i class="bi bi-truck me-1" style="font-size:.75rem"></i>
                  <?php endif; ?>
                  <?= $label ?>
                </span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>


<!-- ── HISTORIAL ────────────────────────────────────────────── -->
<?php
$historial = Database::fetchAll(
    "SELECT l.id, l.accio, l.detalls, l.creat_at,
            e.codi AS exemplar_codi,
            CONCAT(u.nom,' ',u.cognoms) AS professor_nom
     FROM log_professors l
     LEFT JOIN exemplars e ON e.id = l.exemplar_id
     LEFT JOIN usuaris u ON u.id = l.usuari_id
     WHERE l.alumne_id = ?
     ORDER BY l.creat_at DESC
     LIMIT 30",
    [$alumne_id]
);
if ($historial):
?>
<div class="card mt-3">
  <div class="card-header-bl" style="font-size:.9rem">
    <i class="bi bi-clock-history"></i> Historial recent
    <small class="ms-1 fw-normal opacity-75">(últimes 30 accions)</small>
  </div>
  <div class="table-responsive">
    <table class="table table-bl mb-0" style="font-size:.83rem">
      <thead>
        <tr><th>Data</th><th>Acció</th><th>Exemplar</th><th>Detalls</th><th>Professor</th></tr>
      </thead>
      <tbody>
        <?php foreach ($historial as $h): ?>
        <tr>
          <td style="white-space:nowrap;color:var(--bs-secondary-color)"><?= date('d/m/Y H:i', strtotime($h['creat_at'])) ?></td>
          <td><?= htmlspecialchars($h['accio']) ?></td>
          <td><?php if ($h['exemplar_codi']): ?><span class="codi-exemplar"><?= htmlspecialchars($h['exemplar_codi']) ?></span><?php endif; ?></td>
          <td><?= htmlspecialchars(mb_substr($h['detalls'] ?? '', 0, 60)) ?></td>
          <td style="color:var(--bs-secondary-color)"><?= htmlspecialchars($h['professor_nom'] ?? '—') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../src/views/layout_bottom.php'; ?>
