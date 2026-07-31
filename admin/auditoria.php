<?php
require_once __DIR__ . '/../includes/header.php';

$db = db();

// Filtros
$filtro_usuario = $_GET['usuario'] ?? '';
$filtro_accion = $_GET['accion'] ?? '';
$filtro_fecha_desde = $_GET['fecha_desde'] ?? '';
$filtro_fecha_hasta = $_GET['fecha_hasta'] ?? '';

$sql = "SELECT * FROM audit_log WHERE 1=1";
$params = [];

if ($filtro_usuario !== '') {
    $sql .= " AND usuario_nombre LIKE :usuario";
    $params['usuario'] = "%$filtro_usuario%";
}
if ($filtro_accion !== '') {
    $sql .= " AND accion = :accion";
    $params['accion'] = $filtro_accion;
}
if ($filtro_fecha_desde !== '') {
    $sql .= " AND fecha >= :desde";
    $params['desde'] = $filtro_fecha_desde . ' 00:00:00';
}
if ($filtro_fecha_hasta !== '') {
    $sql .= " AND fecha <= :hasta";
    $params['hasta'] = $filtro_fecha_hasta . ' 23:59:59';
}

$sql .= " ORDER BY fecha DESC LIMIT 500";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$registros = $stmt->fetchAll();

// Obtener acciones únicas para el filtro
$acciones = $db->query("SELECT DISTINCT accion FROM audit_log ORDER BY accion")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="page-header">
    <h1>Registro de auditoría</h1>
    <p>Historial de acciones realizadas en el sistema</p>
</div>

<!-- Filtros -->
<div class="quick-form" style="padding: 16px 20px; margin-bottom: 24px;">
    <form method="GET" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 0.8rem;">Usuario</label>
            <input type="text" name="usuario" class="form-control" placeholder="Buscar..." value="<?= e($filtro_usuario) ?>" style="padding: 8px 12px;">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 0.8rem;">Acción</label>
            <select name="accion" class="form-control" style="padding: 8px 12px;">
                <option value="">Todas</option>
                <?php foreach ($acciones as $a): ?>
                    <option value="<?= e($a) ?>" <?= $filtro_accion === $a ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $a)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 0.8rem;">Desde</label>
            <input type="date" name="fecha_desde" class="form-control" value="<?= e($filtro_fecha_desde) ?>" style="padding: 8px 12px;">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 0.8rem;">Hasta</label>
            <input type="date" name="fecha_hasta" class="form-control" value="<?= e($filtro_fecha_hasta) ?>" style="padding: 8px 12px;">
        </div>
        <button type="submit" class="btn btn-primary" style="padding: 8px 20px; width: auto;">
            <i class="ti ti-filter"></i> Filtrar
        </button>
        <a href="/admin/auditoria.php" class="btn btn-outline" style="padding: 8px 20px; width: auto;">Limpiar</a>
    </form>
</div>

<!-- Tabla -->
<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Fecha/Hora</th>
                <th>Usuario</th>
                <th>Acción</th>
                <th>Tabla</th>
                <th>ID Registro</th>
                <th>Detalles</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($registros)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                        No hay registros de auditoría.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($registros as $reg): ?>
                    <tr>
                        <td style="white-space: nowrap;"><?= e($reg['fecha']) ?></td>
                        <td>
                            <strong><?= e($reg['usuario_nombre']) ?></strong>
                        </td>
                        <td>
                            <?php
                            $color = match($reg['accion']) {
                                'crear_socio', 'renovar_socio' => 'var(--success)',
                                'editar_socio' => 'var(--primary)',
                                'eliminar_socio' => 'var(--danger)',
                                'registrar_pago' => 'var(--accent-blue)',
                                'registrar_asistencia' => 'var(--accent-orange)',
                                'cambiar_password' => 'var(--accent-yellow)',
                                default => 'var(--text-muted)'
                            };
                            ?>
                            <span style="color: <?= $color ?>; font-weight: 500;"><?= e(str_replace('_', ' ', $reg['accion'])) ?></span>
                        </td>
                        <td><?= e($reg['tabla']) ?></td>
                        <td><?= $reg['registro_id'] ?: '-' ?></td>
                        <td style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= e($reg['detalles']) ?>">
                            <?= e($reg['detalles']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
