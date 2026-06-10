<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/helpers/Database.php';
require_once __DIR__ . '/../src/helpers/Auth.php';


function slug3nou(string $txt): string {
    $txt = iconv('UTF-8', 'ASCII//TRANSLIT', trim($txt)) ?: $txt;
    return substr(preg_replace('/[^a-z0-9]/', '', strtolower($txt)), 0, 3);
}
function generarEmailAlumne(string $nom, string $cognoms): string {
    $parts   = explode(' ', $cognoms, 2);
    $base    = slug3nou($nom) . slug3nou($parts[0] ?? '') . slug3nou($parts[1] ?? '');
    if ($base === '') $base = 'alumne';
    $username = $base; $i = 1;
    while (Database::fetchOne("SELECT id FROM alumnes WHERE email_institucional = ?",
           [$username . '@alu.edu.gva.es'])) { $username = $base . $i++; }
    return $username . '@alu.edu.gva.es';
}

Auth::requireLogin();

// Nou alumne (modal inline)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accio'] ?? '') === 'crear_alumne') {
    Auth::csrfCheck();
    $nom           = trim($_POST['nom']           ?? '');
    $cognoms       = trim($_POST['cognoms']       ?? '');
    $email_familia = trim($_POST['email_familia'] ?? '');
    $classe_id     = (int)($_POST['classe_id']    ?? 0);
    if ($nom && $cognoms && $classe_id) {
        $emailInst = generarEmailAlumne($nom, $cognoms);
        Database::execute(
            "INSERT INTO alumnes (nom, cognoms, email_familia, classe_id, actiu, email_institucional) VALUES (?,?,?,?,1,?)",
            [$nom, $cognoms, $email_familia, $classe_id, $emailInst]
        );
        header('Location: ' . BASE_URL . '/alumnes/llista.php?classe_id=' . $classe_id . '&ok=creat');
        exit;
    }
}

$titolPagina = 'Alumnes per classe';
$paginaActiva = 'alumnes';

$usuari_id = Auth::id();
$usuari_rol = Auth::rol();

$classeSeleccionada = (int)($_GET['classe_id'] ?? 0);

/* ============================================================
   1) OBTENIR CLASSES ACCESSIBLES
   ============================================================ */

if ($usuari_rol === 'admin') {

    $classes = Database::fetchAll(
        "SELECT c.*, cu.codi AS curs_codi, cu.nom AS curs_nom,
                CONCAT(u.nom,' ',u.cognoms) AS tutor_nom
         FROM classes c
         JOIN cursos cu ON c.curs_id = cu.id
         LEFT JOIN usuaris u ON c.tutor_id = u.id
         WHERE c.curs_escolar = ?
         ORDER BY c.nom",
        [ANY_ESCOLAR]
    );

} else {

    $classes = Database::fetchAll(
        "SELECT c.*, cu.codi AS curs_codi, cu.nom AS curs_nom,
                CONCAT(u.nom,' ',u.cognoms) AS tutor_nom
         FROM classes c
         JOIN cursos cu ON c.curs_id = cu.id
         LEFT JOIN usuaris u ON c.tutor_id = u.id
         JOIN professor_classe pc ON pc.classe_id = c.id
         WHERE pc.professor_id = ? AND c.curs_escolar = ?
         ORDER BY c.nom",
        [$usuari_id, ANY_ESCOLAR]
    );
}

/* ============================================================
   2) OBTENIR ALUMNES DE LA CLASSE SELECCIONADA
   ============================================================ */

$alumnes = [];
$classeActual = null;

if ($classeSeleccionada) {

    $classeActual = Database::fetchOne(
        "SELECT * FROM classes WHERE id = ?",
        [$classeSeleccionada]
    );

    if ($classeActual) {
        $alumnes = Database::fetchAll(
            "SELECT a.*,
                (SELECT COUNT(*)
                 FROM prestecs p
                 WHERE p.alumne_id = a.id AND p.estat = 'actiu') AS llibres_actius,
                (SELECT COUNT(*)
                 FROM incidencies i
                 WHERE i.alumne_id = a.id AND i.ha_de_pagar = 1 AND i.pagat = 0) AS pagaments_pendents
             FROM alumnes a
             WHERE a.classe_id = ? AND a.actiu = 1
             ORDER BY a.cognoms, a.nom",
            [$classeSeleccionada]
        );
    }
}

include __DIR__ . '/../src/views/layout_top.php'; ?>

<div class="row g-4">

  <!-- Panel esquerra: llista de classes -->
  <div class="col-md-3">
    <div class="card">
      <div class="card-header-bl"><i class="bi bi-grid-fill"></i> Classes</div>
      <div class="list-group list-group-flush">
        <?php foreach ($classes as $c): ?>
          <a href="?classe_id=<?= $c['id'] ?>"
             class="list-group-item list-group-item-action py-3 <?= $classeSeleccionada == $c['id'] ? 'active' : '' ?>"
             style="<?= $classeSeleccionada == $c['id'] ? 'background:#1a237e;color:#fff;border-color:#1a237e' : '' ?>">
            <strong><?= htmlspecialchars($c['nom']) ?></strong>
            <br>
            <small style="opacity:.8"><?= htmlspecialchars($c['curs_nom']) ?></small>
          </a>
        <?php endforeach; ?>
        <?php if (!$classes): ?>
          <p class="p-3 text-muted small mb-0">No teniu classes assignades.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Panel dret: alumnes -->
  <div class="col-md-9">

    <?php if (!$classeSeleccionada): ?>
      <div class="alert alert-info">
        <i class="bi bi-arrow-left"></i> Seleccioneu una classe del panell esquerre per veure els alumnes.
      </div>

    <?php elseif (!$classeActual): ?>
      <div class="alert alert-danger">Classe no trobada.</div>

    <?php else: ?>

      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">
          <i class="bi bi-people-fill"></i> <?= htmlspecialchars($classeActual['nom']) ?>
          <small class="text-muted fw-normal" style="font-size:.85rem">
            (<?= count($alumnes) ?> alumnes)
          </small>
        </h4>
        <?php if ($usuari_rol === 'admin'): ?>
          <a href="<?= BASE_URL ?>/alumnes/nou.php?classe_id=<?= $classeSeleccionada ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus"></i> Nou alumne
          </a>
        <?php endif; ?>
      </div>

      <?php if (!$alumnes): ?>
        <div class="alert alert-info">Cap alumne en aquesta classe.</div>
      <?php else: ?>

        <div class="row g-3">
          <?php foreach ($alumnes as $a): ?>
          <div class="col-sm-6 col-xl-4">
            <div class="card h-100" style="border-left:4px solid <?= $a['pagaments_pendents'] > 0 ? '#c62828' : ($a['llibres_actius'] > 0 ? '#1565c0' : '#9e9e9e') ?>">
              <div class="card-body pb-2">

                <div class="fw-bold mb-1" style="font-size:1rem">
                  <?= htmlspecialchars($a['cognoms'] . ', ' . $a['nom']) ?>
                </div>

                <div class="text-muted mb-3" style="font-size:.85rem">
                  <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($a['email_familia'] ?: '—') ?>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                  <?php if ($a['llibres_actius'] > 0): ?>
                    <span class="badge badge-estat-actiu">
                      <i class="bi bi-book"></i> <?= $a['llibres_actius'] ?> llibre<?= $a['llibres_actius'] > 1 ? 's' : '' ?>
                    </span>
                  <?php else: ?>
                    <span class="badge" style="background:#9e9e9e;color:#fff">Sense llibres</span>
                  <?php endif; ?>

                  <?php if ($a['pagaments_pendents'] > 0): ?>
                    <span class="badge badge-estat-perdut">
                      <i class="bi bi-exclamation-circle"></i> <?= $a['pagaments_pendents'] ?> pendent<?= $a['pagaments_pendents'] > 1 ? 's' : '' ?>
                    </span>
                  <?php endif; ?>
                </div>

              </div>
              <div class="card-footer bg-transparent pt-2 pb-3 d-flex gap-2">
                <a href="<?= BASE_URL ?>/prestecs/prestecs.php?id=<?= $a['id'] ?>"
                   class="btn btn-primary btn-sm flex-fill">
                  <i class="bi bi-arrow-right-circle"></i> Préstecs
                </a>
                <a href="<?= BASE_URL ?>/alumnes/fitxa.php?id=<?= $a['id'] ?>"
                   class="btn btn-outline-secondary btn-sm">
                  <i class="bi bi-person-lines-fill"></i>
                </a>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

      <?php endif; ?>
    <?php endif; ?>

  </div>
</div>


<!-- Modal nou alumne -->
<div class="modal fade" id="modalNouAlumne" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header card-header-bl" style="border-radius:0">
        <h5 class="modal-title"><i class="bi bi-person-plus"></i> Nou alumne</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="accio" value="crear_alumne">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Nom *</label>
            <input type="text" name="nom" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Cognoms *</label>
            <input type="text" name="cognoms" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Classe *</label>
            <select name="classe_id" class="form-select" required>
              <option value="">— Selecciona —</option>
              <?php foreach ($classes as $cl): ?>
              <option value="<?= $cl['id'] ?>" <?= ($classeSeleccionada == $cl['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($cl['nom']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Email família</label>
            <input type="email" name="email_familia" class="form-control" placeholder="per rebre albarans">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel·lar</button>
          <button type="submit" class="btn btn-primary"><i class="bi bi-person-plus"></i> Crear alumne</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../src/views/layout_bottom.php'; ?>
