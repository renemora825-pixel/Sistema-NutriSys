<?php
/**
 * admin/nutricionistas.php
 * CRUD de Nutricionistas para el Administrador.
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
    $stmt = $pdo->prepare('SELECT usuario_id FROM nutricionista WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $nut = $stmt->fetch();

    if ($nut) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM nutricionista WHERE id         = :id')->execute([':id' => $id]);
            $pdo->prepare('DELETE FROM usuario_rol  WHERE usuario_id = :uid')->execute([':uid' => $nut['usuario_id']]);
            $pdo->prepare('DELETE FROM usuario      WHERE id         = :uid')->execute([':uid' => $nut['usuario_id']]);
            $pdo->commit();
            setFlash('success', 'Nutricionista eliminado correctamente.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('error', 'No se pudo eliminar el nutricionista.');
        }
    }
    redirect('/Prototipo-System/admin/nutricionistas.php');
}

// ─── POST (crear / editar) ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitizeStr($_POST['nombre'] ?? '');
    $username = sanitizeStr($_POST['username'] ?? '');
    $email = sanitizeEmail($_POST['email'] ?? '');
    $matricula = sanitizeStr($_POST['matricula'] ?? '');
    $especialidadId = sanitizeInt($_POST['especialidad_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $nutId = sanitizeInt($_POST['nut_id'] ?? '');
    $usuId = sanitizeInt($_POST['usuario_id'] ?? '');

    if ($nombre === '')
        $errors[] = 'El nombre es requerido.';
    if ($email === null)
        $errors[] = 'El email no es válido.';
    if ($matricula === '')
        $errors[] = 'La matrícula es requerida.';
    if ($especialidadId === null)
        $errors[] = 'La especialidad es requerida.';

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            if ($nutId) {
                // EDITAR
                $pdo->prepare('UPDATE usuario SET nombre=:n, email=:e WHERE id=:id')
                    ->execute([':n' => $nombre, ':e' => $email, ':id' => $usuId]);
                if ($password !== '') {
                    $pdo->prepare('UPDATE usuario SET password_hash=:h WHERE id=:id')
                        ->execute([':h' => password_hash($password, PASSWORD_BCRYPT), ':id' => $usuId]);
                }
                $pdo->prepare('UPDATE nutricionista SET especialidad_id=:esp, matricula=:mat WHERE id=:id')
                    ->execute([':esp' => $especialidadId, ':mat' => $matricula, ':id' => $nutId]);
                setFlash('success', 'Nutricionista actualizado correctamente.');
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

                    $rolId = getRolIdByNombre('nutricionista');
                    $pdo->prepare('INSERT INTO usuario_rol (usuario_id, rol_id) VALUES (:u,:r)')
                        ->execute([':u' => $newUserId, ':r' => $rolId]);

                    $pdo->prepare('INSERT INTO nutricionista (usuario_id, especialidad_id, matricula) VALUES (:u,:esp,:mat)')
                        ->execute([':u' => $newUserId, ':esp' => $especialidadId, ':mat' => $matricula]);

                    setFlash('success', 'Nutricionista creado correctamente.');
                }
            }
            if (empty($errors)) {
                $pdo->commit();
                redirect('/Prototipo-System/admin/nutricionistas.php');
            } else {
                $pdo->rollBack();
            }
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Error interno al guardar. Revisá los datos.';
        }
    }
    $action = $nutId ? 'edit' : 'create';
}

// ─── Cargar datos para edición ────────────────────────────────────────────────
$nutricionista = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare('
        SELECT n.id AS nut_id, n.especialidad_id, n.matricula,
               u.id AS usuario_id, u.username, u.nombre, u.email
        FROM   nutricionista n
        JOIN   usuario u ON u.id = n.usuario_id
        WHERE  n.id = :id
    ');
    $stmt->execute([':id' => $id]);
    $nutricionista = $stmt->fetch();
    if (!$nutricionista) {
        setFlash('error', 'Nutricionista no encontrado.');
        redirect('/Prototipo-System/admin/nutricionistas.php');
    }
}

// ─── Lista ────────────────────────────────────────────────────────────────────
$nutricionistas = $pdo->query('
    SELECT n.id, u.username, u.nombre, u.email, n.matricula, e.nombre AS especialidad
    FROM   nutricionista n
    JOIN   usuario u ON u.id = n.usuario_id
    LEFT JOIN especialidad e ON e.id = n.especialidad_id
    ORDER BY u.nombre
')->fetchAll();

$especialidades = getEspecialidades();

// ─── Renderizar ───────────────────────────────────────────────────────────────
renderHeader('Nutricionistas', 'nutricionistas');
?>

<div class="page-header">
    <div>
        <h1> Gestión de Nutricionistas</h1>
        <p>CRUD completo de profesionales del sistema</p>
    </div>
    <?php if ($action === 'list'): ?>
        <a href="?action=create" id="btn-nuevo-nutricionista" class="btn btn-primary">+ Nuevo Nutricionista</a>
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
        <div class="card-title"><?= $action === 'edit' ? '✏ Editar Nutricionista' : ' Nuevo Nutricionista' ?></div>
        <form id="form-nutricionista" method="POST" action="/Prototipo-System/admin/nutricionistas.php">
            <?php if ($action === 'edit' && $nutricionista): ?>
                <input type="hidden" name="nut_id" value="<?= (int) $nutricionista['nut_id'] ?>">
                <input type="hidden" name="usuario_id" value="<?= (int) $nutricionista['usuario_id'] ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="nombre">Nombre completo</label>
                    <input id="nombre" name="nombre" type="text" required
                        value="<?= h($nutricionista['nombre'] ?? $_POST['nombre'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" required
                        value="<?= h($nutricionista['email'] ?? $_POST['email'] ?? '') ?>">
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
                    <label for="especialidad_id">Especialidad</label>
                    <select id="especialidad_id" name="especialidad_id" required>
                        <option value="">— Seleccioná —</option>
                        <?php foreach ($especialidades as $esp): ?>
                            <option value="<?= (int) $esp['id'] ?>" <?= ((int) ($nutricionista['especialidad_id'] ?? $_POST['especialidad_id'] ?? 0) === (int) $esp['id']) ? 'selected' : '' ?>>
                                <?= h($esp['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="matricula">N° de matrícula</label>
                    <input id="matricula" name="matricula" type="text" required
                        value="<?= h($nutricionista['matricula'] ?? $_POST['matricula'] ?? '') ?>">
                </div>
            </div>

            <div style="display:flex;gap:.75rem;margin-top:.5rem;">
                <button id="btn-guardar-nutricionista" class="btn btn-primary" type="submit">
                    <?= $action === 'edit' ? ' Guardar cambios' : '✅ Crear nutricionista' ?>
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
                        <th>Matrícula</th>
                        <th>Especialidad</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($nutricionistas)): ?>
                        <tr>
                            <td colspan="7" style="text-align:center;color:var(--text-muted);padding:2rem;">Sin nutricionistas
                                registrados aún.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($nutricionistas as $n): ?>
                        <tr>
                            <td><?= (int) $n['id'] ?></td>
                            <td><?= h($n['username']) ?></td>
                            <td><?= h($n['nombre']) ?></td>
                            <td><?= h($n['email']) ?></td>
                            <td><?= h($n['matricula']) ?></td>
                            <td><?= h($n['especialidad'] ?? '—') ?></td>
                            <td style="display:flex;gap:.4rem;">
                                <a href="?action=edit&id=<?= (int) $n['id'] ?>" class="btn btn-secondary btn-sm">✏ Editar</a>
                                <a href="?action=delete&id=<?= (int) $n['id'] ?>" class="btn btn-danger btn-sm"
                                    onclick="return confirm('¿Eliminar al nutricionista <?= h(addslashes($n['nombre'])) ?>? Esta acción no se puede deshacer.')">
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