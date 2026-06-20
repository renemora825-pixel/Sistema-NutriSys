<?php
/**
 * auth/logout.php
 * Cierra la sesión y redirige al login.
 */

require_once __DIR__ . '/../includes/auth.php';

logout();
header('Location: /Prototipo-System/auth/login.php');
exit;
