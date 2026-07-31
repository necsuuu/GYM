<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout_header.php';

$db = db();
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken();

    $actual = $_POST['password_actual'] ?? '';
    $nueva = $_POST['password_nueva'] ?? '';
    $confirmar = $_POST['password_confirmar'] ?? '';

    if (empty($actual) || empty($nueva) || empty($confirmar)) {
        $mensaje = 'Completá todos los campos.';
        $tipo_mensaje = 'error';
    } elseif ($nueva !== $confirmar) {
        $mensaje = 'Las contraseñas nuevas no coinciden.';
        $tipo_mensaje = 'error';
    } elseif (strlen($nueva) < 6) {
        $mensaje = 'La contraseña debe tener al menos 6 caracteres.';
        $tipo_mensaje = 'error';
    } else {
        $stmt = $db->prepare("SELECT password FROM usuarios WHERE id = :id");
        $stmt->execute(['id' => $_SESSION['usuario_id']]);
        $user = $stmt->fetch();

        if ($user && password_verify($actual, $user['password'])) {
            $hash = password_hash($nueva, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE usuarios SET password = :pwd WHERE id = :id");
            $stmt->execute(['pwd' => $hash, 'id' => $_SESSION['usuario_id']]);
            $mensaje = 'Contraseña actualizada.';
            $tipo_mensaje = 'success';
            logAccion('cambiar_password', 'usuarios', $_SESSION['usuario_id']);
        } else {
            $mensaje = 'La contraseña actual es incorrecta.';
            $tipo_mensaje = 'error';
        }
    }
}
?>

<?php if ($mensaje): ?>
    <div style="background: <?= $tipo_mensaje === 'success' ? 'rgba(34,197,94,0.1)' : 'rgba(239,68,68,0.1)' ?>; border: 1px solid <?= $tipo_mensaje === 'success' ? 'rgba(34,197,94,0.3)' : 'rgba(239,68,68,0.3)' ?>; border-radius: 12px; padding: 14px 20px; margin-bottom: 20px; color: <?= $tipo_mensaje === 'success' ? 'var(--success)' : 'var(--danger)' ?>; font-size: 0.9rem;">
        <?= e($mensaje) ?>
    </div>
<?php endif; ?>

<div class="recep-section">
    <div class="recep-section-title"><i class="ti ti-lock" style="color: var(--primary);"></i> Cambiar contraseña</div>
    <div class="quick-form" style="max-width: 480px;">
        <form method="POST">
            <?= csrfField() ?>
            <div class="form-group">
                <label>Contraseña actual *</label>
                <input type="password" name="password_actual" class="form-control" required placeholder="Tu contraseña actual">
            </div>
            <div class="form-group">
                <label>Nueva contraseña *</label>
                <input type="password" name="password_nueva" class="form-control" required placeholder="Mínimo 6 caracteres">
            </div>
            <div class="form-group">
                <label>Confirmar nueva contraseña *</label>
                <input type="password" name="password_confirmar" class="form-control" required placeholder="Repetí la contraseña">
            </div>
            <button type="submit" class="btn btn-primary" style="width: auto; padding: 12px 32px;">
                <i class="ti ti-lock"></i> Actualizar contraseña
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
