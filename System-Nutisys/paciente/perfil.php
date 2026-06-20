<?php
/**
 * paciente/perfil.php
 * Perfil editable del paciente autenticado.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';

requireRol('paciente');

$pdo = getDB();
$userId = getUsuarioId();
$errors = [];

// ─── Cargar datos del paciente ────────────────────────────────────────────────
$stmt = $pdo->prepare('
    SELECT u.id AS usuario_id, u.username, u.nombre, u.email,
           p.id AS pac_id, p.edad, p.sexo_id, s.descripcion AS sexo_desc
    FROM   usuario u
    JOIN   paciente p ON p.usuario_id = u.id
    LEFT JOIN sexo s ON s.id = p.sexo_id
    WHERE  u.id = :uid
');
$stmt->execute([':uid' => $userId]);
$perfil = $stmt->fetch();

if (!$perfil) {
    setFlash('error', 'No se encontró tu ficha de paciente. Contactá al administrador.');
    redirect('/Prototipo-System/auth/logout.php');
}

$sexos = getSexos();

// ─── POST ─────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitizeStr($_POST['nombre'] ?? '');
    $email = sanitizeEmail($_POST['email'] ?? '');
    $edad = sanitizeInt($_POST['edad'] ?? '');
    $sexoId = sanitizeInt($_POST['sexo_id'] ?? '');
    $passwordActual = $_POST['password_actual'] ?? '';
    $passwordNueva = $_POST['password_nueva'] ?? '';

    if ($nombre === '')
        $errors[] = 'El nombre es requerido.';
    if ($email === null)
        $errors[] = 'El email no es válido.';
    if ($edad === null || $edad < 1)
        $errors[] = 'La edad no es válida.';
    if ($sexoId === null)
        $errors[] = 'El sexo es requerido.';

    // Si quiere cambiar contraseña
    $cambiarPass = ($passwordActual !== '' || $passwordNueva !== '');
    if ($cambiarPass) {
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

            $pdo->prepare('UPDATE paciente SET edad=:edad, sexo_id=:s WHERE usuario_id=:uid')
                ->execute([':edad' => $edad, ':s' => $sexoId, ':uid' => $userId]);

            $pdo->commit();

            $_SESSION['usuario_nombre'] = $nombre;
            $_SESSION['usuario_email'] = $email;

            setFlash('success', 'Perfil actualizado correctamente.');
            redirect('/Prototipo-System/paciente/perfil.php');

        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Error interno al guardar. Intentá de nuevo.';
        }
    }

    // Refrescar datos desde POST si hay error
    $perfil['nombre'] = $_POST['nombre'] ?? $perfil['nombre'];
    $perfil['email'] = $_POST['email'] ?? $perfil['email'];
    $perfil['edad'] = $_POST['edad'] ?? $perfil['edad'];
    $perfil['sexo_id'] = $_POST['sexo_id'] ?? $perfil['sexo_id'];
}

renderHeader('Mi Perfil', 'perfil');
?>

<div class="page-header">
    <div>
        <h1> Mi Perfil</h1>
        <p>Actualizá tu información personal</p>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert">
        <?php foreach ($errors as $e): ?>
            <p>⚠ <?= h($e) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <form id="form-perfil-paciente" method="POST" action="">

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

        <div class="card-title" style="margin-top:1.5rem;"> Datos clínicos</div>
        <div class="form-row">
            <div class="form-group">
                <label for="edad">Edad</label>
                <input id="edad" name="edad" type="number" min="1" max="120" required
                    value="<?= h((string) $perfil['edad']) ?>">
            </div>
            <div class="form-group">
                <label for="sexo_id">Sexo</label>
                <select id="sexo_id" name="sexo_id" required>
                    <option value="">— Seleccioná —</option>
                    <?php foreach ($sexos as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= ((int) $perfil['sexo_id'] === (int) $s['id']) ? 'selected' : '' ?>>
                            <?= h($s['descripcion']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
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
            <button id="btn-guardar-perfil-paciente" class="btn btn-primary" type="submit"> Guardar perfil</button>
        </div>
    </form>
</div>

<!-- ── Accesos rápidos ── -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-top:1.5rem;">
    <a href="/Prototipo-System/paciente/ficha_clinica.php" style="text-decoration:none;">
        <div class="card"
            style="display:flex;align-items:center;gap:1rem;padding:1.25rem 1.5rem;transition:border-color .2s;border-color:transparent;"
            onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--border)'">
            <span style="font-size:2rem;"></span>
            <div>
                <p style="font-weight:600;margin-bottom:.15rem;">Mi Ficha Clínica</p>
                <p style="font-size:.82rem;color:var(--text-muted);">Completá tu historia clínica nutricional</p>
            </div>
        </div>
    </a>
    <a href="/Prototipo-System/paciente/compartir_ficha.php" style="text-decoration:none;">
        <div class="card"
            style="display:flex;align-items:center;gap:1rem;padding:1.25rem 1.5rem;transition:border-color .2s;border-color:transparent;"
            onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--border)'">
            <span style="font-size:2rem;"></span>
            <div>
                <p style="font-weight:600;margin-bottom:.15rem;">Compartir con Nutricionista</p>
                <p style="font-size:.82rem;color:var(--text-muted);">Controlá quién accede a tu ficha</p>
            </div>
        </div>
    </a>
</div>

<?php renderFooter(); ?>