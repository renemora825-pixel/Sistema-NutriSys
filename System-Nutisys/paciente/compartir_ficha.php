<?php
/**
 * paciente/compartir_ficha.php
 * Gestión de acceso a la ficha clínica: compartir / revocar por nutricionista.
 * Solo el paciente dueño de la ficha puede operar aquí.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';

requireRol('paciente');

$pdo = getDB();
$userId = getUsuarioId();

// ─── Obtener paciente_id ──────────────────────────────────────────────────────
$stmtPac = $pdo->prepare('SELECT id FROM paciente WHERE usuario_id = :uid');
$stmtPac->execute([':uid' => $userId]);
$pacienteId = (int) ($stmtPac->fetchColumn() ?: 0);

if (!$pacienteId) {
    setFlash('error', 'No se encontró tu ficha de paciente.');
    redirect('/Prototipo-System/auth/logout.php');
}

// ─── Obtener o crear ficha_clinica ────────────────────────────────────────────
$stmtFicha = $pdo->prepare('SELECT id FROM ficha_clinica WHERE paciente_id = :pid');
$stmtFicha->execute([':pid' => $pacienteId]);
$fichaId = (int) ($stmtFicha->fetchColumn() ?: 0);

if (!$fichaId) {
    // Crear ficha vacía para poder compartir
    $pdo->prepare('INSERT INTO ficha_clinica (paciente_id) VALUES (:pid)')
        ->execute([':pid' => $pacienteId]);
    $fichaId = (int) $pdo->lastInsertId();
}

// ─── Acciones POST ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $nutId = sanitizeInt($_POST['nutricionista_id'] ?? '');

    if (!$nutId) {
        setFlash('error', 'Seleccioná un nutricionista válido.');
        redirect('/Prototipo-System/paciente/compartir_ficha.php');
    }

    if ($accion === 'compartir') {
        // INSERT ... ON DUPLICATE KEY UPDATE activo = 1
        $pdo->prepare('
            INSERT INTO ficha_compartida (ficha_id, nutricionista_id, activo)
            VALUES (:fid, :nid, 1)
            ON DUPLICATE KEY UPDATE activo = 1, fecha_compartido = CURRENT_TIMESTAMP
        ')->execute([':fid' => $fichaId, ':nid' => $nutId]);
        setFlash('success', 'Ficha compartida correctamente con el nutricionista.');

    } elseif ($accion === 'revocar') {
        // Verificar que realmente pertenece a este paciente (seguridad)
        $check = $pdo->prepare('
            SELECT fc.id FROM ficha_compartida fc
            WHERE fc.ficha_id = :fid AND fc.nutricionista_id = :nid
        ');
        $check->execute([':fid' => $fichaId, ':nid' => $nutId]);
        if ($check->fetch()) {
            $pdo->prepare('
                UPDATE ficha_compartida SET activo = 0
                WHERE ficha_id = :fid AND nutricionista_id = :nid
            ')->execute([':fid' => $fichaId, ':nid' => $nutId]);
            setFlash('success', 'Acceso revocado correctamente.');
        } else {
            setFlash('error', 'No se encontró el acceso para revocar.');
        }
    }

    redirect('/Prototipo-System/paciente/compartir_ficha.php');
}

// ─── Cargar nutricionistas con acceso activo ──────────────────────────────────
$conAcceso = $pdo->prepare('
    SELECT n.id AS nut_id, u.nombre, u.email, e.nombre AS especialidad,
           fc.fecha_compartido
    FROM   ficha_compartida fc
    JOIN   nutricionista n ON n.id = fc.nutricionista_id
    JOIN   usuario       u ON u.id = n.usuario_id
    LEFT JOIN especialidad e ON e.id = n.especialidad_id
    WHERE  fc.ficha_id = :fid AND fc.activo = 1
    ORDER BY u.nombre
');
$conAcceso->execute([':fid' => $fichaId]);
$nutAcceso = $conAcceso->fetchAll();
$nutAccesoIds = array_column($nutAcceso, 'nut_id');

// ─── Cargar todos los nutricionistas disponibles (para el selector) ───────────
$todosNut = $pdo->query('
    SELECT n.id, u.nombre, u.email, e.nombre AS especialidad
    FROM   nutricionista n
    JOIN   usuario       u ON u.id = n.usuario_id
    LEFT JOIN especialidad e ON e.id = n.especialidad_id
    ORDER BY u.nombre
')->fetchAll();

renderHeader('Compartir Ficha', 'ficha');
?>

<div class="page-header">
    <div>
        <h1>Compartir Ficha Clínica</h1>
        <p>Controlá quién tiene acceso a tu historia clínica nutricional</p>
    </div>
    <a href="/Prototipo-System/paciente/ficha_clinica.php" class="btn btn-secondary">← Volver a la ficha</a>
</div>

<!-- ── COMPARTIR CON NUEVO NUTRICIONISTA ── -->
<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-title"> Compartir con un nutricionista</div>
    <p style="color:var(--text-muted);font-size:.88rem;margin-bottom:1.25rem;">
        Al compartir tu ficha, el nutricionista podrá verla en modo de solo lectura mientras el acceso esté activo.
    </p>

    <?php
    // Solo mostrar nutricionistas que aún no tienen acceso activo
    $disponibles = array_filter($todosNut, fn($n) => !in_array((int) $n['id'], $nutAccesoIds));
    ?>

    <?php if (empty($disponibles)): ?>
        <p style="color:var(--text-muted);font-style:italic;">
            Todos los nutricionistas disponibles ya tienen acceso a tu ficha.
        </p>
    <?php else: ?>
        <form id="form-compartir" method="POST" action="">
            <input type="hidden" name="accion" value="compartir">
            <div style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap;">
                <div class="form-group" style="flex:1;min-width:280px;margin-bottom:0;">
                    <label for="nut-selector">Seleccioná el nutricionista</label>
                    <select id="nut-selector" name="nutricionista_id" required>
                        <option value="">— Elegí un nutricionista —</option>
                        <?php foreach ($disponibles as $n): ?>
                            <option value="<?= (int) $n['id'] ?>">
                                <?= h($n['nombre']) ?>
                                <?php if ($n['especialidad']): ?>— <?= h($n['especialidad']) ?><?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button id="btn-compartir" class="btn btn-primary" type="submit"
                    onclick="return confirm('¿Querés compartir tu ficha clínica con este nutricionista?')">
                    🔗 Compartir ficha
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<!-- ── NUTRICIONISTAS CON ACCESO ACTIVO ── -->
<div class="card">
    <div class="card-title">👁 Nutricionistas con acceso a mi ficha</div>

    <?php if (empty($nutAcceso)): ?>
        <p style="color:var(--text-muted);font-style:italic;padding:.5rem 0;">
            Ningún nutricionista tiene acceso a tu ficha clínica por ahora.
        </p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nutricionista</th>
                        <th>Email</th>
                        <th>Especialidad</th>
                        <th>Compartida el</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($nutAcceso as $n): ?>
                        <tr>
                            <td><?= h($n['nombre']) ?></td>
                            <td><?= h($n['email']) ?></td>
                            <td><?= h($n['especialidad'] ?? '—') ?></td>
                            <td><?= h(date('d/m/Y H:i', strtotime($n['fecha_compartido']))) ?></td>
                            <td>
                                <form method="POST" action="" style="display:inline;">
                                    <input type="hidden" name="accion" value="revocar">
                                    <input type="hidden" name="nutricionista_id" value="<?= (int) $n['nut_id'] ?>">
                                    <button class="btn btn-danger btn-sm" type="submit"
                                        onclick="return confirm('¿Revocar acceso a <?= h(addslashes($n['nombre'])) ?>? Ya no podrá ver tu ficha.')">
                                        Revocar acceso
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php renderFooter(); ?>