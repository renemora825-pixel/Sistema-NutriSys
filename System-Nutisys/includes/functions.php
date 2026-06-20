<?php
/**
 * includes/functions.php
 * Utilidades generales reutilizables en todo el proyecto.
 */

// ─── Sanitización ─────────────────────────────────────────────────────────────

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitizeStr(?string $val): string {
    return trim(strip_tags((string)($val ?? '')));
}

function sanitizeInt(?string $val): ?int {
    $v = filter_var($val, FILTER_VALIDATE_INT);
    return ($v === false) ? null : (int)$v;
}

function sanitizeEmail(?string $val): ?string {
    $v = filter_var(trim((string)($val ?? '')), FILTER_VALIDATE_EMAIL);
    return ($v === false) ? null : $v;
}

// ─── Mensajes flash ──────────────────────────────────────────────────────────

function setFlash(string $type, string $msg): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/**
 * Renderiza el mensaje flash como HTML.
 * type: 'success' | 'error' | 'warning'
 */
function showFlash(): void {
    $f = getFlash();
    if (!$f) return;
    $colors = [
        'success' => '#2f9f77',
        'error'   => '#e74c3c',
        'warning' => '#f39c12',
    ];
    $bg = $colors[$f['type']] ?? '#555';
    echo '<div style="background:' . $bg . ';color:#fff;padding:12px 18px;border-radius:8px;margin-bottom:16px;font-size:.95rem;">'
        . h($f['msg'])
        . '</div>';
}

// ─── Redirección ─────────────────────────────────────────────────────────────

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

// ─── Consultas de catálogos ───────────────────────────────────────────────────

function getEspecialidades(): array {
    $pdo = getDB();
    return $pdo->query('SELECT id, nombre FROM especialidad ORDER BY nombre')->fetchAll();
}

function getSexos(): array {
    $pdo = getDB();
    return $pdo->query('SELECT id, descripcion FROM sexo ORDER BY descripcion')->fetchAll();
}

function getRolIdByNombre(string $nombre): ?int {
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT id FROM rol WHERE nombre = :nombre LIMIT 1');
    $stmt->execute([':nombre' => $nombre]);
    $row = $stmt->fetch();
    return $row ? (int)$row['id'] : null;
}
