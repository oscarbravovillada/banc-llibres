<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/helpers/Auth.php';
require_once __DIR__ . '/../src/helpers/Database.php';
require_once __DIR__ . '/../src/helpers/LogProfessors.php';
require_once __DIR__ . '/../vendor/fpdf/fpdf.php';
require_once __DIR__ . '/../vendor/MailSender.php';
require_once __DIR__ . '/../vendor/PdfGenerator.php';

Auth::requireLogin();

$titolPagina  = 'Canviar optativa';
$paginaActiva = 'prestecs';

$alumne_id = (int)($_GET['alumne_id'] ?? 0);
if (!$alumne_id) {
    header('Location: ' . BASE_URL . '/prestecs/index.php');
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
if (!$alumne) die("Alumne no trobat");

// Optatives actuals que té l'alumne (les que pot deixar)
$optatives_alumne = Database::fetchAll(
    "SELECT e.id, e.codi, l.titol, m.nom AS materia_nom
     FROM exemplars e
     JOIN llibres l  ON e.llibre_id = l.id
     JOIN materies m ON l.materia_id = m.id
     WHERE e.alumne_id = ?
       AND e.lot_id IS NULL
       AND m.tipus = 'optativa'
     ORDER BY m.nom",
    [$alumne_id]
);

// Optatives disponibles al centre (les que pot agafar)
$optatives_disponibles = Database::fetchAll(
    "SELECT e.id, e.codi, l.titol, m.nom AS materia_nom, m.id AS materia_id
     FROM exemplars e
     JOIN llibres l  ON e.llibre_id = l.id
     JOIN materies m ON l.materia_id = m.id
     WHERE m.tipus = 'optativa'
       AND e.disponible = 1
       AND e.estat NOT IN ('perdut','en_transit')
     ORDER BY m.nom, e.codi",
    []
);

$errorMsg = '';
$missatge = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::csrfCheck();

    $exemplar_retornar = (int)($_POST['exemplar_retornar'] ?? 0);
    $exemplar_nou      = (int)($_POST['exemplar_nou']      ?? 0);

    if (!$exemplar_retornar) {
        $errorMsg = 'Cal seleccionar quin llibre deixa l\'alumne.';
    } elseif (!$exemplar_nou) {
        $errorMsg = 'Cal seleccionar el nou llibre que agafa l\'alumne.';
    } elseif ($exemplar_retornar === $exemplar_nou) {
        $errorMsg = 'El llibre a retornar i el nou no poden ser el mateix.';
    } else {
        // Verificar que el retornar pertany a l'alumne
        $check = Database::fetchOne(
            "SELECT id FROM exemplars WHERE id = ? AND alumne_id = ? AND lot_id IS NULL",
            [$exemplar_retornar, $alumne_id]
        );
        if (!$check) {
            $errorMsg = 'L\'exemplar a retornar no pertany a aquest alumne.';
        } else {
            // ── RETORNAR l'exemplar antic ──────────────────────────────
            Database::execute(
                "UPDATE exemplars SET alumne_id = NULL, disponible = 1 WHERE id = ?",
                [$exemplar_retornar]
            );
            Database::execute(
                "UPDATE prestecs SET estat = 'retornat', data_devolucio = NOW()
                 WHERE exemplar_id = ? AND alumne_id = ? AND estat = 'actiu'",
                [$exemplar_retornar, $alumne_id]
            );

            // ── ASSIGNAR el nou exemplar ───────────────────────────────
            Database::execute(
                "UPDATE exemplars SET alumne_id = ?, disponible = 0 WHERE id = ?",
                [$alumne_id, $exemplar_nou]
            );
            Database::insert(
                "INSERT INTO prestecs (alumne_id, exemplar_id, estat) VALUES (?, ?, 'actiu')",
                [$alumne_id, $exemplar_nou]
            );

            // Dades per al PDF i el log
            $ex_ret = Database::fetchOne(
                "SELECT e.codi, l.titol, m.nom AS materia
                 FROM exemplars e JOIN llibres l ON e.llibre_id=l.id JOIN materies m ON l.materia_id=m.id
                 WHERE e.id = ?", [$exemplar_retornar]
            );
            $ex_nou = Database::fetchOne(
                "SELECT e.codi, l.titol, m.nom AS materia, e.estat AS estat_inicial
                 FROM exemplars e JOIN llibres l ON e.llibre_id=l.id JOIN materies m ON l.materia_id=m.id
                 WHERE e.id = ?", [$exemplar_nou]
            );

            // Log
            LogProfessors::log(
                'canvi_optativa',
                "Retornat: {$ex_ret['codi']} ({$ex_ret['materia']}) → Nou: {$ex_nou['codi']} ({$ex_nou['materia']})",
                $alumne_id
            );

            // Generar albarà de devolució per l'antiga + préstec per la nova
            try {
                // Albarà devolució antiga
                $pdf_dev = PdfGenerator::albaraDevolucio([
                    'alumne_id'    => $alumne_id,
                    'alumne'       => $alumne['nom'] . ' ' . $alumne['cognoms'],
                    'classe'       => $alumne['classe_nom'],
                    'tutor'        => $alumne['tutor_nom'] ?? '',
                    'retornats'    => [[
                        'codi'               => $ex_ret['codi'],
                        'titol'              => $ex_ret['titol'],
                        'materia'            => $ex_ret['materia'],
                        'estat_inicial'      => 'bo',
                        'estat_final'        => 'bo',
                        'desperfectes_final' => '',
                    ]],
                    'no_retornats' => [],
                    'pendents'     => [],
                    'carrecs'      => [],
                    'responsable'  => Auth::nom(),
                ]);
                Database::insert(
                    "INSERT INTO albarans (alumne_id, tipus, fitxer_pdf, data) VALUES (?, 'devolucio', ?, NOW())",
                    [$alumne_id, $pdf_dev]
                );

                // Albarà préstec nova optativa
                $pdf_pre = PdfGenerator::albaraPrestec([
                    'alumne_id'   => $alumne_id,
                    'alumne'      => $alumne['nom'] . ' ' . $alumne['cognoms'],
                    'classe'      => $alumne['classe_nom'],
                    'tutor'       => $alumne['tutor_nom'] ?? '',
                    'lot_codi'    => '',
                    'exemplars'   => [$ex_nou],
                    'responsable' => Auth::nom(),
                ]);
                $albaraId = Database::insert(
                    "INSERT INTO albarans (alumne_id, tipus, fitxer_pdf, data) VALUES (?, 'prestec', ?, NOW())",
                    [$alumne_id, $pdf_pre]
                );

                if (!empty($alumne['email_familia'])) {
                    try {
                        MailSender::enviarAlbara(
                            $albaraId,
                            $alumne['email_familia'],
                            $alumne['nom'] . ' ' . $alumne['cognoms'],
                            'prestec'
                        );
                    } catch (\Throwable $e) {}
                }
            } catch (\Throwable $e) {}

            header('Location: ' . BASE_URL . '/prestecs/prestecs.php?id=' . $alumne_id . '&ok=canvi_optativa');
            exit;
        }
    }
}

include __DIR__ . '/../src/views/layout_top.php'; ?>

<div class="mb-3">
  <a href="<?= BASE_URL ?>/prestecs/prestecs.php?id=<?= $alumne_id ?>" class="btn btn-secondary btn-sm">
    <i class="bi bi-arrow-left"></i> Tornar a la fitxa
  </a>
</div>

<?php if ($errorMsg): ?>
  <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i> <?= htmlspecialchars($errorMsg) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header-bl">
    <i class="bi bi-arrow-left-right"></i>
    Canviar optativa —
    <?= htmlspecialchars($alumne['nom'] . ' ' . $alumne['cognoms']) ?>
    <small class="ms-2 fw-normal opacity-75"><?= htmlspecialchars($alumne['classe_nom']) ?></small>
  </div>
  <div class="card-body">

    <?php if (!$optatives_alumne): ?>
      <div class="alert alert-info mb-0">
        <i class="bi bi-info-circle me-1"></i>
        Aquest alumne/a no té cap optativa assignada. Usa <strong>Afegir optativa</strong> per assignar-ne una de nova.
      </div>
    <?php elseif (!$optatives_disponibles): ?>
      <div class="alert alert-warning mb-0">
        <i class="bi bi-exclamation-triangle me-1"></i>
        No hi ha exemplars d'optatives disponibles al centre en aquest moment.
      </div>
    <?php else: ?>

      <div class="alert" style="background:#fff8e1;border:1px solid #f59e0b;color:#92400e;border-radius:8px;padding:10px 14px;margin-bottom:20px;font-size:.88rem">
        <i class="bi bi-arrow-left-right me-1"></i>
        Aquesta acció <strong>retorna</strong> el llibre actual i <strong>assigna</strong> el nou en un sol pas. Es generaran dos albarans automàticament.
      </div>

      <form method="POST">
        <?= Auth::csrfField() ?>

        <div class="row g-4">

          <!-- Pas 1: Quin deixa -->
          <div class="col-md-6">
            <div class="card" style="border:2px solid var(--bs-danger-border-subtle)">
              <div class="card-header-bl" style="background:#fee2e2;color:#991b1b;border-color:#fca5a5">
                <i class="bi bi-arrow-return-left"></i> Pas 1 — Llibre que deixa
              </div>
              <div class="card-body">
                <label class="form-label fw-semibold">Optativa actual a retornar *</label>
                <select name="exemplar_retornar" class="form-select" required id="selRetornar">
                  <option value="">— Selecciona —</option>
                  <?php foreach ($optatives_alumne as $ex): ?>
                    <option value="<?= $ex['id'] ?>">
                      <?= htmlspecialchars($ex['materia_nom'] . ' — ' . $ex['titol']) ?>
                      <small>(<?= htmlspecialchars($ex['codi']) ?>)</small>
                    </option>
                  <?php endforeach; ?>
                </select>
                <div class="form-text">El llibre quedarà disponible per a altres alumnes.</div>
              </div>
            </div>
          </div>

          <!-- Pas 2: Quin agafa -->
          <div class="col-md-6">
            <div class="card" style="border:2px solid var(--bs-success-border-subtle)">
              <div class="card-header-bl" style="background:#d1fae5;color:#065f46;border-color:#6ee7b7">
                <i class="bi bi-plus-circle"></i> Pas 2 — Nou llibre que agafa
              </div>
              <div class="card-body">
                <label class="form-label fw-semibold">Nova optativa *</label>
                <select name="exemplar_nou" class="form-select" required id="selNou">
                  <option value="">— Selecciona —</option>
                  <?php
                  $materiaActual = '';
                  foreach ($optatives_disponibles as $ex):
                    if ($ex['materia_nom'] !== $materiaActual) {
                      if ($materiaActual !== '') echo '</optgroup>';
                      echo '<optgroup label="' . htmlspecialchars($ex['materia_nom']) . '">';
                      $materiaActual = $ex['materia_nom'];
                    }
                  ?>
                    <option value="<?= $ex['id'] ?>">
                      <?= htmlspecialchars($ex['titol'] . ' — ' . $ex['codi']) ?>
                    </option>
                  <?php
                  endforeach;
                  if ($materiaActual !== '') echo '</optgroup>';
                  ?>
                </select>
                <div class="form-text">S'assignarà a l'alumne/a immediatament.</div>
              </div>
            </div>
          </div>

        </div>

        <div class="d-flex gap-2 mt-4">
          <button type="submit" class="btn btn-primary" onclick="return confirm('Confirmes el canvi d\'optativa?')">
            <i class="bi bi-arrow-left-right"></i> Confirmar canvi d'optativa
          </button>
          <a href="<?= BASE_URL ?>/prestecs/prestecs.php?id=<?= $alumne_id ?>" class="btn btn-secondary">
            <i class="bi bi-x-lg"></i> Cancel·lar
          </a>
        </div>
      </form>

    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../src/views/layout_bottom.php'; ?>
