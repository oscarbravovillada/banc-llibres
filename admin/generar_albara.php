<?php
// Funcionalitat integrada a prestecs/reenviar.php
require_once __DIR__ . '/../config/config.php';
header('Location: ' . BASE_URL . '/prestecs/index.php');
exit;
