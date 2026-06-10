<?php
require_once __DIR__ . '/../config/config.php';
$id = (int)($_GET['alumne_id'] ?? 0);
header('Location: ' . BASE_URL . '/prestecs/prestecs.php?id=' . $id);
exit;
