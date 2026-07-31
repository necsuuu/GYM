<?php
require_once __DIR__ . '/../includes/header.php';

$db = db();

$fecha_desde = $_GET['desde'] ?? date('Y-m-d', strtotime('-7 days'));
$fecha_hasta = $_GET['hasta'] ?? date('Y-m-d');

$stmt = $db->prepare("
    SELECT a.*, s.nombre, s.apellido, s.dni, u.nombre as recv_nombre, u.apellido as recv_apellido
    FROM asistencias a
    JOIN socios s ON a.socio_id = s.id
    LEFT JOIN usuarios u ON a.recepcionista_id = u.id
    WHERE a.fecha BETWEEN :desde AND :hasta
    ORDER BY a.fecha DESC, a.hora DESC
");
$stmt->execute(['desde' => $fecha_desde, 'hasta' => $fecha_hasta]);
$asistencias = $stmt->fetchAll();

// Contar por día
$stmt = $db->prepare("
    SELECT fecha, COUNT(*) as total
    FROM asistencias
    WHERE fecha BETWEEN :desde AND :hasta
    GROUP BY fecha
    ORDER BY fecha DESC
");
$stmt->execute(['desde' => $fecha_desde, 'hasta' => $fecha_hasta]);
$por_dia = $stmt->fetchAll();
?>

<div class="page-header" style="display: flex; align-items: center; justify-content: space-between;">
    <div>
        <h1>Asistencias</h1>
        <p>Registro de asistencia de socios</p>
    </div>
    <a href="/admin/exportar.php?tipo=asistencias&fecha_desde=<?= e($fecha_desde) ?>&fecha_hasta=<?= e($fecha_hasta) ?>" class="btn btn-outline" style="width: auto; padding: 10px 18px;">
        <i class="ti ti-download"></i> Exportar CSV
    </a>
</div>

<!-- Filtros -->
<form method="GET" style="margin-bottom: 20px;">
    <div style="display: flex; gap: 12px; align-items: flex-end;">
        <div class="form-group" style="margin: 0;">
            <label>Desde</label>
            <input type="date" name="desde" class="form-control" value="<?= e($fecha_desde) ?>">
        </div>
        <div class="form-group" style="margin: 0;">
            <label>Hasta</label>
            <input type="date" name="hasta" class="form-control" value="<?= e($fecha_hasta) ?>">
        </div>
        <button type="submit" class="btn btn-primary" style="width: auto; height: 48px;">Filtrar</button>
    </div>
</form>

<!-- Resumen por día -->
<div class="stats-grid" style="margin-bottom: 24px;">
    <?php foreach ($por_dia as $dia): ?>
        <div class="stat-card">
            <div class="stat-value"><?= $dia['total'] ?></div>
            <div class="stat-label"><?= date('d/m/Y', strtotime($dia['fecha'])) ?></div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Tabla -->
<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Socio</th>
                <th>DNI</th>
                <th>Fecha</th>
                <th>Hora</th>
                <th>Registro</th>
                <th>Recepcionista</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($asistencias)): ?>
                <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 40px;">Sin asistencias en este período</td></tr>
            <?php else: ?>
                <?php foreach ($asistencias as $a): ?>
                    <tr>
                        <td><?= e($a['nombre'] . ' ' . $a['apellido']) ?></td>
                        <td><?= e($a['dni']) ?></td>
                        <td><?= date('d/m/Y', strtotime($a['fecha'])) ?></td>
                        <td><?= substr($a['hora'], 0, 5) ?></td>
                        <td><span class="badge <?= $a['tipo_registro'] === 'kiosk' ? 'badge-info' : 'badge-warning' ?>"><?= ucfirst($a['tipo_registro']) ?></span></td>
                        <td><?= $a['recv_nombre'] ? e($a['recv_nombre'] . ' ' . $a['recv_apellido']) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
