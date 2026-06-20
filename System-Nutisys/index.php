<?php
/**
 * index.php — Punto de entrada del sistema NutriSys.
 * Redirige según el estado de sesión.
 */

require_once __DIR__ . '/includes/auth.php';

if (!isLoggedIn()) {
    header('Location: /Prototipo-System/auth/login.php');
    exit;
}

$destinos = [
    'admin'         => '/Prototipo-System/admin/pacientes.php',
    'nutricionista' => '/Prototipo-System/nutricionista/perfil.php',
    'paciente'      => '/Prototipo-System/paciente/perfil.php',
];

$dest = $destinos[getRol()] ?? '/Prototipo-System/auth/login.php';
header('Location: ' . $dest);
exit;
