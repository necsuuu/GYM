<?php
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || getRol() !== 'dueño') {
    redirect('/includes/login.php');
}

$db = db();
$tipo = $_GET['tipo'] ?? '';
$buscar = trim($_GET['q'] ?? '');

switch ($tipo) {
    case 'socios':
        $sql = "SELECT nombre, apellido, dni, telefono, tipo_socio, monto_cuota, estado_pago, fecha_vencimiento FROM socios WHERE activo = 1";
        $params = [];
        if ($buscar) {
            $sql .= " AND (nombre LIKE :q OR apellido LIKE :q2 OR dni LIKE :q3)";
            $params['q'] = "%$buscar%";
            $params['q2'] = "%$buscar%";
            $params['q3'] = "%$buscar%";
        }
        $sql .= " ORDER BY apellido, nombre";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $datos = $stmt->fetchAll();

        $headers = ['Nombre', 'Apellido', 'DNI', 'Teléfono', 'Tipo', 'Cuota', 'Estado', 'Vencimiento'];
        $filename = 'socios_' . date('Y-m-d') . '.csv';
        break;

    case 'pagos':
        $sql = "SELECT s.nombre, s.apellido, s.dni, p.monto, p.metodo_pago, p.estado, p.fecha_pago FROM pagos p JOIN socios s ON p.socio_id = s.id WHERE 1=1";
        $params = [];
        if ($buscar) {
            $sql .= " AND (s.nombre LIKE :q OR s.apellido LIKE :q2 OR s.dni LIKE :q3)";
            $params['q'] = "%$buscar%";
            $params['q2'] = "%$buscar%";
            $params['q3'] = "%$buscar%";
        }
        $sql .= " ORDER BY p.fecha_pago DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $datos = $stmt->fetchAll();

        $headers = ['Nombre', 'Apellido', 'DNI', 'Monto', 'Método', 'Estado', 'Fecha'];
        $filename = 'pagos_' . date('Y-m-d') . '.csv';
        break;

    case 'asistencias':
        $fecha_desde = $_GET['fecha_desde'] ?? date('Y-m-01');
        $fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d');

        $sql = "SELECT s.nombre, s.apellido, s.dni, a.fecha, a.hora, a.tipo_registro FROM asistencias a JOIN socios s ON a.socio_id = s.id WHERE a.fecha BETWEEN :desde AND :hasta";
        $params = ['desde' => $fecha_desde, 'hasta' => $fecha_hasta];
        if ($buscar) {
            $sql .= " AND (s.nombre LIKE :q OR s.apellido LIKE :q2 OR s.dni LIKE :q3)";
            $params['q'] = "%$buscar%";
            $params['q2'] = "%$buscar%";
            $params['q3'] = "%$buscar%";
        }
        $sql .= " ORDER BY a.fecha DESC, a.hora DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $datos = $stmt->fetchAll();

        $headers = ['Nombre', 'Apellido', 'DNI', 'Fecha', 'Hora', 'Registro'];
        $filename = 'asistencias_' . $fecha_desde . '_al_' . $fecha_hasta . '.csv';
        break;

    default:
        header('Location: /admin/dashboard.php');
        exit;
}

// Generar CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// BOM para Excel (UTF-8)
fwrite($output, "\xEF\xBB\xBF");

// Headers
fputcsv($output, $headers, ';');

// Datos
foreach ($datos as $fila) {
    $row = [];
    foreach ($fila as $key => $valor) {
        if ($key === 'monto_cuota' || $key === 'monto') {
            $row[] = number_format($valor, 0, ',', '.');
        } elseif ($key === 'fecha_vencimiento' || $key === 'fecha_pago' || $key === 'fecha') {
            $row[] = $valor ? date('d/m/Y', strtotime($valor)) : '-';
        } elseif ($key === 'hora') {
            $row[] = substr($valor, 0, 5);
        } elseif ($key === 'metodo_pago') {
            $row[] = $valor === 'mercadopago' ? 'MercadoPago' : 'Efectivo';
        } elseif ($key === 'tipo_registro') {
            $row[] = $valor === 'kiosk' ? 'Autocheck-in' : 'Recepción';
        } else {
            $row[] = $valor;
        }
    }
    fputcsv($output, $row, ';');
}

fclose($output);
exit;
