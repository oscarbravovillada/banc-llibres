<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/helpers/Database.php';
require_once __DIR__ . '/src/helpers/Auth.php';

Auth::requireLogin();
Auth::requireAdmin();

$titolPagina  = 'Substitucions';
$paginaActiva = 'substitucions';

$missatge = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::csrfCheck();
    $accio = $_POST['accio'] ?? '';

    /* ── NOVA SUBSTITUCIÓ ───────────────────────────────────── */
    if ($accio === 'nova') {
        $tutor_id     = (int)($_POST['tutor_id']    ?? 0);
        $substitut_id = (int)($_POST['substitut_id'] ?? 0);
        $data_inici   = trim($_POST['data_inici']   ?? '');
        $data_fi      = trim($_POST['data_fi']      ?? '') ?: null;
        $motiu        = trim($_POST['motiu']         ?? '');

        if (!$tutor_id || !$substitut_id || !$data_inici) {
            $errorMsg = 'Cal indicar el tutor absent, el substitut i la data d\'inici.';
        } elseif ($tutor_id === $substitut_id) {
            $errorMsg = 'El tutor i el substitut no poden ser la mateixa persona.';
        } elseif ($data_fi && $data_fi < $data_inici) {
            $errorMsg = 'La data de fi no pot ser anterior a la data d\'inici.';
        } else {
            // Comprovar si ja hi ha una substitució activa pel mateix tutor
            $existent = Database::fetchOne(
                "SELECT id FROM substitucions
                 WHERE tutor_id = ? AND activa = 1
                   AND (data_fi IS NULL OR data_fi >= CURDATE())",
                [$tutor_id]
            );
            if ($existent) {
                $errorMsg = 'Aquest tutor ja té una substitució activa. Tanca-la abans de crear-ne una de nova.';
            } else {
                Database::execute(
                    "INSERT INTO substitucions (tutor_id, substitut_id, data_inici, data_fi, motiu, activa, creada_per)
                     VALUES (?, ?, ?, ?, ?, 1, ?)",
                    [$tutor_id, $substitut_id, $data_inici, $data_fi, $motiu, Auth::id()]
                );

                // Log
                LogProfessors::registrar(Auth::id(), 'substitucio_nova',
                    "Substitució creada: tutor_id={$tutor_id}, substitut_id={$substitut_id}, inici={$data_inici}");

                $missatge = 'Substitució creada correctament.';
            }
        }
    }

    /* ── TANCAR SUBSTITUCIÓ ─────────────────────────────────── */
    if ($accio === 'tancar') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            Database::execute(
                "UPDATE substitucions SET activa = 0, data_fi = CURDATE() WHERE id = ? AND (data_fi IS NULL OR data_fi >= CURDATE())",
                [$id]
            );
            LogProfessors::registrar(Auth::id(), 'substitucio_tancada', "Substitució id={$id} tancada");
            $missatge = 'Substitució tancada.';
        }
    }

    if (!$errorMsg) {
        header('Location: ' . BASE_URL . '/substitucions.php?ok=1');
        exit;
    }
}

if (isset($_GET['ok'])) $missatge = 'Operació completada correctament.';

// Carregar dades
require_once __DIR__ . '/src/helpers/LogProfessors.php';

$professors = Database::fetchAll(
    "SELECT id, CONCAT(nom, ' ', cognoms) AS nom_complet FROM usuaris
     WHERE rol IN ('admin','professor') AND actiu = 1 ORDER BY cognoms, nom"
);

$substitucionsActives = Database::fetchAll(
    "SELECT s.*,
            CONCAT(tu.nom, ' ', tu.cognoms) AS tutor_nom,
            CONCAT(su.nom, ' ', su.cognoms) AS substitut_nom
     FROM substitucions s
     JOIN usuaris tu ON tu.id = s.tutor_id
     JOIN usuaris su ON su.id = s.substitut_id
     WHERE s.activa = 1 AND (s.data_fi IS NULL OR s.data_fi >= CURDATE())
     ORDER BY s.data_inici DESC"
);

$substitucionsAnteriors = Database::fetchAll(
    "SELECT s.*,
            CONCAT(tu.nom, ' ', tu.cognoms) AS tutor_nom,
            CONCAT(su.nom, ' ', su.cognoms) AS substitut_nom
     FROM substitucions s
     JOIN usuaris tu ON tu.id = s.tutor_id
     JOIN usuaris su ON su.id = s.substitut_id
     WHERE s.activa = 0 OR (s.data_fi IS NOT NULL AND s.data_fi < CURDATE())
     ORDER BY s.creat_at DESC
     LIMIT 50"
);

include __DIR__ . '/src/views/layout_top.php'; ?>

<?php if ($missatge): ?>
<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($missatge) ?></div>
<?php endif; ?>
<?php if ($errorMsg): ?>
<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i> <?= htmlspecialchars($errorMsg) ?></div>
<?php endif; ?>

<!-- Avís informatiu -->
<div class="alert" style="background:#fff8e1;border:1px solid #f59e0b;color:#92400e;border-radius:8px;padding:12px 16px;margin-bottom:20px">
  <i class="bi bi-exclamation-circle-fill me-1" style="color:#f59e0b"></i>
  <strong>Atenció:</strong> Una substitució activa permet al professor substitut accedir als alumnes de les classes del tutor absent.
  Tanca la substitució quan el tutor torni al centre.
</div>

<div class="row g-4">

  <!-- Substitucions actives -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header-bl">
        <i class="bi bi-person-fill-exclamation"></i>
        Substitucions actives
        <?php if ($substitucionsActives): ?>
          <span class="badge ms-2" style="background:#ef4444;color:#fff"><?= count($substitucionsActives) ?></span>
        <?php endif; ?>
      </div>
      <div class="table-responsive">
        <table class="table table-bl mb-0">
          <thead>
            <tr>
              <th>Tutor absent</th>
              <th>Professor substitut</th>
              <th>Inici</th>
              <th>Fi prev.</th>
              <th>Motiu</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$substitucionsActives): ?>
              <tr><td colspan="6" class="text-center text-muted py-3">Cap substitució activa</td></tr>
            <?php endif; ?>
            <?php foreach ($substitucionsActives as $s): ?>
            <tr>
              <td>
                <span class="fw-semibold"><?= htmlspecialchars($s['tutor_nom']) ?></span>
                <div style="font-size:.75rem;color:#ef4444"><i class="bi bi-person-x"></i> Absent</div>
              </td>
              <td>
                <span class="fw-semibold" style="color:#059669"><?= htmlspecialchars($s['substitut_nom']) ?></span>
                <div style="font-size:.75rem;color:#059669"><i class="bi bi-person-check"></i> Cobrint</div>
              </td>
              <td><?= date('d/m/Y', strtotime($s['data_inici'])) ?></td>
              <td><?= $s['data_fi'] ? date('d/m/Y', strtotime($s['data_fi'])) : '<span style="color:#94a3b8">Indefinit</span>' ?></td>
              <td style="font-size:.85rem"><?= htmlspecialchars($s['motiu'] ?? '—') ?></td>
              <td>
                <form method="POST" onsubmit="return confirm('Tancar aquesta substitució?')">
                  <?= Auth::csrfField() ?>
                  <input type="hidden" name="accio" value="tancar">
                  <input type="hidden" name="id" value="<?= $s['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Tancar substitució">
                    <i class="bi bi-x-circle"></i> Tancar
                  </button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Historial recent -->
    <?php if ($substitucionsAnteriors): ?>
    <div class="card mt-3">
      <div class="card-header-bl" style="font-size:.9rem">
        <i class="bi bi-clock-history"></i> Substitucions anteriors (últimes 50)
      </div>
      <div class="table-responsive">
        <table class="table table-bl mb-0" style="font-size:.85rem">
          <thead>
            <tr>
              <th>Tutor</th>
              <th>Substitut</th>
              <th>Període</th>
              <th>Motiu</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($substitucionsAnteriors as $s): ?>
            <tr style="opacity:.7">
              <td><?= htmlspecialchars($s['tutor_nom']) ?></td>
              <td><?= htmlspecialchars($s['substitut_nom']) ?></td>
              <td>
                <?= date('d/m/Y', strtotime($s['data_inici'])) ?>
                <?= $s['data_fi'] ? ' → ' . date('d/m/Y', strtotime($s['data_fi'])) : '' ?>
              </td>
              <td><?= htmlspecialchars($s['motiu'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Formulari nova substitució -->
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header-bl"><i class="bi bi-person-plus-fill"></i> Nova substitució</div>
      <div class="card-body">
        <form method="POST">
          <?= Auth::csrfField() ?>
          <input type="hidden" name="accio" value="nova">

          <div class="mb-3">
            <label class="form-label fw-semibold">Tutor absent *</label>
            <select name="tutor_id" class="form-select" required>
              <option value="">— Selecciona el tutor —</option>
              <?php foreach ($professors as $p): ?>
              <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom_complet']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">El professor titular que no pot venir.</div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Professor substitut *</label>
            <select name="substitut_id" class="form-select" required>
              <option value="">— Selecciona el substitut —</option>
              <?php foreach ($professors as $p): ?>
              <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom_complet']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">El professor que cobrirà l'accés.</div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col">
              <label class="form-label fw-semibold">Data d'inici *</label>
              <input type="date" name="data_inici" class="form-control"
                     value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col">
              <label class="form-label fw-semibold">Data de fi</label>
              <input type="date" name="data_fi" class="form-control">
              <div class="form-text">Opcional. Buit = indefinit.</div>
            </div>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold">Motiu</label>
            <input type="text" name="motiu" class="form-control"
                   placeholder="Baixa mèdica, formació, etc." maxlength="255">
          </div>

          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-person-fill-exclamation me-1"></i> Crear substitució
          </button>
        </form>
      </div>
    </div>

    <div class="card mt-3" style="border-left:4px solid #1a4fa0">
      <div class="card-body" style="font-size:.83rem;color:var(--bs-secondary-color)">
        <strong><i class="bi bi-info-circle me-1"></i>Com funciona</strong>
        <ul class="mt-2 mb-0" style="padding-left:1.2rem;line-height:1.7">
          <li>El substitut podrà veure i gestionar els alumnes de les classes del tutor absent.</li>
          <li>Totes les accions queden registrades al log de professors.</li>
          <li>Tanca la substitució quan el tutor torni.</li>
          <li>Només pot haver-hi una substitució activa per tutor.</li>
        </ul>
      </div>
    </div>
  </div>

</div>

<?php include __DIR__ . '/src/views/layout_bottom.php'; ?>
