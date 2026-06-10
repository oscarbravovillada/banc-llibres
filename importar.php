<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/helpers/Database.php';
require_once __DIR__ . '/src/helpers/Auth.php';

Auth::requireLogin();
Auth::requireAdmin();

$tipus = trim($_GET['tipus'] ?? '');
$tipus_valids = ['alumnes','classes','professors','materies','llibres'];

if (!in_array($tipus, $tipus_valids)) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$titols = [
    'alumnes'    => 'Importar alumnes',
    'classes'    => 'Importar classes',
    'professors' => 'Importar professorat',
    'materies'   => 'Importar matèries',
    'llibres'    => 'Importar llibres',
];

$titolPagina  = $titols[$tipus];
$paginaActiva = 'import_' . $tipus;
$missatge     = '';
$errors       = [];
$count        = 0;

// ── Helper per slug ──────────────────────────────────────────────────────────
function slug3imp($txt) {
    $txt = trim($txt);
    $txt = iconv('UTF-8', 'ASCII//TRANSLIT', $txt) ?: $txt;
    return substr(preg_replace('/[^a-z0-9]/', '', strtolower($txt)), 0, 3);
}
function emailAlumneImp($nom, $cognoms) {
    $p = explode(' ', $cognoms, 2);
    $base = slug3imp($nom).slug3imp($p[0]??'').slug3imp($p[1]??'');
    if (!$base) $base = 'alumne';
    $u = $base; $i = 1;
    while (Database::fetchOne("SELECT id FROM alumnes WHERE email_institucional = ?", [$u.'@alu.edu.gva.es'])) $u = $base.$i++;
    return $u.'@alu.edu.gva.es';
}

// ── Processar XML ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['xml']) && $_FILES['xml']['error'] === UPLOAD_ERR_OK) {
    Auth::csrfCheck();

    $xml = @simplexml_load_file($_FILES['xml']['tmp_name']);
    if (!$xml) {
        $errors[] = "No s'ha pogut llegir l'XML de {$titols[$tipus]}.";
    } else {

        if ($tipus === 'alumnes') {
            foreach ($xml->alumne as $a) {
                $nom       = trim((string)$a['nom']);
                $cognoms   = trim((string)$a['cognoms']);
                $classeCod = trim((string)$a['classe']);
                $email_fam = trim((string)$a['email_familia']);
                $nia       = trim((string)$a['nia']);
                $dni       = trim((string)$a['dni']);

                $classe = Database::fetchOne("SELECT id FROM classes WHERE nom=? AND curs_escolar=?",[$classeCod, ANY_ESCOLAR]);
                if (!$classe) { $errors[] = "Classe «{$classeCod}» no trobada. Importa classes primer."; continue; }

                $exist = Database::fetchOne("SELECT id FROM alumnes WHERE nom=? AND cognoms=? AND classe_id=?",[$nom,$cognoms,$classe['id']]);
                if ($exist) continue;

                $emailInst = emailAlumneImp($nom, $cognoms);
                Database::execute(
                    "INSERT INTO alumnes (nom,cognoms,classe_id,email_familia,nia,dni,email_institucional,actiu) VALUES (?,?,?,?,?,?,?,1)",
                    [$nom,$cognoms,$classe['id'],$email_fam,$nia,$dni,$emailInst]
                );
                $count++;
            }
        }

        elseif ($tipus === 'classes') {
            foreach ($xml->classe as $c) {
                $nom      = trim((string)$c['nom']);
                $cursCode = trim((string)$c['codi_curs']);
                $tutorDni = trim((string)$c['tutor_dni']);

                $curs = Database::fetchOne("SELECT id FROM cursos WHERE codi=?",[$cursCode]);
                if (!$curs) {
                    Database::execute("INSERT IGNORE INTO cursos (codi,nom,actiu) VALUES (?,?,1)",[$cursCode,$cursCode]);
                    $curs = Database::fetchOne("SELECT id FROM cursos WHERE codi=?",[$cursCode]);
                }
                $tutor = $tutorDni ? Database::fetchOne("SELECT id FROM usuaris WHERE document=?",[$tutorDni]) : null;
                $exist = Database::fetchOne("SELECT id FROM classes WHERE nom=? AND curs_escolar=?",[$nom, ANY_ESCOLAR]);
                if ($exist) continue;
                Database::execute(
                    "INSERT INTO classes (curs_id,nom,tutor_id,curs_escolar) VALUES (?,?,?,?)",
                    [$curs['id'],$nom,$tutor['id']??null, ANY_ESCOLAR]
                );
                $count++;
            }
        }

        elseif ($tipus === 'professors') {
            foreach ($xml->docentes->docente as $d) {
                $nom     = trim((string)$d['nombre']);
                $cognom1 = trim((string)$d['apellido1']);
                $cognom2 = trim((string)$d['apellido2']);
                $cognoms = trim($cognom1.' '.$cognom2);
                $email   = strtolower(trim((string)$d['email']));
                $dni     = strtoupper(trim((string)$d['dni']));
                if (!$nom || !$email) continue;
                $exist = Database::fetchOne("SELECT id FROM usuaris WHERE email=?",[$email]);
                if ($exist) continue;
                $base = strtolower(preg_replace('/[^a-zA-Z0-9]/','', explode(' ',$cognoms)[0]))
                      . '.' . strtolower(preg_replace('/[^a-zA-Z0-9]/','', $nom));
                $uname = $base; $i = 2;
                while (Database::fetchOne("SELECT id FROM usuaris WHERE username=?",[$uname])) $uname=$base.$i++;
                Database::execute(
                    "INSERT INTO usuaris (username,password,nom,cognoms,email,document,rol,actiu) VALUES (?,?,?,?,?,?,'professor',1)",
                    [$uname, password_hash(substr($dni,0,4).date('Y'), PASSWORD_DEFAULT), $nom,$cognoms,$email,$dni]
                );
                $count++;
            }
        }

        elseif ($tipus === 'materies') {
            foreach ($xml->materia as $m) {
                $nom   = trim((string)$m['nom']);
                $codi  = strtoupper(trim((string)$m['codi']));
                $tipusM= trim((string)$m['tipus']) ?: 'comuna';
                $cursC = trim((string)$m['curs_codi']);
                if (!$nom || !$codi) continue;
                $curs_id = null;
                if ($cursC) {
                    $curs = Database::fetchOne("SELECT id FROM cursos WHERE codi=?",[$cursC]);
                    $curs_id = $curs['id'] ?? null;
                }
                Database::execute(
                    "INSERT IGNORE INTO materies (codi,nom,tipus,curs_id,actiu) VALUES (?,?,?,?,1)",
                    [$codi,$nom,$tipusM,$curs_id]
                );
                $count++;
            }
        }

        elseif ($tipus === 'llibres') {
            foreach ($xml->llibre as $l) {
                $isbn      = trim((string)$l['isbn']);
                $titol     = trim((string)$l['titol']);
                $editorial = trim((string)$l['editorial']);
                $matCodi   = trim((string)$l['materia_codi']);
                $cursCodi  = trim((string)$l['curs_codi']);
                if (!$titol || !$matCodi) continue;
                $mat  = Database::fetchOne("SELECT id FROM materies WHERE codi=?",[$matCodi]);
                $curs = Database::fetchOne("SELECT id FROM cursos WHERE codi=?",[$cursCodi]);
                if (!$mat) { $errors[] = "Matèria «{$matCodi}» no trobada."; continue; }
                Database::execute(
                    "INSERT IGNORE INTO llibres (titol,isbn,editorial,materia_id,curs_id,actiu) VALUES (?,?,?,?,?,1)",
                    [$titol,$isbn,$editorial,$mat['id'],$curs['id']??null]
                );
                $count++;
            }
        }

        if (!$errors) {
            $missatge = "Importació completada: {$count} registres creats.";
        }
    }
}

include __DIR__ . '/src/views/layout_top.php'; ?>

<div class="mb-3">
  <a href="<?= BASE_URL ?>/index.php" class="btn btn-secondary btn-sm">
    <i class="bi bi-arrow-left"></i> Tornar
  </a>
</div>

<?php if ($missatge): ?>
<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($missatge) ?></div>
<?php endif; ?>
<?php foreach ($errors as $e): ?>
<div class="alert alert-danger" style="font-size:.88rem"><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="card" style="max-width:560px">
  <div class="card-header-bl">
    <i class="bi bi-upload"></i> <?= htmlspecialchars($titolPagina) ?>
  </div>
  <div class="card-body">
    <form method="POST" enctype="multipart/form-data">
      <?= Auth::csrfField() ?>
      <div class="mb-4">
        <label class="form-label fw-semibold">Fitxer XML</label>
        <input type="file" name="xml" class="form-control" accept=".xml" required>
        <div class="form-text">Fitxer XML amb el format correcte per a <?= htmlspecialchars($titols[$tipus]) ?>.</div>
      </div>
      <button type="submit" class="btn btn-primary">
        <i class="bi bi-upload"></i> Importar
      </button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/src/views/layout_bottom.php'; ?>
