<?php
/**
 * nutricionista/perfil.php
 * Perfil editable del nutricionista autenticado.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';

requireRol('nutricionista');

$pdo = getDB();
$userId = getUsuarioId();
$errors = [];

// ─── Cargar datos del nutricionista ──────────────────────────────────────────
$stmt = $pdo->prepare('
    SELECT u.id AS usuario_id, u.username, u.nombre, u.email,
           n.id AS nut_id, n.especialidad_id, n.matricula
    FROM   usuario u
    JOIN   nutricionista n ON n.usuario_id = u.id
    WHERE  u.id = :uid
');
$stmt->execute([':uid' => $userId]);
$perfil = $stmt->fetch();

if (!$perfil) {
    setFlash('error', 'No se encontró tu ficha de nutricionista. Contactá al administrador.');
    redirect('/Prototipo-System/auth/logout.php');
}

$especialidades = getEspecialidades();

// ─── POST ─────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitizeStr($_POST['nombre'] ?? '');
    $email = sanitizeEmail($_POST['email'] ?? '');
    $matricula = sanitizeStr($_POST['matricula'] ?? '');
    $especialidadId = sanitizeInt($_POST['especialidad_id'] ?? '');
    $passwordActual = $_POST['password_actual'] ?? '';
    $passwordNueva = $_POST['password_nueva'] ?? '';

    if ($nombre === '')
        $errors[] = 'El nombre es requerido.';
    if ($email === null)
        $errors[] = 'El email no es válido.';
    if ($matricula === '')
        $errors[] = 'La matrícula es requerida.';
    if ($especialidadId === null)
        $errors[] = 'La especialidad es requerida.';

    // Si quiere cambiar contraseña
    $cambiarPass = ($passwordActual !== '' || $passwordNueva !== '');
    if ($cambiarPass) {
        // Verificar contraseña actual
        $stmtHash = $pdo->prepare('SELECT password_hash FROM usuario WHERE id = :id');
        $stmtHash->execute([':id' => $userId]);
        $hashActual = $stmtHash->fetchColumn();
        if (!password_verify($passwordActual, $hashActual)) {
            $errors[] = 'La contraseña actual no es correcta.';
        }
        if (strlen($passwordNueva) < 6) {
            $errors[] = 'La nueva contraseña debe tener al menos 6 caracteres.';
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE usuario SET nombre=:n, email=:e WHERE id=:id')
                ->execute([':n' => $nombre, ':e' => $email, ':id' => $userId]);

            if ($cambiarPass) {
                $pdo->prepare('UPDATE usuario SET password_hash=:h WHERE id=:id')
                    ->execute([':h' => password_hash($passwordNueva, PASSWORD_BCRYPT), ':id' => $userId]);
            }

            $pdo->prepare('UPDATE nutricionista SET especialidad_id=:esp, matricula=:mat WHERE usuario_id=:uid')
                ->execute([':esp' => $especialidadId, ':mat' => $matricula, ':uid' => $userId]);

            $pdo->commit();

            // Actualizar nombre en sesión
            $_SESSION['usuario_nombre'] = $nombre;
            $_SESSION['usuario_email'] = $email;

            setFlash('success', 'Perfil actualizado correctamente.');
            redirect('/Prototipo-System/nutricionista/perfil.php');

        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Error interno al guardar. Intentá de nuevo.';
        }
    }

    // Si hay errores, refrescar datos del POST
    $perfil['nombre'] = $_POST['nombre'] ?? $perfil['nombre'];
    $perfil['email'] = $_POST['email'] ?? $perfil['email'];
    $perfil['matricula'] = $_POST['matricula'] ?? $perfil['matricula'];
    $perfil['especialidad_id'] = $_POST['especialidad_id'] ?? $perfil['especialidad_id'];
}

renderHeader('Mi Perfil', 'perfil');
?>

<div class="page-header">
    <div>
        <h1>Mi Perfil Profesional</h1>
        <p>Edita y guarda tu información de nutricionista</p>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert">
        <?php foreach ($errors as $e): ?>
            <p>⚠ <?= h($e) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <form id="form-perfil-nutricionista" method="POST" action="">

        <div class="card-title"> Datos personales</div>
        <div class="form-row">
            <div class="form-group">
                <label for="username">Usuario <small style="color:var(--text-muted)">(no se puede
                        cambiar)</small></label>
                <input id="username" type="text" value="<?= h($perfil['username']) ?>" disabled>
            </div>
            <div class="form-group">
                <label for="nombre">Nombre completo</label>
                <input id="nombre" name="nombre" type="text" required value="<?= h($perfil['nombre']) ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required value="<?= h($perfil['email']) ?>">
        </div>

        <div class="card-title" style="margin-top:1.5rem;"> Datos profesionales</div>
        <div class="form-row">
            <div class="form-group">
                <label for="especialidad_id">Especialidad</label>
                <select id="especialidad_id" name="especialidad_id" required>
                    <option value="">— Selecciona —</option>
                    <?php foreach ($especialidades as $esp): ?>
                        <option value="<?= (int) $esp['id'] ?>" <?= ((int) $perfil['especialidad_id'] === (int) $esp['id']) ? 'selected' : '' ?>>
                            <?= h($esp['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="matricula">N° de matrícula</label>
                <input id="matricula" name="matricula" type="text" required value="<?= h($perfil['matricula']) ?>">
            </div>
        </div>

        <div class="card-title" style="margin-top:1.5rem;"> Cambiar contraseña <small
                style="color:var(--text-muted);font-size:.8rem;font-weight:400;">(opcional)</small></div>
        <div class="form-row">
            <div class="form-group">
                <label for="password_actual">Contraseña actual</label>
                <input id="password_actual" name="password_actual" type="password" placeholder="Tu contraseña actual">
            </div>
            <div class="form-group">
                <label for="password_nueva">Nueva contraseña</label>
                <input id="password_nueva" name="password_nueva" type="password" placeholder="Mín. 6 caracteres">
            </div>
        </div>

        <div style="margin-top:.5rem;">
            <button id="btn-guardar-perfil" class="btn btn-primary" type="submit"> Guardar perfil</button>
        </div>
    </form>
</div>

<?php renderFooter(); ?>