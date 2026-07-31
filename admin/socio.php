<?php
require_once __DIR__ . '/../includes/header.php';

$db = db();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: /admin/socios.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM socios WHERE id = :id AND activo = 1");
$stmt->execute(['id' => $id]);
$socio = $stmt->fetch();

if (!$socio) {
    header('Location: /admin/socios.php');
    exit;
}

// Pagos del socio
$pagos_stmt = $db->prepare("SELECT * FROM pagos WHERE socio_id = :id ORDER BY fecha_pago DESC LIMIT 10");
$pagos_stmt->execute(['id' => $id]);
$pagos = $pagos_stmt->fetchAll();

// Total pagado
$total_pagos_stmt = $db->prepare("SELECT COUNT(*) as total, SUM(monto) as suma FROM pagos WHERE socio_id = :id AND estado = 'completado'");
$total_pagos_stmt->execute(['id' => $id]);
$total_pagos = $total_pagos_stmt->fetch();

// Asistencias del socio
$asistencias_stmt = $db->prepare("SELECT * FROM asistencias WHERE socio_id = :id ORDER BY fecha DESC, hora DESC LIMIT 20");
$asistencias_stmt->execute(['id' => $id]);
$asistencias = $asistencias_stmt->fetchAll();

// Total asistencias
$total_asistencias_stmt = $db->prepare("SELECT COUNT(*) FROM asistencias WHERE socio_id = :id");
$total_asistencias_stmt->execute(['id' => $id]);
$total_asistencias = $total_asistencias_stmt->fetchColumn();

// Asistencias este mes
$asistencias_mes_stmt = $db->prepare("SELECT COUNT(*) FROM asistencias WHERE socio_id = :id AND MONTH(fecha) = MONTH(CURRENT_DATE()) AND YEAR(fecha) = YEAR(CURRENT_DATE())");
$asistencias_mes_stmt->execute(['id' => $id]);
$asistencias_mes = $asistencias_mes_stmt->fetchColumn();
?>

<!-- Botón volver -->
<a href="/admin/socios.php" style="display: inline-flex; align-items: center; gap: 6px; color: var(--text-secondary); text-decoration: none; font-size: 0.9rem; margin-bottom: 20px;">
    <i class="ti ti-arrow-left"></i> Volver a socios
</a>

<!-- Datos del socio -->
<div style="display: flex; align-items: center; gap: 20px; margin-bottom: 32px; flex-wrap: wrap;">
    <div style="width: 64px; height: 64px; border-radius: 16px; background: rgba(210,255,31,0.1); display: flex; align-items: center; justify-content: center; color: var(--primary); font-weight: 700; font-size: 1.5rem;">
        <?= strtoupper(substr($socio['nombre'], 0, 1) . substr($socio['apellido'], 0, 1)) ?>
    </div>
    <div style="flex: 1; min-width: 200px;">
        <h1 style="font-size: 1.6rem; margin-bottom: 4px;"><?= e($socio['nombre'] . ' ' . $socio['apellido']) ?></h1>
        <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
            <span style="color: var(--text-secondary); font-size: 0.9rem;">DNI: <?= e($socio['dni']) ?></span>
            <span class="badge <?= $socio['tipo_socio'] === 'universitario' ? 'badge-info' : 'badge-warning' ?>"><?= ucfirst($socio['tipo_socio']) ?></span>
            <span class="badge <?= $socio['estado_pago'] === 'al_dia' ? 'badge-success' : 'badge-danger' ?>"><?= $socio['estado_pago'] === 'al_dia' ? 'Al día' : 'Vencido' ?></span>
        </div>
    </div>
</div>

<!-- Info rápida -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 32px;">
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px;">
        <div style="color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px;">Teléfono</div>
        <div style="font-size: 1rem;"><?= e($socio['telefono'] ?? 'No registrado') ?></div>
    </div>
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px;">
        <div style="color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px;">Cuota</div>
        <div style="font-size: 1.2rem; font-weight: 700; color: var(--primary);">$<?= number_format($socio['monto_cuota'], 0, ',', '.') ?></div>
    </div>
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px;">
        <div style="color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px;">Vencimiento</div>
        <div style="font-size: 1rem;"><?= $socio['fecha_vencimiento'] ? date('d/m/Y', strtotime($socio['fecha_vencimiento'])) : '-' ?></div>
    </div>
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px;">
        <div style="color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px;">Registrado</div>
        <div style="font-size: 1rem;"><?= date('d/m/Y', strtotime($socio['created_at'])) ?></div>
    </div>
</div>

<!-- Resumen -->
<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); margin-bottom: 32px;">
    <div class="stat-card">
        <div class="stat-icon primary"><i class="ti ti-currency-dollar"></i></div>
        <div class="stat-value"><?= $total_pagos['total'] ?? 0 ?></div>
        <div class="stat-label">Pagos realizados</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="ti ti-wallet"></i></div>
        <div class="stat-value">$<?= number_format($total_pagos['suma'] ?? 0, 0, ',', '.') ?></div>
        <div class="stat-label">Total pagado</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow"><i class="ti ti-calendar-check"></i></div>
        <div class="stat-value"><?= $total_asistencias ?></div>
        <div class="stat-label">Asistencias totales</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="ti ti-calendar"></i></div>
        <div class="stat-value"><?= $asistencias_mes ?></div>
        <div class="stat-label">Este mes</div>
    </div>
</div>

<!-- Pagos -->
<div class="table-container" style="margin-bottom: 32px;">
    <div class="table-header">
        <h2>Últimos pagos</h2>
    </div>
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Monto</th>
                <th>Método</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($pagos)): ?>
                <tr><td colspan="4" style="text-align: center; color: var(--text-muted); padding: 30px;">Sin pagos registrados</td></tr>
            <?php else: ?>
                <?php foreach ($pagos as $pago): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($pago['fecha_pago'])) ?></td>
                        <td style="font-weight: 600;">$<?= number_format($pago['monto'], 0, ',', '.') ?></td>
                        <td><span class="badge badge-info"><?= $pago['metodo_pago'] === 'mercadopago' ? 'MercadoPago' : 'Efectivo' ?></span></td>
                        <td><span class="badge <?= $pago['estado'] === 'completado' ? 'badge-success' : 'badge-warning' ?>"><?= ucfirst($pago['estado']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Asistencias -->
<div class="table-container">
    <div class="table-header">
        <h2>Últimas asistencias</h2>
    </div>
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Hora</th>
                <th>Registro</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($asistencias)): ?>
                <tr><td colspan="3" style="text-align: center; color: var(--text-muted); padding: 30px;">Sin asistencias registradas</td></tr>
            <?php else: ?>
                <?php foreach ($asistencias as $a): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($a['fecha'])) ?></td>
                        <td><?= substr($a['hora'], 0, 5) ?></td>
                        <td><span class="badge <?= $a['tipo_registro'] === 'kiosk' ? 'badge-info' : 'badge-warning' ?>"><?= $a['tipo_registro'] === 'kiosk' ? 'Autocheck-in' : 'Recepción' ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
