<?php
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || getRol() !== 'dueño') {
    redirect('/includes/login.php');
}

$nombre_usuario = $_SESSION['usuario_nombre'];
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PROFIT GYM - Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
</head>
<body>
    <div class="admin-wrapper">
        <!-- Hamburger (mobile) -->
        <button class="sidebar-toggle" onclick="toggleSidebar()">
            <i class="ti ti-menu-2"></i>
        </button>

        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-logo">PRO<span class="highlight">FIT</span></div>

            <nav class="sidebar-nav">
                <a href="/admin/dashboard.php" class="nav-item <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="ti ti-layout-dashboard"></i>
                    Dashboard
                </a>
                <a href="/admin/socios.php" class="nav-item <?= $currentPage === 'socios.php' ? 'active' : '' ?>">
                    <i class="ti ti-users"></i>
                    Socios
                </a>
                <a href="/admin/pagos.php" class="nav-item <?= $currentPage === 'pagos.php' ? 'active' : '' ?>">
                    <i class="ti ti-currency-dollar"></i>
                    Pagos
                </a>
                <a href="/admin/asistencias.php" class="nav-item <?= $currentPage === 'asistencias.php' ? 'active' : '' ?>">
                    <i class="ti ti-calendar-check"></i>
                    Asistencias
                </a>
                <a href="/admin/auditoria.php" class="nav-item <?= $currentPage === 'auditoria.php' ? 'active' : '' ?>">
                    <i class="ti ti-file-text"></i>
                    Auditoría
                </a>
                <a href="/admin/cambiar-password.php" class="nav-item <?= $currentPage === 'cambiar-password.php' ? 'active' : '' ?>">
                    <i class="ti ti-lock"></i>
                    Cambiar contraseña
                </a>
            </nav>

            <!-- Usuario actual -->
            <div style="padding: 16px 12px; border-top: 1px solid var(--border-color); margin-top: auto;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(210,255,31,0.15); display: flex; align-items: center; justify-content: center; color: var(--primary); font-weight: 700; font-size: 0.9rem;">
                        <?= strtoupper(substr($nombre_usuario, 0, 2)) ?>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="font-size: 0.9rem; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= e($nombre_usuario) ?></div>
                        <div style="font-size: 0.75rem; color: var(--text-muted);">Admin</div>
                    </div>
                    <a href="/api/logout.php" style="color: var(--text-muted); text-decoration: none; font-size: 1.2rem;" title="Cerrar sesión">
                        <i class="ti ti-logout"></i>
                    </a>
                </div>
            </div>
        </aside>

        <!-- Overlay mobile -->
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

        <!-- Main content -->
        <main class="main-content">

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('active');
    document.body.classList.toggle('sidebar-open');
}
</script>
