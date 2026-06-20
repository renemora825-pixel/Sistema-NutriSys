<?php
/**
 * auth/registro.php
 * Registro público de Nutricionistas y Pacientes.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Si ya tiene sesión, redirigir
if (isLoggedIn()) {
    redirect('/Prototipo-System/auth/login.php');
}

$tipo = in_array($_GET['tipo'] ?? '', ['nutricionista', 'paciente'])
    ? $_GET['tipo']
    : 'paciente';

$errors = [];
$success = '';

// ─── Catálogos ───────────────────────────────────────────────────────────────
$especialidades = ($tipo === 'nutricionista') ? getEspecialidades() : [];
$sexos = ($tipo === 'paciente') ? getSexos() : [];

// ─── POST ─────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeStr($_POST['username'] ?? '');
    $nombre = sanitizeStr($_POST['nombre'] ?? '');
    $email = sanitizeEmail($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    // Validaciones comunes
    if ($username === '')
        $errors[] = 'El nombre de usuario es requerido.';
    if (strlen($username) < 4)
        $errors[] = 'El usuario debe tener al menos 4 caracteres.';
    if ($nombre === '')
        $errors[] = 'El nombre completo es requerido.';
    if ($email === null)
        $errors[] = 'El email no es válido.';
    if (strlen($password) < 6)
        $errors[] = 'La contraseña debe tener al menos 6 caracteres.';
    if ($password !== $password2)
        $errors[] = 'Las contraseñas no coinciden.';

    // Validaciones específicas por tipo
    $especialidadId = null;
    $sexoId = null;
    $edad = null;
    $matricula = null;

    if ($tipo === 'nutricionista') {
        $especialidadId = sanitizeInt($_POST['especialidad_id'] ?? '');
        $matricula = sanitizeStr($_POST['matricula'] ?? '');
        if ($especialidadId === null)
            $errors[] = 'Seleccioná una especialidad.';
        if ($matricula === '')
            $errors[] = 'El número de matrícula es requerido.';
    } else {
        $sexoId = sanitizeInt($_POST['sexo_id'] ?? '');
        $edad = sanitizeInt($_POST['edad'] ?? '');
        if ($sexoId === null)
            $errors[] = 'Seleccioná un sexo.';
        if ($edad === null || $edad < 1 || $edad > 120)
            $errors[] = 'La edad no es válida.';
    }

    if (empty($errors)) {
        $pdo = getDB();

        // Verificar username único
        $check = $pdo->prepare('SELECT id FROM usuario WHERE username = :u LIMIT 1');
        $check->execute([':u' => $username]);
        if ($check->fetch()) {
            $errors[] = 'Ese nombre de usuario ya está en uso.';
        }

        // Verificar email único
        $checkE = $pdo->prepare('SELECT id FROM usuario WHERE email = :e LIMIT 1');
        $checkE->execute([':e' => $email]);
        if ($checkE->fetch()) {
            $errors[] = 'Ese email ya está registrado.';
        }
    }

    if (empty($errors)) {
        $pdo = getDB();
        $pdo->beginTransaction();

        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);

            // 1. Insertar usuario
            $stmtU = $pdo->prepare('
                INSERT INTO usuario (username, nombre, email, password_hash)
                VALUES (:username, :nombre, :email, :hash)
            ');
            $stmtU->execute([
                ':username' => $username,
                ':nombre' => $nombre,
                ':email' => $email,
                ':hash' => $hash,
            ]);
            $userId = (int) $pdo->lastInsertId();

            // 2. Obtener rol_id
            $rolId = getRolIdByNombre($tipo);
            if (!$rolId)
                throw new RuntimeException("Rol '$tipo' no existe en la BD.");

            // 3. Asignar rol
            $stmtR = $pdo->prepare('INSERT INTO usuario_rol (usuario_id, rol_id) VALUES (:u, :r)');
            $stmtR->execute([':u' => $userId, ':r' => $rolId]);

            // 4. Crear ficha según tipo
            if ($tipo === 'nutricionista') {
                $stmtN = $pdo->prepare('
                    INSERT INTO nutricionista (usuario_id, especialidad_id, matricula)
                    VALUES (:uid, :esp, :mat)
                ');
                $stmtN->execute([
                    ':uid' => $userId,
                    ':esp' => $especialidadId,
                    ':mat' => $matricula,
                ]);
            } else {
                $stmtP = $pdo->prepare('
                    INSERT INTO paciente (usuario_id, edad, sexo_id)
                    VALUES (:uid, :edad, :sexo)
                ');
                $stmtP->execute([
                    ':uid' => $userId,
                    ':edad' => $edad,
                    ':sexo' => $sexoId,
                ]);
            }

            $pdo->commit();
            setFlash('success', '¡Registro exitoso! Iniciá sesión con tus datos.');
            redirect('/Prototipo-System/auth/login.php');

        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Registro error: ' . $e->getMessage());
            $errors[] = 'Ocurrió un error al registrarse. Intentá de nuevo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro <?= $tipo === 'nutricionista' ? 'Nutricionista' : 'Paciente' ?> — NutriSys UNVES</title>
    <meta name="description" content="Creá tu cuenta en NutriSys UNVES como <?= h($tipo) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2f9f77;
            --accent: #65cfa7;
            --bg: #0d1117;
            --surface: #161b22;
            --surface2: #21262d;
            --border: #30363d;
            --text: #e6edf3;
            --text-muted: #8b949e;
            --danger: #e74c3c;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 2rem 1rem;
            background-image:
                radial-gradient(ellipse at 20% 20%, rgba(47, 159, 119, .1) 0%, transparent 55%),
                radial-gradient(ellipse at 80% 80%, rgba(101, 207, 167, .07) 0%, transparent 55%);
        }

        .registro-wrap {
            width: 100%;
            max-width: 520px;
        }

        .logo {
            text-align: center;
            margin-bottom: 1.75rem;
        }

        .logo a {
            font-size: 1.9rem;
            font-weight: 800;
            color: var(--primary);
            text-decoration: none;
            letter-spacing: -1px;
        }

        .logo a span {
            color: var(--accent);
        }

        .logo p {
            color: var(--text-muted);
            font-size: .85rem;
            margin-top: .25rem;
        }

        .tabs {
            display: flex;
            border: 1px solid var(--border);
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .tabs a {
            flex: 1;
            text-align: center;
            padding: .65rem;
            font-size: .875rem;
            font-weight: 600;
            text-decoration: none;
            color: var(--text-muted);
            background: var(--surface2);
            transition: background .2s, color .2s;
        }

        .tabs a.active {
            background: var(--primary);
            color: #fff;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 2rem;
            box-shadow: 0 8px 40px rgba(0, 0, 0, .45);
        }

        .card h2 {
            font-size: 1.15rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            font-size: .82rem;
            font-weight: 500;
            color: var(--text-muted);
            margin-bottom: .35rem;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text);
            padding: .65rem .95rem;
            font-family: inherit;
            font-size: .93rem;
            transition: border-color .2s, box-shadow .2s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(47, 159, 119, .2);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .btn-register {
            width: 100%;
            padding: .8rem;
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: .5rem;
            transition: background .2s, transform .15s;
        }

        .btn-register:hover {
            background: #27875f;
            transform: translateY(-1px);
        }

        .errors {
            background: rgba(231, 76, 60, .12);
            border: 1px solid var(--danger);
            border-radius: 8px;
            padding: .85rem 1rem;
            margin-bottom: 1rem;
        }

        .errors p {
            font-size: .88rem;
            color: #f1948a;
        }

        .errors p+p {
            margin-top: .3rem;
        }

        .section-label {
            font-size: .78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--text-muted);
            margin: 1.25rem 0 .85rem;
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        .section-label::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        .links {
            margin-top: 1.25rem;
            text-align: center;
            font-size: .875rem;
            color: var(--text-muted);
        }

        .links a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
        }

        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="registro-wrap">
        <div class="logo">
            <a href="/Prototipo-System/">Nutri<span>Sys</span></a>
            <p>Universidad Politécnica UNVES</p>
        </div>

        <div class="tabs">
            <a href="?tipo=paciente" class="<?= $tipo === 'paciente' ? 'active' : '' ?>"> Paciente</a>
            <a href="?tipo=nutricionista" class="<?= $tipo === 'nutricionista' ? 'active' : '' ?>"> Nutricionista</a>
        </div>

        <div class="card">
            <h2>Crear cuenta — <?= $tipo === 'nutricionista' ? 'Nutricionista' : 'Paciente' ?></h2>

            <?php if (!empty($errors)): ?>
                <div class="errors" role="alert">
                    <?php foreach ($errors as $err): ?>
                        <p>⚠ <?= h($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form id="form-registro" method="POST" action="">
                <p class="section-label">Datos de acceso</p>

                <div class="form-group">
                    <label for="username">Nombre de usuario</label>
                    <input id="username" name="username" type="text" autocomplete="username" placeholder="Ej: jperez"
                        required minlength="4" value="<?= h($_POST['username'] ?? '') ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input id="password" name="password" type="password" autocomplete="new-password"
                            placeholder="Mín. 6 caracteres" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="password2">Repetir contraseña</label>
                        <input id="password2" name="password2" type="password" autocomplete="new-password"
                            placeholder="Repetí tu contraseña" required>
                    </div>
                </div>

                <p class="section-label">Datos personales</p>

                <div class="form-group">
                    <label for="nombre">Nombre completo</label>
                    <input id="nombre" name="nombre" type="text" autocomplete="name" placeholder="Tu nombre y apellido"
                        required value="<?= h($_POST['nombre'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="email" placeholder="correo@ejemplo.com"
                        required value="<?= h($_POST['email'] ?? '') ?>">
                </div>

                <?php if ($tipo === 'nutricionista'): ?>
                    <p class="section-label">Datos profesionales</p>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="especialidad_id">Especialidad</label>
                            <select id="especialidad_id" name="especialidad_id" required>
                                <option value="">— Seleccioná —</option>
                                <?php foreach ($especialidades as $esp): ?>
                                    <option value="<?= (int) $esp['id'] ?>" <?= ((int) ($_POST['especialidad_id'] ?? 0) === (int) $esp['id']) ? 'selected' : '' ?>>
                                        <?= h($esp['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="matricula">N° de matrícula</label>
                            <input id="matricula" name="matricula" type="text" placeholder="Ej: MAT-0001" required
                                value="<?= h($_POST['matricula'] ?? '') ?>">
                        </div>
                    </div>

                <?php else: ?>
                    <p class="section-label">Datos del paciente</p>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edad">Edad</label>
                            <input id="edad" name="edad" type="number" min="1" max="120" placeholder="Años" required
                                value="<?= h($_POST['edad'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="sexo_id">Sexo</label>
                            <select id="sexo_id" name="sexo_id" required>
                                <option value="">— Seleccioná —</option>
                                <?php foreach ($sexos as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>" <?= ((int) ($_POST['sexo_id'] ?? 0) === (int) $s['id']) ? 'selected' : '' ?>>
                                        <?= h($s['descripcion']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                <?php endif; ?>

                <button id="btn-registro" class="btn-register" type="submit">
                    Crear cuenta
                </button>
            </form>

            <div class="links">
                ¿Ya tenés cuenta? <a href="/Prototipo-System/auth/login.php">Iniciá sesión</a>
            </div>
        </div>
    </div>
</body>

</html>