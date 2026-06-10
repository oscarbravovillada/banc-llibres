<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/helpers/Database.php';
require_once __DIR__ . '/../src/helpers/Auth.php';

Auth::requireLogin();

$titolPagina  = 'Fitxa alumne';
$paginaActiva = 'alumnes';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/alumnes/llista.php');
    exit;
}

$alumne = Database::fetchOne(
    "SELECT a.*, c.nom AS classe_nom, CONCAT(u.nom,' ',u.cognoms) AS tutor_nom
     FROM alumnes a
     LEFT JOIN classes c ON a.classe_id = c.id
     LEFT JOIN usuaris u ON c.tutor_id = u.id
     WHERE a.id = ?",
    [$id]
);

if (!$alumne) {
    header('Location: ' . BASE_URL . '/alumnes/llista.php');
    exit;
}

Auth::requireAccessToAlumne($id);

$lot = Database::fetchOne("SELECT * FROM lots WHERE alumne_id = ?", [$id]);

$prestecs = Database::fetchAll(
    "SELECT p.*, e.codi AS exemplar_codi, l.titol, m.nom AS materia_nom
     FROM prestecs p
     JOIN exemplars e ON p.exemplar_id = e.id
     JOIN llibres l   ON e.llibre_id = l.id
     JOIN materies m  ON l.materia_id = m.id
     WHERE p.alumne_id = ?
     ORDER BY p.data_prestec DESC",
    [$id]
);

$incidencies = Database::fetchAll(
    "SELECT i.*, e.codi AS exemplar_codi, l.titol
     FROM incidencies i
     JOIN exemplars e ON i.exemplar_id = e.id
     JOIN llibres l   ON e.llibre_id = l.id
     WHERE i.alumne_id = ?
     ORDER BY i.data_incidencia DESC",
    [$id]
);

include __DIR__ . '/../src/views/layout_top.php'; ?>

<div class="mb-3">
  <a href="<?= BASE_URL ?>/alumnes/llista.php" class="btn btn-secondary btn-sm">
    <i class="bi bi-arrow-left"></i> Tornar a la llista
  </a>
</div>

<!-- Dades personals -->
<div class="card mb-4">
  <div class="card-header-bl">
    <i class="bi bi-person-badge"></i>
    <?= htmlspecialchars($alumne['cognoms'] . ', ' . $alumne['nom']) ?>
  </div>
  <div class="card-body">
    <div class="row g-3 mb-4">
      <div class="col-sm-4">
        <span class="text-muted d-block" style="font-size:.85rem">Classe</span>
        <strong><?= htmlspecialchars($alumne['classe_nom'] ?: '—') ?></strong>
      </div>
      <div class="col-sm-4">
        <span class="text-muted d-block" style="font-size:.85rem">Tutor/a</span>
        <strong><?= htmlspecialchars($alumne['tutor_nom'] ?: '—') ?></strong>
      </div>
      <div class="col-sm-4">
        <span class="text-muted d-block" style="font-size:.85rem">Email família</span>
        <strong><?= htmlspecialchars($alumne['email_familia'] ?: '—') ?></strong>
      </div>
      <?php if (!empty($alumne['telefon_familia'])): ?>
      <div class="col-sm-4">
        <span class="text-muted d-block" style="font-size:.85rem">Telèfon família</span>
        <strong><?= htmlspecialchars($alumne['telefon_familia']) ?></strong>
      </div>
      <?php endif; ?>
      <?php if (!empty($lot)): ?>
      <div class="col-sm-4">
        <span class="text-muted d-block" style="font-size:.85rem">Codi lot</span>
        <span class="codi-exemplar"><?= htmlspecialchars($lot['codi']) ?></span>
      </div>
      <?php endif; ?>
    </div>

    <!-- Accions principals -->
    <div class="mb-1" style="font-size:.75rem;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em">Accions principals</div>
    <div class="d-flex flex-wrap gap-2 mb-3">
      <?php if (!$lot): ?>
      <a href="<?= BASE_URL ?>/prestecs/assignar_lot.php?alumne_id=<?= $alumne['id'] ?>" class="btn btn-primary">
        <i class="bi bi-box-seam"></i> Assignar lot
      </a>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/prestecs/prestecs.php?id=<?= $alumne['id'] ?>" class="btn btn-outline-primary">
        <i class="bi bi-eye"></i> Veure fitxa completa
      </a>
      <a href="<?= BASE_URL ?>/prestecs/devolucio.php?alumne_id=<?= $alumne['id'] ?>" class="btn btn-success">
        <i class="bi bi-arrow-return-left"></i> Registrar devolució
      </a>
      <a href="<?= BASE_URL ?>/prestecs/reenviar.php?alumne_id=<?= $alumne['id'] ?>" class="btn btn-outline-info">
        <i class="bi bi-envelope"></i> Enviar albarà
      </a>
      <a href="<?= BASE_URL ?>/prestecs/prestecs.php?id=<?= $alumne['id'] ?>#historial" class="btn btn-outline-secondary">
        <i class="bi bi-clock-history"></i> Historial
      </a>
    </div>

    <!-- Gestió d'optatives -->
    <div class="mb-1" style="font-size:.75rem;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em">Gestió d'optatives</div>
    <div class="d-flex flex-wrap gap-2 mb-3">
      <a href="<?= BASE_URL ?>/prestecs/afegir_optativa.php?alumne_id=<?= $alumne['id'] ?>" class="btn btn-outline-primary">
        <i class="bi bi-plus-circle"></i> Afegir optativa
      </a>
      <a href="<?= BASE_URL ?>/prestecs/canviar_optativa.php?alumne_id=<?= $alumne['id'] ?>" class="btn btn-outline-primary">
        <i class="bi bi-arrow-left-right"></i> Canviar optativa
      </a>
    </div>

    <!-- Incidències -->
    <div class="mb-1" style="font-size:.75rem;font-weight:600;color:#e53935;text-transform:uppercase;letter-spacing:.05em">Incidències</div>
    <div class="d-flex flex-wrap gap-2">
      <a href="<?= BASE_URL ?>/prestecs/incidencia.php?alumne_id=<?= $alumne['id'] ?>&tipus=perdut" class="btn btn-outline-danger">
        <i class="bi bi-x-circle"></i> Marcar llibre perdut
      </a>
      <a href="<?= BASE_URL ?>/prestecs/incidencia.php?alumne_id=<?= $alumne['id'] ?>&tipus=deteriorament_greu" class="btn btn-outline-warning">
        <i class="bi bi-tools"></i> Deteriorament
      </a>
    </div>
  </div>
</div>

<!-- Préstecs -->
<div class="card mb-4">
  <div class="card-header-bl"><i class="bi bi-arrow-right-circle-fill"></i> Préstecs</div>
  <div class="table-responsive">
    <table class="table table-bl mb-0">
      <thead>
        <tr>
          <th>Data</th>
          <th>Exemplar</th>
          <th>Títol</th>
          <th>Matèria</th>
          <th>Estat</th>
          <th>Retorn</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($prestecs as $p): ?>
        <tr>
          <td><?= date('d/m/Y', strtotime($p['data_prestec'])) ?></td>
          <td><span class="codi-exemplar"><?= htmlspecialchars($p['exemplar_codi']) ?></span></td>
          <td><?= htmlspecialchars(mb_substr($p['titol'], 0, 45)) ?></td>
          <td><?= htmlspecialchars($p['materia_nom']) ?></td>
          <td><span class="badge badge-estat-<?= $p['estat'] ?>"><?= ucfirst($p['estat']) ?></span></td>
          <td><?= $p['data_devolucio'] ? date('d/m/Y', strtotime($p['data_devolucio'])) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$prestecs): ?>
        <tr><td colspan="6" class="text-center text-muted py-3">Cap préstec registrat.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Incidències -->
<div class="card">
  <div class="card-header-bl"><i class="bi bi-exclamation-triangle-fill"></i> Incidències</div>
  <div class="table-responsive">
    <table class="table table-bl mb-0">
      <thead>
        <tr>
          <th>Data</th>
          <th>Exemplar</th>
          <th>Títol</th>
          <th>Tipus</th>
          <th>Descripció</th>
          <th>Pagament</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($incidencies as $i): ?>
        <tr>
          <td><?= date('d/m/Y', strtotime($i['data_incidencia'])) ?></td>
          <td><span class="codi-exemplar"><?= htmlspecialchars($i['exemplar_codi']) ?></span></td>
          <td><?= htmlspecialchars(mb_substr($i['titol'], 0, 40)) ?></td>
          <td>
            <?php
            $etiquetes = ['perdut'=>'Pèrdua','deteriorament_greu'=>'Deteriorament','perdut'=>'Extraviu','altre'=>'Altre'];
            echo htmlspecialchars($etiquetes[$i['tipus']] ?? $i['tipus']);
            ?>
          </td>
          <td><?= htmlspecialchars(mb_substr($i['descripcio'], 0, 50)) ?></td>
          <td>
            <?php if (!$i['ha_de_pagar']): ?>
              <span class="text-muted">—</span>
            <?php elseif ($i['pagat']): ?>
              <span class="badge badge-estat-bo">Pagat</span>
            <?php else: ?>
              <span class="badge badge-estat-pendent">
                Pendent <?= $i['import_pagament'] ? number_format($i['import_pagament'],2).' €' : '' ?>
              </span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$incidencies): ?>
        <tr><td colspan="6" class="text-center text-muted py-3">Cap incidència registrada.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../src/views/layout_bottom.php'; ?>
