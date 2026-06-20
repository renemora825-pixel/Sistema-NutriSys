<?php
/**
 * config/db.php
 * Conexión a la base de datos NutriSys via PDO
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'nutrisys_db');
define('DB_USER', 'root');
define('DB_PASS', '');  // XAMPP: root sin contraseña por defecto
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // En producción, no exponer el mensaje de error
            error_log('DB Connection Error: ' . $e->getMessage());
            die(json_encode(['error' => 'No se pudo conectar a la base de datos.']));
        }
    }
    return $pdo;
}
