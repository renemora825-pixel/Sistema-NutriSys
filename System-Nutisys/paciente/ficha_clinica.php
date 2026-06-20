<?php
/**
 * paciente/ficha_clinica.php
 * Historia Clínica Nutricional del paciente — formulario de edición propio.
 * Solo el paciente dueño puede ver y editar este formulario.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';

requireRol('paciente');

$pdo    = getDB();
$userId = getUsuarioId();
$errors = [];

// ─── Obtener paciente_id a partir del usuario en sesión ──────────────────────
$stmtPac = $pdo->prepare('SELECT id FROM paciente WHERE usuario_id = :uid');
$stmtPac->execute([':uid' => $userId]);
$pacienteId = (int)($stmtPac->fetchColumn() ?: 0);

if (!$pacienteId) {
    setFlash('error', 'No se encontró tu ficha de paciente.');
    redirect('/Prototipo-System/auth/logout.php');
}

// ─── Cargar catálogos ─────────────────────────────────────────────────────────
$enfermedades = $pdo->query('SELECT id, nombre FROM enfermedad ORDER BY nombre')->fetchAll();
$sintomas     = $pdo->query('SELECT id, nombre FROM sintoma    ORDER BY nombre')->fetchAll();

// ─── Cargar ficha existente (si existe) ───────────────────────────────────────
$stmtFicha = $pdo->prepare('SELECT * FROM ficha_clinica WHERE paciente_id = :pid');
$stmtFicha->execute([':pid' => $pacienteId]);
$ficha = $stmtFicha->fetch() ?: [];
$fichaId = isset($ficha['id']) ? (int)$ficha['id'] : null;

// ─── Cargar antecedentes familiares guardados (indexados por enfermedad_id) ───
$afGuardados = [];
if ($fichaId) {
    $stmtAF = $pdo->prepare('SELECT enfermedad_id, tiene, parentesco FROM antecedente_familiar WHERE ficha_id = :fid');
    $stmtAF->execute([':fid' => $fichaId]);
    foreach ($stmtAF->fetchAll() as $row) {
        $afGuardados[(int)$row['enfermedad_id']] = $row;
    }
}

// ─── Cargar antecedentes personales guardados (set de ids) ───────────────────
$apGuardados = [];
if ($fichaId) {
    $stmtAP = $pdo->prepare('SELECT enfermedad_id FROM antecedente_personal WHERE ficha_id = :fid');
    $stmtAP->execute([':fid' => $fichaId]);
    $apGuardados = array_column($stmtAP->fetchAll(), 'enfermedad_id');
}

// ─── Cargar síntomas guardados (set de ids) ───────────────────────────────────
$sintGuardados = [];
if ($fichaId) {
    $stmtSint = $pdo->prepare('SELECT sintoma_id FROM ficha_sintoma WHERE ficha_id = :fid');
    $stmtSint->execute([':fid' => $fichaId]);
    $sintGuardados = array_column($stmtSint->fetchAll(), 'sintoma_id');
}

// ─── POST: guardar / UPSERT ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Datos de identificación
    $fechaNac    = sanitizeStr($_POST['fecha_nacimiento'] ?? '');
    $telefono    = sanitizeStr($_POST['telefono']        ?? '');
    $escolaridad = sanitizeStr($_POST['escolaridad']     ?? '');
    $ocupacion   = sanitizeStr($_POST['ocupacion']       ?? '');
    $estadoCivil = sanitizeStr($_POST['estado_civil']    ?? '');
    $observaciones = sanitizeStr($_POST['observaciones'] ?? '');

    // Validación básica de fecha
    if ($fechaNac !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaNac)) {
        $errors[] = 'El formato de fecha de nacimiento no es válido.';
    }

    // --- Antecedentes familiares: array tiene[enfermedad_id] y parentesco[enfermedad_id]
    $afPost = $_POST['af_tiene']     ?? [];   // ['1'=>'si', '2'=>'no', ...]
    $afPar  = $_POST['af_parentesco'] ?? [];  // ['1'=>'Madre', ...]

    // --- Antecedentes personales: array de ids checked
    $apPost   = array_map('intval', (array)($_POST['ap_enf'] ?? []));

    // --- Síntomas: array de ids checked
    $sintPost = array_map('intval', (array)($_POST['sint_ids'] ?? []));

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // 1. UPSERT ficha_clinica
            if ($fichaId) {
                $pdo->prepare('
                    UPDATE ficha_clinica
                    SET fecha_nacimiento=:fn, telefono=:tel, escolaridad=:esc,
                        ocupacion=:ocu, estado_civil=:ec, observaciones=:obs
                    WHERE id = :id
                ')->execute([
                    ':fn'  => $fechaNac    ?: null,
                    ':tel' => $telefono    ?: null,
                    ':esc' => $escolaridad ?: null,
                    ':ocu' => $ocupacion   ?: null,
                    ':ec'  => $estadoCivil ?: null,
                    ':obs' => $observaciones ?: null,
                    ':id'  => $fichaId,
                ]);
            } else {
                $pdo->prepare('
                    INSERT INTO ficha_clinica
                        (paciente_id, fecha_nacimiento, telefono, escolaridad,
                         ocupacion, estado_civil, observaciones)
                    VALUES (:pid, :fn, :tel, :esc, :ocu, :ec, :obs)
                ')->execute([
                    ':pid' => $pacienteId,
                    ':fn'  => $fechaNac    ?: null,
                    ':tel' => $telefono    ?: null,
                    ':esc' => $escolaridad ?: null,
                    ':ocu' => $ocupacion   ?: null,
                    ':ec'  => $estadoCivil ?: null,
                    ':obs' => $observaciones ?: null,
                ]);
                $fichaId = (int)$pdo->lastInsertId();
                $ficha['id'] = $fichaId;
            }

            // 2. Reemplazar antecedentes familiares
            $pdo->prepare('DELETE FROM antecedente_familiar WHERE ficha_id = :fid')
                ->execute([':fid' => $fichaId]);

            $stmtInsAF = $pdo->prepare('
                INSERT INTO antecedente_familiar (ficha_id, enfermedad_id, tiene, parentesco)
                VALUES (:fid, :eid, :tiene, :par)
            ');
            foreach ($enfermedades as $enf) {
                $eid   = (int)$enf['id'];
                $tiene = in_array($afPost[$eid] ?? '', ['si', 'no']) ? $afPost[$eid] : 'no';
                $par   = sanitizeStr($afPar[$eid] ?? '');
                $stmtInsAF->execute([
                    ':fid'   => $fichaId,
                    ':eid'   => $eid,
                    ':tiene' => $tiene,
                    ':par'   => $par ?: null,
                ]);
            }

            // 3. Reemplazar antecedentes personales
            $pdo->prepare('DELETE FROM antecedente_personal WHERE ficha_id = :fid')
                ->execute([':fid' => $fichaId]);

            if (!empty($apPost)) {
                $stmtInsAP = $pdo->prepare('
                    INSERT IGNORE INTO antecedente_personal (ficha_id, enfermedad_id)
                    VALUES (:fid, :eid)
                ');
                foreach ($apPost as $eid) {
                    $stmtInsAP->execute([':fid' => $fichaId, ':eid' => $eid]);
                }
            }

            // 4. Reemplazar síntomas
            $pdo->prepare('DELETE FROM ficha_sintoma WHERE ficha_id = :fid')
                ->execute([':fid' => $fichaId]);

            if (!empty($sintPost)) {
                $stmtInsSint = $pdo->prepare('
                    INSERT IGNORE INTO ficha_sintoma (ficha_id, sintoma_id)
                    VALUES (:fid, :sid)
                ');
                foreach ($sintPost as $sid) {
                    $stmtInsSint->execute([':fid' => $fichaId, ':sid' => $sid]);
                }
            }

            $pdo->commit();
            setFlash('success', 'Ficha clínica guardada correctamente.');
            redirect('/Prototipo-System/paciente/ficha_clinica.php');

        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('ficha_clinica save error: ' . $e->getMessage());
            $errors[] = 'Error interno al guardar. Intentá de nuevo.';
        }
    }

    // Si hubo errores, rellenar datos temporales del POST para re-render
    $ficha['fecha_nacimiento'] = $fechaNac;
    $ficha['telefono']         = $telefono;
    $ficha['escolaridad']      = $escolaridad;
    $ficha['ocupacion']        = $ocupacion;
    $ficha['estado_civil']     = $estadoCivil;
    $ficha['observaciones']    = $observaciones;

    // Reconstruir índices para re-render
    $afGuardados = [];
    foreach ($enfermedades as $enf) {
        $eid = (int)$enf['id'];
        $afGuardados[$eid] = [
            'tiene'     => $afPost[$eid]  ?? 'no',
            'parentesco'=> sanitizeStr($afPar[$eid] ?? ''),
        ];
    }
    $apGuardados   = $apPost;
    $sintGuardados = $sintPost;
}

// ─── Render ───────────────────────────────────────────────────────────────────
renderHeader('Ficha Clínica', 'ficha');
?>

<style>
    /* ── Extra styles para la ficha ── */
    .section-sep {
        border: none;
        border-top: 1px solid var(--border);
        margin: 1.75rem 0 1.25rem;
    }
    .section-title {
        font-size: 1rem;
        font-weight: 700;
        color: var(--accent);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: .5rem;
    }
    /* Tabla antecedentes familiares */
    .af-table { width: 100%; border-collapse: collapse; }
    .af-table th {
        background: var(--surface2);
        padding: .55rem .85rem;
        font-size: .78rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--text-muted);
        border-bottom: 1px solid var(--border);
        text-align: left;
    }
    .af-table td {
        padding: .55rem .85rem;
        border-bottom: 1px solid var(--border);
        font-size: .9rem;
        vertical-align: middle;
    }
    .af-table tr:last-child td { border-bottom: none; }
    .af-table tr:hover { background: var(--surface2); }
    .radio-group { display: flex; gap: 1rem; align-items: center; }
    .radio-group label { display: flex; align-items: center; gap: .35rem; cursor: pointer; font-size: .88rem; }
    .radio-group input[type=radio] { accent-color: var(--primary); width: 15px; height: 15px; }
    /* Checkbox grid */
    .check-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
        gap: .6rem;
    }
    .check-item {
        display: flex;
        align-items: center;
        gap: .5rem;
        background: var(--surface2);
        border: 1px solid var(--border);
        border-radius: 7px;
        padding: .55rem .85rem;
        cursor: pointer;
        transition: border-color .15s, background .15s;
        font-size: .88rem;
    }
    .check-item:hover { border-color: var(--primary); }
    .check-item input[type=checkbox] { accent-color: var(--primary); width: 15px; height: 15px; flex-shrink: 0; }
    .check-item.checked { border-color: var(--primary); background: rgba(47,159,119,.1); }
    .parentesco-input {
        background: var(--surface2);
        border: 1px solid var(--border);
        border-radius: 6px;
        color: var(--text);
        padding: .35rem .65rem;
        font-family: inherit;
        font-size: .85rem;
        width: 100%;
        transition: border-color .2s;
    }
    .parentesco-input:focus { outline: none; border-color: var(--primary); }
</style>

<div class="page-header">
    <div>
        <h1>Historia Clínica Nutricional</h1>
        <p>Completá tu ficha clínica — solo vos podés ver y editar esta información</p>
    </div>
    <a href="/Prototipo-System/paciente/perfil.php" class="btn btn-secondary">← Volver al perfil</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert">
        <?php foreach ($errors as $er): ?><p>⚠ <?= h($er) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<form id="form-ficha-clinica" method="POST" action="">
<div class="card">

    <!-- ── 1. DATOS DE IDENTIFICACIÓN ── -->
    <div class="section-title"> Datos de Identificación</div>
    <div class="form-row">
        <div class="form-group">
            <label for="fecha_nacimiento">Fecha de nacimiento</label>
            <input id="fecha_nacimiento" name="fecha_nacimiento" type="date"
                value="<?= h($ficha['fecha_nacimiento'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="telefono">Teléfono / Celular</label>
            <input id="telefono" name="telefono" type="tel"
                placeholder="Ej: +54 9 11 1234-5678"
                value="<?= h($ficha['telefono'] ?? '') ?>">
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label for="escolaridad">Escolaridad</label>
            <select id="escolaridad" name="escolaridad">
                <option value="">— Sin especificar —</option>
                <?php foreach (['Sin estudios','Primaria incompleta','Primaria completa','Secundaria incompleta','Secundaria completa','Terciario / Técnico','Universitario incompleto','Universitario completo','Posgrado'] as $op): ?>
                    <option value="<?= h($op) ?>" <?= ($ficha['escolaridad'] ?? '') === $op ? 'selected' : '' ?>>
                        <?= h($op) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="ocupacion">Ocupación</label>
            <input id="ocupacion" name="ocupacion" type="text"
                placeholder="Ej: Docente, Empleado, Ama de casa..."
                value="<?= h($ficha['ocupacion'] ?? '') ?>">
        </div>
    </div>
    <div class="form-group" style="max-width:340px;">
        <label for="estado_civil">Estado civil</label>
        <select id="estado_civil" name="estado_civil">
            <option value="">— Sin especificar —</option>
            <?php foreach (['Soltero/a','Casado/a','Unión libre','Separado/a','Divorciado/a','Viudo/a'] as $op): ?>
                <option value="<?= h($op) ?>" <?= ($ficha['estado_civil'] ?? '') === $op ? 'selected' : '' ?>>
                    <?= h($op) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <hr class="section-sep">

    <!-- ── 2. ANTECEDENTES HEREDOFAMILIARES ── -->
    <div class="section-title"> Antecedentes Heredofamiliares</div>
    <p style="color:var(--text-muted);font-size:.85rem;margin-bottom:1rem;">
        Para cada enfermedad, indicá si algún familiar la padece (Sí/No) y el parentesco si aplica.
    </p>
    <div class="table-wrap">
        <table class="af-table">
            <thead>
                <tr>
                    <th style="width:30%">Enfermedad</th>
                    <th style="width:25%">¿Familiar con esta condición?</th>
                    <th>Parentesco (si aplica)</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($enfermedades as $enf): ?>
                <?php
                    $eid     = (int)$enf['id'];
                    $tiene   = $afGuardados[$eid]['tiene']      ?? 'no';
                    $paresco = $afGuardados[$eid]['parentesco'] ?? '';
                ?>
                <tr>
                    <td><strong><?= h($enf['nombre']) ?></strong></td>
                    <td>
                        <div class="radio-group">
                            <label>
                                <input type="radio"
                                    name="af_tiene[<?= $eid ?>]"
                                    value="si"
                                    <?= $tiene === 'si' ? 'checked' : '' ?>
                                    onchange="toggleParentesco(<?= $eid ?>)">
                                Sí
                            </label>
                            <label>
                                <input type="radio"
                                    name="af_tiene[<?= $eid ?>]"
                                    value="no"
                                    <?= $tiene !== 'si' ? 'checked' : '' ?>
                                    onchange="toggleParentesco(<?= $eid ?>)">
                                No
                            </label>
                        </div>
                    </td>
                    <td>
                        <input
                            type="text"
                            class="parentesco-input"
                            id="par_<?= $eid ?>"
                            name="af_parentesco[<?= $eid ?>]"
                            placeholder="Ej: Madre, Padre, Abuelo..."
                            value="<?= h($paresco) ?>"
                            <?= $tiene !== 'si' ? 'disabled style="opacity:.4"' : '' ?>
                        >
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <hr class="section-sep">

    <!-- ── 3. ANTECEDENTES PERSONALES ── -->
    <div class="section-title"> Antecedentes Personales</div>
    <p style="color:var(--text-muted);font-size:.85rem;margin-bottom:1rem;">
        Marcá las enfermedades que vos padecés actualmente o has padecido.
    </p>
    <div class="check-grid" id="grid-ap">
        <?php foreach ($enfermedades as $enf): ?>
            <?php $eid = (int)$enf['id']; $checked = in_array($eid, $apGuardados); ?>
            <label class="check-item <?= $checked ? 'checked' : '' ?>">
                <input type="checkbox"
                    name="ap_enf[]"
                    value="<?= $eid ?>"
                    <?= $checked ? 'checked' : '' ?>
                    onchange="this.closest('.check-item').classList.toggle('checked',this.checked)">
                <?= h($enf['nombre']) ?>
            </label>
        <?php endforeach; ?>
    </div>

    <hr class="section-sep">

    <!-- ── 4. SÍNTOMAS DEL ÚLTIMO MES ── -->
    <div class="section-title"> Síntomas del Último Mes</div>
    <p style="color:var(--text-muted);font-size:.85rem;margin-bottom:1rem;">
        Marcá los síntomas que has presentado en el último mes.
    </p>
    <div class="check-grid" id="grid-sint">
        <?php foreach ($sintomas as $sint): ?>
            <?php $sid = (int)$sint['id']; $checked = in_array($sid, $sintGuardados); ?>
            <label class="check-item <?= $checked ? 'checked' : '' ?>">
                <input type="checkbox"
                    name="sint_ids[]"
                    value="<?= $sid ?>"
                    <?= $checked ? 'checked' : '' ?>
                    onchange="this.closest('.check-item').classList.toggle('checked',this.checked)">
                <?= h($sint['nombre']) ?>
            </label>
        <?php endforeach; ?>
    </div>

    <hr class="section-sep">

    <!-- ── 5. OBSERVACIONES ── -->
    <div class="section-title"> Observaciones adicionales</div>
    <div class="form-group">
        <label for="observaciones">Información adicional que quieras indicarle al nutricionista</label>
        <textarea id="observaciones" name="observaciones" rows="4"
            style="width:100%;background:var(--surface2);border:1px solid var(--border);border-radius:8px;color:var(--text);padding:.65rem .9rem;font-family:inherit;font-size:.93rem;resize:vertical;"
            placeholder="Alergias, intolerancias, medicamentos, cirugías previas..."><?= h($ficha['observaciones'] ?? '') ?></textarea>
    </div>

    <div style="margin-top:1.5rem;display:flex;gap:.75rem;align-items:center;">
        <button id="btn-guardar-ficha" class="btn btn-primary" type="submit"> Guardar ficha clínica</button>
        <a href="/Prototipo-System/paciente/compartir_ficha.php" class="btn btn-secondary"> Compartir con nutricionista</a>
    </div>
</div>
</form>

<script>
function toggleParentesco(eid) {
    const radios   = document.querySelectorAll(`input[name="af_tiene[${eid}]"]`);
    const input    = document.getElementById(`par_${eid}`);
    const esSi     = [...radios].find(r => r.checked)?.value === 'si';
    input.disabled = !esSi;
    input.style.opacity = esSi ? '1' : '.4';
    if (!esSi) input.value = '';
}
</script>

<?php renderFooter(); ?>
