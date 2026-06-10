<?php
require_once __DIR__ . '/../config/config.php';
$f = urlencode($_GET['file'] ?? '');
header('Location: ' . BASE_URL . '/admin/descarregar_contrasenyes.php?descarregar=' . $f);
exit;
