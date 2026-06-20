<?php
/**
 * includes/layout.php
 * Header y footer HTML reutilizables con estilo consistente.
 */

function renderHeader(string $titulo = 'NutriSys UNVES', string $activePage = ''): void
{
    $rol = $_SESSION['rol'] ?? '';
    ?>
    <!DOCTYPE html>
    <html lang="es">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= h($titulo) ?> — NutriSys UNVES</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <style>
            :root {
                --primary: #2f9f77;
                --primary-dk: #1e7a5a;
                --accent: #65cfa7;
                --bg: #0d1117;
                --surface: #161b22;
                --surface2: #21262d;
                --border: #30363d;
                --text: #e6edf3;
                --text-muted: #8b949e;
                --danger: #e74c3c;
                --warning: #f39c12;
                --radius: 10px;
                --shadow: 0 4px 24px rgba(0, 0, 0, .4);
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
                flex-direction: column;
            }

            /* ── NAVBAR ── */
            nav {
                background: var(--surface);
                border-bottom: 1px solid var(--border);
                padding: 0 2rem;
                display: flex;
                align-items: center;
                justify-content: space-between;
                height: 64px;
                position: sticky;
                top: 0;
                z-index: 100;
                backdrop-filter: blur(8px);
            }

            .nav-brand {
                font-size: 1.25rem;
                font-weight: 700;
                color: var(--primary);
                text-decoration: none;
                letter-spacing: -.3px;
            }

            .nav-brand span {
                color: var(--accent);
            }

            .nav-links {
                display: flex;
                align-items: center;
                gap: .5rem;
            }

            .nav-links a {
                color: var(--text-muted);
                text-decoration: none;
                padding: .45rem .85rem;
                border-radius: 6px;
                font-size: .9rem;
                font-weight: 500;
                transition: background .2s, color .2s;
            }

            .nav-links a:hover,
            .nav-links a.active {
                background: var(--primary);
                color: #fff;
            }

            .nav-badge {
                font-size: .72rem;
                background: var(--primary);
                color: #fff;
                padding: 2px 7px;
                border-radius: 20px;
                margin-left: .4rem;
                font-weight: 600;
                text-transform: uppercase;
            }

            /* ── MAIN ── */
            main {
                flex: 1;
                padding: 2rem;
                max-width: 1100px;
                width: 100%;
                margin: 0 auto;
            }

            /* ── CARDS ── */
            .card {
                background: var(--surface);
                border: 1px solid var(--border);
                border-radius: var(--radius);
                padding: 1.75rem;
                box-shadow: var(--shadow);
            }

            .card-title {
                font-size: 1.15rem;
                font-weight: 600;
                margin-bottom: 1.25rem;
                color: var(--accent);
            }

            /* ── FORMS ── */
            .form-group {
                margin-bottom: 1rem;
            }

            .form-group label {
                display: block;
                font-size: .85rem;
                font-weight: 500;
                margin-bottom: .4rem;
                color: var(--text-muted);
            }

            .form-group input,
            .form-group select,
            .form-group textarea {
                width: 100%;
                background: var(--surface2);
                border: 1px solid var(--border);
                border-radius: 7px;
                color: var(--text);
                padding: .6rem .9rem;
                font-family: inherit;
                font-size: .95rem;
                transition: border-color .2s, box-shadow .2s;
            }

            .form-group input:focus,
            .form-group select:focus,
            .form-group textarea:focus {
                outline: none;
                border-color: var(--primary);
                box-shadow: 0 0 0 3px rgba(47, 159, 119, .2);
            }

            .form-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
            }

            /* ── BUTTONS ── */
            .btn {
                display: inline-flex;
                align-items: center;
                gap: .4rem;
                padding: .6rem 1.3rem;
                border-radius: 7px;
                font-family: inherit;
                font-size: .9rem;
                font-weight: 600;
                cursor: pointer;
                border: none;
                transition: opacity .2s, transform .15s;
                text-decoration: none;
            }

            .btn:hover {
                opacity: .88;
                transform: translateY(-1px);
            }

            .btn:active {
                transform: translateY(0);
            }

            .btn-primary {
                background: var(--primary);
                color: #fff;
            }

            .btn-danger {
                background: var(--danger);
                color: #fff;
            }

            .btn-secondary {
                background: var(--surface2);
                color: var(--text);
                border: 1px solid var(--border);
            }

            .btn-sm {
                padding: .35rem .8rem;
                font-size: .82rem;
            }

            /* ── TABLE ── */
            .table-wrap {
                overflow-x: auto;
                border-radius: var(--radius);
            }

            table {
                width: 100%;
                border-collapse: collapse;
            }

            thead th {
                background: var(--surface2);
                padding: .7rem 1rem;
                text-align: left;
                font-size: .8rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: .05em;
                color: var(--text-muted);
                border-bottom: 1px solid var(--border);
            }

            tbody tr {
                border-bottom: 1px solid var(--border);
                transition: background .15s;
            }

            tbody tr:hover {
                background: var(--surface2);
            }

            tbody td {
                padding: .75rem 1rem;
                font-size: .9rem;
            }

            /* ── ALERTS ── */
            .alert {
                padding: .85rem 1.1rem;
                border-radius: 8px;
                margin-bottom: 1.25rem;
                font-size: .9rem;
                font-weight: 500;
            }

            .alert-success {
                background: rgba(47, 159, 119, .18);
                border: 1px solid var(--primary);
                color: var(--accent);
            }

            .alert-error {
                background: rgba(231, 76, 60, .15);
                border: 1px solid var(--danger);
                color: #f1948a;
            }

            .alert-warning {
                background: rgba(243, 156, 18, .12);
                border: 1px solid var(--warning);
                color: #f8c471;
            }

            /* ── PAGE HEADER ── */
            .page-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 1.75rem;
            }

            .page-header h1 {
                font-size: 1.6rem;
                font-weight: 700;
            }

            .page-header p {
                color: var(--text-muted);
                font-size: .9rem;
                margin-top: .2rem;
            }

            /* ── FOOTER ── */
            footer {
                text-align: center;
                padding: 1.25rem;
                font-size: .82rem;
                color: var(--text-muted);
                border-top: 1px solid var(--border);
            }
        </style>
    </head>

    <body>
        <nav>
            <a class="nav-brand" href="/Prototipo-System/">Nutri<span>Sys</span></a>
            <div class="nav-links">
                <?php if ($rol === 'admin'): ?>
                    <a href="/Prototipo-System/admin/pacientes.php"
                        class="<?= $activePage === 'pacientes' ? 'active' : '' ?>">Pacientes</a>
                    <a href="/Prototipo-System/admin/nutricionistas.php"
                        class="<?= $activePage === 'nutricionistas' ? 'active' : '' ?>">Nutricionistas</a>
                <?php elseif ($rol === 'nutricionista'): ?>
                    <a href="/Prototipo-System/nutricionista/perfil.php"
                        class="<?= $activePage === 'perfil' ? 'active' : '' ?>">Mi Perfil</a>
                    <a href="/Prototipo-System/nutricionista/pacientes_ficha.php"
                        class="<?= $activePage === 'fichas' ? 'active' : '' ?>"> Fichas</a>
                <?php elseif ($rol === 'paciente'): ?>
                    <a href="/Prototipo-System/paciente/perfil.php" class="<?= $activePage === 'perfil' ? 'active' : '' ?>">Mi
                        Perfil</a>
                    <a href="/Prototipo-System/paciente/ficha_clinica.php"
                        class="<?= $activePage === 'ficha' ? 'active' : '' ?>"> Mi Ficha</a>
                <?php endif; ?>
                <?php if (!empty($rol)): ?>
                    <span class="nav-badge"><?= h($rol) ?></span>
                    <a href="/Prototipo-System/auth/logout.php">Salir</a>
                <?php else: ?>
                    <a href="/Prototipo-System/auth/login.php">Iniciar sesión</a>
                <?php endif; ?>
            </div>
        </nav>
        <main>
            <?php showFlash(); ?>
            <?php
}

function renderFooter(): void
{
    ?>
        </main>
        <footer>
            &copy; <?= date('Y') ?> NutriSys UNVES — Sistema de Gestión Nutricional
        </footer>
    </body>

    </html>
    <?php
}
