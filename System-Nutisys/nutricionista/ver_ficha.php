<?php
/**
 * nutricionista/ver_ficha.php
 * Vista de SOLO LECTURA de la ficha clínica de un paciente.
 *
 * PRIVACIDAD: Solo se permite el acceso si existe una fila en ficha_compartida
 * con activo = 1 para (ficha_id, nutricionista_id). Si no, responde 403.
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

$pacienteId = sanitizeInt($_GET['paciente_id'] ?? '');

if (!$pacienteId) {
    setFlash('error', 'Paciente no especificado.');
    redirect('/Prototipo-System/nutricionista/pacientes_ficha.php');
}

// ─── VERIFICACIÓN DE ACCESO ── PUNTO CRÍTICO DE PRIVACIDAD ───────────────────
// La consulta combina ficha_compartida + ficha_clinica + paciente en un solo JOIN.
// Si el nutricionista NO tiene acceso activo, la query no devuelve nada → 403.
$stmtAcceso = $pdo->prepare('
    SELECT
        fc.id             AS ficha_id,
        fc.fecha_nacimiento,
        fc.telefono,
        fc.escolaridad,
        fc.ocupacion,
        fc.estado_civil,
        fc.observaciones,
        fc.updated_at,
        p.id              AS paciente_id,
        p.edad,
        s.descripcion     AS sexo,
        u.nombre          AS paciente_nombre,
        u.email           AS paciente_email
    FROM   ficha_compartida fcomp
    JOIN   ficha_clinica    fc   ON fc.id  = fcomp.ficha_id
    JOIN   paciente         p    ON p.id   = fc.paciente_id
    JOIN   usuario          u    ON u.id   = p.usuario_id
    LEFT JOIN sexo          s    ON s.id   = p.sexo_id
    WHERE  fcomp.nutricionista_id = :nid
      AND  fcomp.activo           = 1
      AND  p.id                   = :pid
    LIMIT  1
');
$stmtAcceso->execute([':nid' => $nutricionistaId, ':pid' => $pacienteId]);
$ficha = $stmtAcceso->fetch();

// ─── 403 si no hay acceso ─────────────────────────────────────────────────────
if (!$ficha) {
    http_response_code(403);
    renderHeader('Acceso denegado', '');
    ?>
    <div style="text-align:center;padding:4rem 1rem;">
        <p style="font-size:3rem;margin-bottom:1rem;"></p>
        <h1 style="font-size:1.5rem;margin-bottom:.75rem;">Acceso denegado (403)</h1>
        <p style="color:var(--text-muted);max-width:420px;margin:0 auto 1.5rem;">
            No tieness acceso a la ficha clínica de este paciente,
            o el paciente revocó el permiso que te había otorgado.
        </p>
        <a href="/Prototipo-System/nutricionista/pacientes_ficha.php" class="btn btn-secondary">
            ← Volver a mis pacientes
        </a>
    </div>
    <?php
    renderFooter();
    exit;
}

$fichaId = (int) $ficha['ficha_id'];

// ─── Cargar antecedentes familiares ───────────────────────────────────────────
$stmtAF = $pdo->prepare('
    SELECT e.nombre AS enfermedad, af.tiene, af.parentesco
    FROM   antecedente_familiar af
    JOIN   enfermedad e ON e.id = af.enfermedad_id
    WHERE  af.ficha_id = :fid
    ORDER BY e.nombre
');
$stmtAF->execute([':fid' => $fichaId]);
$antFam = $stmtAF->fetchAll();

// ─── Cargar antecedentes personales ──────────────────────────────────────────
$stmtAP = $pdo->prepare('
    SELECT e.nombre AS enfermedad
    FROM   antecedente_personal ap
    JOIN   enfermedad e ON e.id = ap.enfermedad_id
    WHERE  ap.ficha_id = :fid
    ORDER BY e.nombre
');
$stmtAP->execute([':fid' => $fichaId]);
$antPers = array_column($stmtAP->fetchAll(), 'enfermedad');

// ─── Cargar síntomas ──────────────────────────────────────────────────────────
$stmtSint = $pdo->prepare('
    SELECT s.nombre AS sintoma
    FROM   ficha_sintoma fs
    JOIN   sintoma s ON s.id = fs.sintoma_id
    WHERE  fs.ficha_id = :fid
    ORDER BY s.nombre
');
$stmtSint->execute([':fid' => $fichaId]);
$sintomas = array_column($stmtSint->fetchAll(), 'sintoma');

renderHeader('Ficha Clínica — ' . $ficha['paciente_nombre'], 'fichas');
?>

<style>
    .ficha-ro-section {
        margin-bottom: 1.75rem;
    }

    .ficha-ro-section h3 {
        font-size: .95rem;
        font-weight: 700;
        color: var(--accent);
        margin-bottom: .85rem;
        padding-bottom: .4rem;
        border-bottom: 1px solid var(--border);
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: .85rem;
    }

    .info-item label {
        display: block;
        font-size: .75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--text-muted);
        margin-bottom: .25rem;
    }

    .info-item p {
        font-size: .95rem;
        color: var(--text);
    }

    .badge-list {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
    }

    .badge {
        background: rgba(47, 159, 119, .15);
        border: 1px solid var(--primary);
        color: var(--accent);
        padding: .3rem .75rem;
        border-radius: 20px;
        font-size: .82rem;
        font-weight: 500;
    }

    .badge-no {
        background: var(--surface2);
        border: 1px solid var(--border);
        color: var(--text-muted);
        padding: .3rem .75rem;
        border-radius: 20px;
        font-size: .82rem;
    }

    .af-ro-table {
        width: 100%;
        border-collapse: collapse;
    }

    .af-ro-table th {
        background: var(--surface2);
        padding: .5rem .85rem;
        font-size: .76rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--text-muted);
        border-bottom: 1px solid var(--border);
        text-align: left;
    }

    .af-ro-table td {
        padding: .55rem .85rem;
        border-bottom: 1px solid var(--border);
        font-size: .88rem;
    }

    .af-ro-table tr:last-child td {
        border-bottom: none;
    }

    .si-badge {
        color: var(--primary);
        font-weight: 600;
    }

    .no-badge {
        color: var(--text-muted);
    }

    .readonly-banner {
        background: rgba(47, 159, 119, .1);
        border: 1px solid var(--primary);
        color: var(--accent);
        padding: .7rem 1rem;
        border-radius: 8px;
        font-size: .875rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: .6rem;
    }
</style>

<div class="page-header">
    <div>
        <h1> Ficha Clínica: <?= h($ficha['paciente_nombre']) ?></h1>
        <p>Solo lectura — última actualización:
            <?= $ficha['updated_at'] ? h(date('d/m/Y H:i', strtotime($ficha['updated_at']))) : 'Sin datos aún' ?>
        </p>
    </div>
    <a href="/Prototipo-System/nutricionista/pacientes_ficha.php" class="btn btn-secondary">← Volver</a>
</div>

<div class="readonly-banner">
    Esta información es privada y fue compartida exclusivamente contigo. No está disponible para otros profesionales.
</div>

<div class="card">

    <!-- ── 1. DATOS DE IDENTIFICACIÓN ── -->
    <div class="ficha-ro-section">
        <h3> Datos de Identificación</h3>
        <div class="info-grid">
            <div class="info-item">
                <label>Nombre completo</label>
                <p><?= h($ficha['paciente_nombre']) ?></p>
            </div>
            <div class="info-item">
                <label>Email</label>
                <p><?= h($ficha['paciente_email']) ?></p>
            </div>
            <div class="info-item">
                <label>Fecha de nacimiento</label>
                <p><?= $ficha['fecha_nacimiento'] ? h(date('d/m/Y', strtotime($ficha['fecha_nacimiento']))) : '<span style="color:var(--text-muted)">Sin datos</span>' ?>
                </p>
            </div>
            <div class="info-item">
                <label>Teléfono</label>
                <p><?= $ficha['telefono'] ? h($ficha['telefono']) : '<span style="color:var(--text-muted)">Sin datos</span>' ?>
                </p>
            </div>
            <div class="info-item">
                <label>Escolaridad</label>
                <p><?= $ficha['escolaridad'] ? h($ficha['escolaridad']) : '<span style="color:var(--text-muted)">Sin datos</span>' ?>
                </p>
            </div>
            <div class="info-item">
                <label>Ocupación</label>
                <p><?= $ficha['ocupacion'] ? h($ficha['ocupacion']) : '<span style="color:var(--text-muted)">Sin datos</span>' ?>
                </p>
            </div>
            <div class="info-item">
                <label>Estado civil</label>
                <p><?= $ficha['estado_civil'] ? h($ficha['estado_civil']) : '<span style="color:var(--text-muted)">Sin datos</span>' ?>
                </p>
            </div>
            <div class="info-item">
                <label>Edad</label>
                <p><?= $ficha['edad'] ? (int) $ficha['edad'] . ' años' : '<span style="color:var(--text-muted)">Sin datos</span>' ?>
                </p>
            </div>
            <div class="info-item">
                <label>Sexo</label>
                <p><?= $ficha['sexo'] ? h($ficha['sexo']) : '<span style="color:var(--text-muted)">Sin datos</span>' ?>
                </p>
            </div>
        </div>
    </div>

    <!-- ── 2. ANTECEDENTES HEREDOFAMILIARES ── -->
    <div class="ficha-ro-section">
        <h3>Antecedentes Heredofamiliares</h3>
        <?php if (empty($antFam)): ?>
            <p class="badge-no" style="border-radius:8px;display:inline-block;">Sin datos registrados</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="af-ro-table">
                    <thead>
                        <tr>
                            <th>Enfermedad</th>
                            <th>¿Antecedente familiar?</th>
                            <th>Parentesco</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($antFam as $af): ?>
                            <tr>
                                <td><?= h($af['enfermedad']) ?></td>
                                <td>
                                    <?php if ($af['tiene'] === 'si'): ?>
                                        <span class="si-badge">✔ Sí</span>
                                    <?php else: ?>
                                        <span class="no-badge">No</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= h($af['parentesco'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- ── 3. ANTECEDENTES PERSONALES ── -->
    <div class="ficha-ro-section">
        <h3> Antecedentes Personales</h3>
        <?php if (empty($antPers)): ?>
            <span class="badge-no">Sin antecedentes personales registrados</span>
        <?php else: ?>
            <div class="badge-list">
                <?php foreach ($antPers as $ap): ?>
                    <span class="badge">🔴 <?= h($ap) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- ── 4. SÍNTOMAS DEL ÚLTIMO MES ── -->
    <div class="ficha-ro-section">
        <h3>🌡 Síntomas del Último Mes</h3>
        <?php if (empty($sintomas)): ?>
            <span class="badge-no">Sin síntomas registrados</span>
        <?php else: ?>
            <div class="badge-list">
                <?php foreach ($sintomas as $s): ?>
                    <span class="badge">⚠ <?= h($s) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- ── 5. OBSERVACIONES ── -->
    <div class="ficha-ro-section">
        <h3>Observaciones del Paciente</h3>
        <?php if ($ficha['observaciones']): ?>
            <div
                style="background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:1rem;font-size:.93rem;white-space:pre-wrap;line-height:1.65;">
                <?= h($ficha['observaciones']) ?>
            </div>
        <?php else: ?>
            <span class="badge-no">Sin observaciones adicionales</span>
        <?php endif; ?>
    </div>

</div>

<?php renderFooter(); ?>