<?php
/**
 * auth/login.php
 * Página de inicio de sesión para todos los roles.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';

// Si ya tiene sesión, redirigir según rol
if (isLoggedIn()) {
    $destinos = [
        'admin'          => '/Prototipo-System/admin/pacientes.php',
        'nutricionista'  => '/Prototipo-System/nutricionista/perfil.php',
        'paciente'       => '/Prototipo-System/paciente/perfil.php',
    ];
    redirect($destinos[getRol()] ?? '/Prototipo-System/');
}

$error   = '';
$success = '';

// Mensajes de query string
if (isset($_GET['error'])) {
    $msgs = [
        'sesion' => 'Debés iniciar sesión para acceder a esa página.',
        'acceso' => 'No tenés permiso para acceder a esa sección.',
    ];
    $error = $msgs[$_GET['error']] ?? 'Error desconocido.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeStr($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Completá usuario y contraseña.';
    } else {
        $result = loginUsuario($username, $password);
        if ($result['ok']) {
            $destinos = [
                'admin'          => '/Prototipo-System/admin/pacientes.php',
                'nutricionista'  => '/Prototipo-System/nutricionista/perfil.php',
                'paciente'       => '/Prototipo-System/paciente/perfil.php',
            ];
            redirect($destinos[getRol()] ?? '/Prototipo-System/');
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — NutriSys UNVES</title>
    <meta name="description" content="Accede al sistema de gestión nutricional NutriSys UNVES">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary:    #2f9f77;
            --accent:     #65cfa7;
            --bg:         #0d1117;
            --surface:    #161b22;
            --surface2:   #21262d;
            --border:     #30363d;
            --text:       #e6edf3;
            --text-muted: #8b949e;
            --danger:     #e74c3c;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-image:
                radial-gradient(ellipse at 20% 30%, rgba(47,159,119,.12) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 70%, rgba(101,207,167,.08) 0%, transparent 60%);
        }
        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 1rem;
        }
        .logo {
            text-align: center;
            margin-bottom: 2rem;
        }
        .logo h1 {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -1px;
        }
        .logo h1 span { color: var(--accent); }
        .logo p {
            color: var(--text-muted);
            font-size: .875rem;
            margin-top: .3rem;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 2rem;
            box-shadow: 0 8px 40px rgba(0,0,0,.5);
        }
        .card h2 {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }
        .form-group { margin-bottom: 1.1rem; }
        .form-group label {
            display: block;
            font-size: .82rem;
            font-weight: 500;
            color: var(--text-muted);
            margin-bottom: .4rem;
        }
        .form-group input {
            width: 100%;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text);
            padding: .7rem 1rem;
            font-family: inherit;
            font-size: .95rem;
            transition: border-color .2s, box-shadow .2s;
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(47,159,119,.2);
        }
        .btn-login {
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
        .btn-login:hover { background: #27875f; transform: translateY(-1px); }
        .alert-error {
            background: rgba(231,76,60,.15);
            border: 1px solid var(--danger);
            color: #f1948a;
            padding: .75rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: .88rem;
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
        .links a:hover { text-decoration: underline; }
        .divider {
            border: none;
            border-top: 1px solid var(--border);
            margin: 1.25rem 0;
        }
    </style>
</head>
<body>
<div class="login-container">
    <div class="logo">
        <h1>Nutri<span>Sys</span></h1>
        <p>Universidad Politécnica UNVES</p>
    </div>

    <div class="card">
        <h2>Iniciar sesión</h2>

        <?php if ($error): ?>
            <div class="alert-error" role="alert"><?= h($error) ?></div>
        <?php endif; ?>

        <form id="form-login" method="POST" action="">
            <div class="form-group">
                <label for="username">Usuario</label>
                <input
                    id="username"
                    name="username"
                    type="text"
                    autocomplete="username"
                    placeholder="Tu nombre de usuario"
                    value="<?= h($_POST['username'] ?? '') ?>"
                    required
                >
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    placeholder="••••••••"
                    required
                >
            </div>
            <button id="btn-login" class="btn-login" type="submit">Entrar al sistema</button>
        </form>

        <hr class="divider">
        <div class="links">
            ¿No tenés cuenta? Registrate como:
            <a href="/Prototipo-System/auth/registro.php?tipo=nutricionista">Nutricionista</a>
            &nbsp;·&nbsp;
            <a href="/Prototipo-System/auth/registro.php?tipo=paciente">Paciente</a>
        </div>
    </div>
</div>
</body>
</html>
