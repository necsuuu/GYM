<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

// Rate limit: 10 requests per minute per IP
$client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (!checkRateLimit("checkin:$client_ip", 10, 60)) {
    echo json_encode(['success' => false, 'message' => 'Demasiadas solicitudes. Intente nuevamente en un minuto.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$dni = trim($input['dni'] ?? '');

if (empty($dni)) {
    echo json_encode(['success' => false, 'message' => 'Debe ingresar un DNI.']);
    exit;
}

try {
    $db = db();

    // Buscar socio por DNI
    $stmt = $db->prepare("SELECT * FROM socios WHERE dni = :dni AND activo = 1");
    $stmt->execute(['dni' => $dni]);
    $socio = $stmt->fetch();

    if (!$socio) {
        echo json_encode(['success' => false, 'message' => 'Socio no encontrado. Consulte en recepción.']);
        exit;
    }

    // Verificar estado de pago
    if ($socio['estado_pago'] === 'vencido') {
        echo json_encode([
            'success' => false,
            'message' => "Tu cuota está vencida. Acérquese a recepción para regularizar.",
            'need_payment' => true
        ]);
        exit;
    }

    // Registrar asistencia
    $hoy = date('Y-m-d');
    $stmt = $db->prepare("INSERT INTO asistencias (socio_id, tipo_registro, fecha, hora) VALUES (:socio_id, 'kiosk', :fecha, :hora)");
    $stmt->execute([
        'socio_id' => $socio['id'],
        'fecha' => $hoy,
        'hora' => date('H:i:s')
    ]);

    echo json_encode([
        'success' => true,
        'message' => "¡Bienvenido/a {$socio['nombre']} {$socio['apellido']}! ¡A entrenar!"
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error del sistema. Consulte en recepción.']);
}
