<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'recepcionista') {
    header("Location: /recepcion/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PROFIT GYM - Recepción</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        body { background: #050505; }
        .recep-wrapper { max-width: 900px; margin: 0 auto; padding: 24px; }
        .recep-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 20px 0; margin-bottom: 24px;
            border-bottom: 1px solid var(--border-color);
        }
        .recep-logo { font-size: 1.3rem; font-weight: 800; letter-spacing: 2px; }
        .recep-logo .highlight { color: var(--primary); }
        .recep-user {
            display: flex; align-items: center; gap: 12px;
        }
        .recep-avatar {
            width: 36px; height: 36px; border-radius: 10px;
            background: rgba(210,255,31,0.15); display: flex; align-items: center;
            justify-content: center; color: var(--primary); font-weight: 700; font-size: 0.8rem;
        }
        .recep-section { margin-bottom: 28px; }
        .recep-section-title {
            font-size: 1rem; font-weight: 600; margin-bottom: 16px;
            display: flex; align-items: center; gap: 8px;
        }
    </style>
</head>
<body>
    <div class="recep-wrapper">
        <div class="recep-header">
            <div class="recep-logo">PRO<span class="highlight">FIT</span></div>
            <div class="recep-user">
                <div>
                    <div style="font-size: 0.9rem; font-weight: 500;"><?= e($_SESSION['usuario_nombre']) ?></div>
                    <div style="font-size: 0.75rem; color: var(--text-muted);">Recepción</div>
                </div>
                <div class="recep-avatar"><?= strtoupper(substr($_SESSION['usuario_nombre'], 0, 2)) ?></div>
                <a href="/recepcion/cambiar-password.php" style="color: var(--text-muted); text-decoration: none; font-size: 1.2rem;" title="Cambiar contraseña">
                    <i class="ti ti-lock"></i>
                </a>
                <a href="/recepcion/logout.php" style="color: var(--text-muted); text-decoration: none; font-size: 1.2rem;" title="Salir">
                    <i class="ti ti-logout"></i>
                </a>
            </div>
        </div>
