<?php
// Redirigit a exemplars.php que ja integra la creació
require_once __DIR__ . '/../config/config.php';
header('Location: ' . BASE_URL . '/exemplars/exemplars.php');
exit;
