<?php
require_once __DIR__ . '/../config/config.php';
$f = urlencode($_GET['f'] ?? '');
header('Location: ' . BASE_URL . '/admin/descarregar_contrasenyes.php?pdf=' . $f);
exit;
