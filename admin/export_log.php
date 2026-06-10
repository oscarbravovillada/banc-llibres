<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/helpers/Database.php';
require_once __DIR__ . '/../src/helpers/Auth.php';

Auth::requireLogin();
Auth::requireAdmin();

$filtreUsuari = (int)($_GET['usuari_id'] ?? 0);
$filtreAccio  = trim($_GET['accio'] ?? '');
$filtreDies   = (int)($_GET['dies'] ?? 30);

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

$logs = Database::fetchAll(
    "SELECT l.creat_at, CONCAT(u.nom, ' ', u.cognoms) AS nom, u.email, u.rol,
            l.accio, l.detalls, l.ip, l.url
     FROM log_professors l
     JOIN usuaris u ON u.id = l.usuari_id
     WHERE {$whereStr}
     ORDER BY l.creat_at DESC",
    $params
);

$filename = 'log_activitat_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8 per Excel

fputcsv($out, ['Data i hora', 'Professor', 'Email', 'Rol', 'Acció', 'Detalls', 'IP', 'URL'], ';');

foreach ($logs as $l) {
    fputcsv($out, [
        date('d/m/Y H:i:s', strtotime($l['creat_at'])),
        $l['nom'],
        $l['email'],
        $l['rol'],
        $l['accio'],
        $l['detalls'] ?? '',
        $l['ip'] ?? '',
        $l['url'] ?? '',
    ], ';');
}

fclose($out);
exit;
