<?php
/**
 * admin/pacientes.php
 * CRUD de Pacientes para el Administrador.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';

requireRol('admin');

$pdo = getDB();
$action = $_GET['action'] ?? 'list';
$id = sanitizeInt($_GET['id'] ?? '');
$errors = [];

// ─── DELETE ───────────────────────────────────────────────────────────────────
if ($action === 'delete' && $id) {
    // Primero obtenemos el usuario_id del paciente
    $stmt = $pdo->prepare('SELECT usuario_id FROM paciente WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $pac = $stmt->fetch();

    if ($pac) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM paciente    WHERE id         = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM usuario_rol WHERE usuario_id = :uid')->execute([':uid' => $pac['usuario_id']]);
            $pdo->prepare('DELETE FROM usuario     WHERE id         = :uid')->execute([':uid' => $pac['usuario_id']]);
            $pdo->commit();
            setFlash('success', 'Paciente eliminado correctamente.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('error', 'No se pudo eliminar el paciente.');
        }
    }
    redirect('/Prototipo-System/admin/pacientes.php');
}

// ─── POST (crear / editar) ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitizeStr($_POST['nombre'] ?? '');
    $username = sanitizeStr($_POST['username'] ?? '');
    $email = sanitizeEmail($_POST['email'] ?? '');
    $edad = sanitizeInt($_POST['edad'] ?? '');
    $sexoId = sanitizeInt($_POST['sexo_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $pacId = sanitizeInt($_POST['pac_id'] ?? '');
    $usuId = sanitizeInt($_POST['usuario_id'] ?? '');

    if ($nombre === '')
        $errors[] = 'El nombre es requerido.';
    if ($email === null)
        $errors[] = 'El email no es válido.';
    if ($sexoId === null)
        $errors[] = 'El sexo es requerido.';
    if ($edad === null || $edad < 1)
        $errors[] = 'La edad no es válida.';

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            if ($pacId) {
                // EDITAR
                $pdo->prepare('UPDATE usuario SET nombre=:n, email=:e WHERE id=:id')
                    ->execute([':n' => $nombre, ':e' => $email, ':id' => $usuId]);
                if ($password !== '') {
                    $pdo->prepare('UPDATE usuario SET password_hash=:h WHERE id=:id')
                        ->execute([':h' => password_hash($password, PASSWORD_BCRYPT), ':id' => $usuId]);
                }
                $pdo->prepare('UPDATE paciente SET edad=:edad, sexo_id=:s WHERE id=:id')
                    ->execute([':edad' => $edad, ':s' => $sexoId, ':id' => $pacId]);
                setFlash('success', 'Paciente actualizado correctamente.');
            } else {
                // CREAR
                if ($username === '')
                    $errors[] = 'El usuario es requerido.';
                if (strlen($password) < 6)
                    $errors[] = 'La contraseña debe tener al menos 6 caracteres.';

                if (empty($errors)) {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $pdo->prepare('INSERT INTO usuario (username, nombre, email, password_hash) VALUES (:u,:n,:e,:h)')
                        ->execute([':u' => $username, ':n' => $nombre, ':e' => $email, ':h' => $hash]);
                    $newUserId = (int) $pdo->lastInsertId();

                    $rolId = getRolIdByNombre('paciente');
                    $pdo->prepare('INSERT INTO usuario_rol (usuario_id, rol_id) VALUES (:u,:r)')
                        ->execute([':u' => $newUserId, ':r' => $rolId]);

                    $pdo->prepare('INSERT INTO paciente (usuario_id, edad, sexo_id) VALUES (:u,:edad,:s)')
                        ->execute([':u' => $newUserId, ':edad' => $edad, ':s' => $sexoId]);

                    setFlash('success', 'Paciente creado correctamente.');
                }
            }
            if (empty($errors)) {
                $pdo->commit();
                redirect('/Prototipo-System/admin/pacientes.php');
            } else {
                $pdo->rollBack();
            }
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Error interno al guardar. Revisá los datos e intentá de nuevo.';
        }
    }
    $action = $pacId ? 'edit' : 'create';
}

// ─── Cargar datos del formulario de edición ───────────────────────────────────
$paciente = null;
if (($action === 'edit') && $id) {
    $stmt = $pdo->prepare('
        SELECT p.id AS pac_id, p.edad, p.sexo_id,
               u.id AS usuario_id, u.username, u.nombre, u.email
        FROM   paciente p
        JOIN   usuario u ON u.id = p.usuario_id
        WHERE  p.id = :id
    ');
    $stmt->execute([':id' => $id]);
    $paciente = $stmt->fetch();
    if (!$paciente) {
        setFlash('error', 'Paciente no encontrado.');
        redirect('/Prototipo-System/admin/pacientes.php');
    }
}

// ─── Lista ────────────────────────────────────────────────────────────────────
$pacientes = $pdo->query('
    SELECT p.id, u.username, u.nombre, u.email, p.edad, s.descripcion AS sexo
    FROM   paciente p
    JOIN   usuario u ON u.id = p.usuario_id
    LEFT JOIN sexo s ON s.id = p.sexo_id
    ORDER BY u.nombre
')->fetchAll();

$sexos = getSexos();

// ─── Renderizar ───────────────────────────────────────────────────────────────
renderHeader('Pacientes', 'pacientes');
?>

<div class="page-header">
    <div>
        <h1> Gestión de Pacientes</h1>
        <p>CRUD completo de pacientes del sistema</p>
    </div>
    <?php if ($action === 'list'): ?>
        <a href="?action=create" id="btn-nuevo-paciente" class="btn btn-primary">+ Nuevo Paciente</a>
    <?php else: ?>
        <a href="?" class="btn btn-secondary">← Volver al listado</a>
    <?php endif; ?>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert">
        <?php foreach ($errors as $e): ?>
            <p>⚠ <?= h($e) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (in_array($action, ['create', 'edit'])): ?>
    <!-- ── FORMULARIO ─────────────────────────────────────── -->
    <div class="card">
        <div class="card-title"><?= $action === 'edit' ? '✏ Editar Paciente' : ' Nuevo Paciente' ?></div>
        <form id="form-paciente" method="POST" action="/Prototipo-System/admin/pacientes.php">
            <?php if ($action === 'edit' && $paciente): ?>
                <input type="hidden" name="pac_id" value="<?= (int) $paciente['pac_id'] ?>">
                <input type="hidden" name="usuario_id" value="<?= (int) $paciente['usuario_id'] ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="nombre">Nombre completo</label>
                    <input id="nombre" name="nombre" type="text" required
                        value="<?= h($paciente['nombre'] ?? $_POST['nombre'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" required
                        value="<?= h($paciente['email'] ?? $_POST['email'] ?? '') ?>">
                </div>
            </div>

            <?php if ($action === 'create'): ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Usuario</label>
                        <input id="username" name="username" type="text" required value="<?= h($_POST['username'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input id="password" name="password" type="password" required minlength="6">
                    </div>
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label for="password">Nueva contraseña <small style="color:var(--text-muted)">(dejá vacío para no
                            cambiar)</small></label>
                    <input id="password" name="password" type="password" minlength="6" placeholder="(sin cambios)">
                </div>
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="edad">Edad</label>
                    <input id="edad" name="edad" type="number" min="1" max="120" required
                        value="<?= h((string) ($paciente['edad'] ?? $_POST['edad'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label for="sexo_id">Sexo</label>
                    <select id="sexo_id" name="sexo_id" required>
                        <option value="">— Seleccioná —</option>
                        <?php foreach ($sexos as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= ((int) ($paciente['sexo_id'] ?? $_POST['sexo_id'] ?? 0) === (int) $s['id']) ? 'selected' : '' ?>>
                                <?= h($s['descripcion']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display:flex;gap:.75rem;margin-top:.5rem;">
                <button id="btn-guardar-paciente" class="btn btn-primary" type="submit">
                    <?= $action === 'edit' ? ' Guardar cambios' : '✅ Crear paciente' ?>
                </button>
                <a href="?" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>

<?php else: ?>
    <!-- ── TABLA ──────────────────────────────────────────── -->
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Usuario</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Edad</th>
                        <th>Sexo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pacientes)): ?>
                        <tr>
                            <td colspan="7" style="text-align:center;color:var(--text-muted);padding:2rem;">Sin pacientes
                                registrados aún.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($pacientes as $p): ?>
                        <tr>
                            <td><?= (int) $p['id'] ?></td>
                            <td><?= h($p['username']) ?></td>
                            <td><?= h($p['nombre']) ?></td>
                            <td><?= h($p['email']) ?></td>
                            <td><?= (int) $p['edad'] ?></td>
                            <td><?= h($p['sexo'] ?? '—') ?></td>
                            <td style="display:flex;gap:.4rem;">
                                <a href="?action=edit&id=<?= (int) $p['id'] ?>" class="btn btn-secondary btn-sm">✏ Editar</a>
                                <a href="?action=delete&id=<?= (int) $p['id'] ?>" class="btn btn-danger btn-sm"
                                    onclick="return confirm('¿Eliminar al paciente <?= h(addslashes($p['nombre'])) ?>? Esta acción no se puede deshacer.')">
                                    🗑 Eliminar
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php renderFooter(); ?>