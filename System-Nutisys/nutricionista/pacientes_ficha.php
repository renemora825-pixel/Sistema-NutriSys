<?php
/**
 * nutricionista/pacientes_ficha.php
 * Lista los pacientes que compartieron su ficha clínica con este nutricionista.
 * Acceso: solo nutricionista autenticado y con ficha_compartida activo=1.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';

requireRol('nutricionista');

$pdo = getDB();
$userId = getUsuarioId();

// ─── Obtener nutricionista_id del usuario en sesión ───────────────────────────
$stmtNut = $pdo->prepare('SELECT id FROM nutricionista WHERE usuario_id = :uid');
$stmtNut->execute([':uid' => $userId]);
$nutricionistaId = (int) ($stmtNut->fetchColumn() ?: 0);

if (!$nutricionistaId) {
    setFlash('error', 'No se encontró tu ficha profesional.');
    redirect('/Prototipo-System/auth/logout.php');
}

// ─── Pacientes con ficha compartida activa ────────────────────────────────────
$stmt = $pdo->prepare('
    SELECT
        p.id          AS paciente_id,
        u.nombre,
        u.email,
        p.edad,
        s.descripcion AS sexo,
        fc.id         AS ficha_id,
        fcomp.fecha_compartido
    FROM   ficha_compartida fcomp
    JOIN   ficha_clinica    fc   ON fc.id = fcomp.ficha_id
    JOIN   paciente         p    ON p.id  = fc.paciente_id
    JOIN   usuario          u    ON u.id  = p.usuario_id
    LEFT JOIN sexo          s    ON s.id  = p.sexo_id
    WHERE  fcomp.nutricionista_id = :nid
      AND  fcomp.activo = 1
    ORDER BY u.nombre
');
$stmt->execute([':nid' => $nutricionistaId]);
$pacientes = $stmt->fetchAll();

renderHeader('Fichas de Pacientes', 'fichas');
?>

<div class="page-header">
    <div>
        <h1>Fichas Clínicas Compartidas</h1>
        <p>Pacientes que te dieron acceso a su historia clínica nutricional</p>
    </div>
</div>

<div class="card">
    <?php if (empty($pacientes)): ?>
        <div style="text-align:center;padding:3rem 1rem;color:var(--text-muted);">
            <p style="font-size:2.5rem;margin-bottom:.75rem;">📭</p>
            <p style="font-size:1rem;font-weight:500;">Ningún paciente ha compartido su ficha contigo aún.</p>
            <p style="font-size:.875rem;margin-top:.4rem;">Cuando un paciente comparta su ficha, aparecerá aquí.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Paciente</th>
                        <th>Email</th>
                        <th>Edad</th>
                        <th>Sexo</th>
                        <th>Compartida el</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pacientes as $p): ?>
                        <tr>
                            <td><strong><?= h($p['nombre']) ?></strong></td>
                            <td><?= h($p['email']) ?></td>
                            <td><?= (int) $p['edad'] ?></td>
                            <td><?= h($p['sexo'] ?? '—') ?></td>
                            <td><?= h(date('d/m/Y', strtotime($p['fecha_compartido']))) ?></td>
                            <td>
                                <a href="/Prototipo-System/nutricionista/ver_ficha.php?paciente_id=<?= (int) $p['paciente_id'] ?>"
                                    class="btn btn-primary btn-sm">
                                    👁 Ver ficha
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p style="color:var(--text-muted);font-size:.8rem;margin-top:1rem;">
            Total: <?= count($pacientes) ?> paciente<?= count($pacientes) !== 1 ? 's' : '' ?> con ficha compartida activa.
        </p>
    <?php endif; ?>
</div>

<?php renderFooter(); ?>