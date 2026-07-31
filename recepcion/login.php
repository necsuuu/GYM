<?php
require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['usuario_id']) && $_SESSION['rol'] === 'recepcionista') {
    header("Location: /recepcion/");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken();

    $usuario = sanitizar($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($usuario) || empty($password)) {
        $error = 'Completa todos los campos.';
    } elseif (!checkRateLimit("login_recep_$usuario", 5, 300)) {
        $error = 'Demasiados intentos. Esperá 5 minutos.';
    } else {
        $db = db();
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE usuario = :usuario AND activo = 1 AND rol = 'recepcionista'");
        $stmt->execute(['usuario' => $usuario]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            resetRateLimit("login_recep_$usuario");
            session_regenerate_id(true);

            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['usuario_nombre'] = $user['nombre'] . ' ' . $user['apellido'];
            $_SESSION['rol'] = $user['rol'];
            header("Location: /recepcion/");
            exit;
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PROFIT GYM - Recepción Login</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-bg"></div>
        <div class="auth-card animate-fade-in">
            <div class="auth-logo">PRO<span class="highlight">FIT</span></div>
            <p class="auth-subtitle">RECEPCIÓN</p>

            <?php if ($error): ?>
                <div style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); border-radius: 10px; padding: 12px; margin-bottom: 20px; color: #EF4444; font-size: 0.9rem; text-align: center;">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <?= csrfField() ?>
                <div class="form-group">
                    <label for="usuario">USUARIO</label>
                    <input type="text" id="usuario" name="usuario" class="form-control" placeholder="Tu usuario" required>
                </div>
                <div class="form-group">
                    <label for="password">CONTRASEÑA</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Tu contraseña" required>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top: 8px;">INGRESAR</button>
            </form>

            <div style="text-align: center; margin-top: 24px;">
                <a href="/includes/login.php" style="color: var(--text-muted); font-size: 0.85rem; text-decoration: none;">Entrar como admin</a>
            </div>
        </div>
    </div>
</body>
</html>
