<?php
// ============================================
// PROFIT GYM - Script de instalación
// Solo ejecutar UNA VEZ. Se bloquea automáticamente.
// ============================================

require_once __DIR__ . '/../config/database.php';

$lock_file = __DIR__ . '/.installed';

if (file_exists($lock_file)) {
    echo "Este script ya fue ejecutado. No se puede volver a ejecutar.\n";
    echo "Si necesitás resetear el sistema, eliminá el archivo: sql/.installed\n";
    exit(1);
}

echo "=== PROFIT GYM - Instalación ===\n\n";

try {
    $db = db();

    // Crear tablas
    $sql_file = __DIR__ . '/../sql/schema.sql';
    $sql = file_get_contents($sql_file);

    // Dividir por ; y ejecutar cada statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $stmt) {
        if (!empty($stmt)) {
            $db->exec($stmt);
        }
    }

    echo "✓ Base de datos creada exitosamente.\n";

    // Crear usuario admin con contraseña hasheada
    $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE usuarios SET password = :pwd WHERE usuario = 'admin'");
    $stmt->execute(['pwd' => $password_hash]);
    echo "✓ Usuario admin creado (usuario: admin, contraseña: admin123).\n";
    echo "  ¡CAMBIAR LA CONTRASEÑA DESPUÉS DE PRIMER LOGIN!\n\n";

    // Crear archivo lock
    file_put_contents($lock_file, date('Y-m-d H:i:s'));
    echo "✓ Instalación completada y bloqueada.\n";

    echo "=== Instalación completa ===\n";
    echo "Acceso Kiosk: /GYM/kiosk/\n";
    echo "Acceso Admin: /GYM/includes/login.php\n";

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
