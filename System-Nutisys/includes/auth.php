<?php
/**
 * includes/auth.php
 * Funciones de autenticación, sesión y control de acceso.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/admin.php';

// ─── Iniciar sesión de forma segura ─────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── LOGIN ───────────────────────────────────────────────────────────────────

/**
 * Intenta iniciar sesión. Retorna array ['ok'=>bool, 'message'=>string].
 * Prioridad: 1) Admin hardcoded  2) Usuario BD
 */
function loginUsuario(string $username, string $password): array {
    // 1. ¿Es el admin configurado?
    if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
        $_SESSION['usuario_id']     = 0;          // 0 = admin especial
        $_SESSION['usuario_nombre'] = ADMIN_NOMBRE;
        $_SESSION['usuario_email']  = ADMIN_EMAIL;
        $_SESSION['rol']            = 'admin';
        return ['ok' => true, 'message' => 'Bienvenido, Administrador.'];
    }

    // 2. Buscar en la BD
    $pdo  = getDB();
    $stmt = $pdo->prepare('
        SELECT u.id, u.nombre, u.email, u.password_hash, r.nombre AS rol
        FROM   usuario u
        JOIN   usuario_rol ur ON ur.usuario_id = u.id
        JOIN   rol r          ON r.id = ur.rol_id
        WHERE  u.username = :username
        LIMIT  1
    ');
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'message' => 'Usuario o contraseña incorrectos.'];
    }

    $_SESSION['usuario_id']     = $user['id'];
    $_SESSION['usuario_nombre'] = $user['nombre'];
    $_SESSION['usuario_email']  = $user['email'];
    $_SESSION['rol']            = $user['rol'];       // 'nutricionista' | 'paciente'
    return ['ok' => true, 'message' => 'Sesión iniciada correctamente.'];
}

// ─── LOGOUT ──────────────────────────────────────────────────────────────────

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ─── GUARDS (protegen páginas) ────────────────────────────────────────────────

function requireLogin(): void {
    if (empty($_SESSION['rol'])) {
        header('Location: /Prototipo-System/auth/login.php?error=sesion');
        exit;
    }
}

function requireRol(string $rol): void {
    requireLogin();
    if ($_SESSION['rol'] !== $rol) {
        header('Location: /Prototipo-System/auth/login.php?error=acceso');
        exit;
    }
}

function isLoggedIn(): bool {
    return !empty($_SESSION['rol']);
}

function getRol(): string {
    return $_SESSION['rol'] ?? '';
}

function getUsuarioId(): int {
    return (int)($_SESSION['usuario_id'] ?? 0);
}
