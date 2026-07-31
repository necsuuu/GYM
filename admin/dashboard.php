<?php
require_once __DIR__ . '/../includes/header.php';

$db = db();
$hoy = date('Y-m-d');

// Stats
$total_socios = $db->query("SELECT COUNT(*) FROM socios WHERE activo = 1")->fetchColumn();
$socios_al_dia = $db->query("SELECT COUNT(*) FROM socios WHERE activo = 1 AND estado_pago = 'al_dia'")->fetchColumn();
$socios_vencidos = $db->query("SELECT COUNT(*) FROM socios WHERE activo = 1 AND estado_pago = 'vencido'")->fetchColumn();
$asistencias_hoy = $db->query("SELECT COUNT(*) FROM asistencias WHERE fecha = '$hoy'")->fetchColumn();

// Ingresos últimos 6 meses (para gráfico de barras)
$ingresos_por_mes = $db->query("
    SELECT 
        DATE_FORMAT(fecha_pago, '%Y-%m') as mes,
        DATE_FORMAT(fecha_pago, '%b') as mes_nombre,
        SUM(monto) as total
    FROM pagos 
    WHERE estado = 'completado' 
        AND fecha_pago >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
    GROUP BY mes, mes_nombre
    ORDER BY mes ASC
")->fetchAll();

$labels_ingresos = array_column($ingresos_por_mes, 'mes_nombre');
$datos_ingresos = array_column($ingresos_por_mes, 'total');

// Asistencia por horario (últimos 30 días)
$asistencia_por_hora = $db->query("
    SELECT 
        CASE 
            WHEN HOUR(hora) BETWEEN 6 AND 11 THEN 'Mañana'
            WHEN HOUR(hora) BETWEEN 12 AND 17 THEN 'Tarde'
            WHEN HOUR(hora) BETWEEN 18 AND 23 THEN 'Noche'
            ELSE 'Otro'
        END as franja,
        COUNT(*) as total
    FROM asistencias 
    WHERE fecha >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
    GROUP BY franja
    ORDER BY 
        CASE franja
            WHEN 'Mañana' THEN 1
            WHEN 'Tarde' THEN 2
            WHEN 'Noche' THEN 3
            ELSE 4
        END
")->fetchAll();

$labels_asistencia = array_column($asistencia_por_hora, 'franja');
$datos_asistencia = array_column($asistencia_por_hora, 'total');

// Todos los socios
$all_socios = $db->query("SELECT * FROM socios WHERE activo = 1 ORDER BY apellido, nombre")->fetchAll();
?>

<div class="page-header">
    <h1>Dashboard</h1>
    <p>Vista general del gimnasio</p>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon primary"><i class="ti ti-users"></i></div>
        <div class="stat-value"><?= $total_socios ?></div>
        <div class="stat-label">Total socios activos</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="ti ti-check"></i></div>
        <div class="stat-value"><?= $socios_al_dia ?></div>
        <div class="stat-label">Al día con el pago</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="ti ti-alert-triangle"></i></div>
        <div class="stat-value"><?= $socios_vencidos ?></div>
        <div class="stat-label">Cuota vencida</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow"><i class="ti ti-calendar-check"></i></div>
        <div class="stat-value"><?= $asistencias_hoy ?></div>
        <div class="stat-label">Asistencias hoy</div>
    </div>
</div>

<!-- Gráficos -->
<div class="grid-2" style="margin-bottom: 32px;">
    <!-- Gráfico de ingresos mensuales -->
    <div class="table-container" style="padding: 24px;">
        <div class="table-header" style="padding: 0 0 16px 0; border: none;">
            <h2>Ingresos mensuales</h2>
        </div>
        <canvas id="chartIngresos" height="200"></canvas>
    </div>

    <!-- Gráfico de asistencia por horario -->
    <div class="table-container" style="padding: 24px;">
        <div class="table-header" style="padding: 0 0 16px 0; border: none;">
            <h2>Asistencia por horario</h2>
        </div>
        <canvas id="chartAsistencia" height="200"></canvas>
    </div>
</div>

<!-- Lista completa de socios -->
<div class="table-container">
    <div class="table-header">
        <h2>Todos los socios (<?= $total_socios ?>)</h2>
        <a href="/admin/socios.php" class="btn btn-sm btn-outline">Gestionar</a>
    </div>
    <table>
        <thead>
            <tr>
                <th>Socio</th>
                <th>DNI</th>
                <th>Tipo</th>
                <th>Cuota</th>
                <th>Estado</th>
                <th>Vencimiento</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($all_socios)): ?>
                <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 40px;">No hay socios registrados</td></tr>
            <?php else: ?>
                <?php foreach ($all_socios as $s): ?>
                    <tr style="cursor: pointer;" onclick="window.location='/admin/socio.php?id=<?= $s['id'] ?>'">
                        <td>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(210,255,31,0.1); display: flex; align-items: center; justify-content: center; color: var(--primary); font-weight: 600; font-size: 0.8rem;">
                                    <?= strtoupper(substr($s['nombre'], 0, 1) . substr($s['apellido'], 0, 1)) ?>
                                </div>
                                <div style="font-weight: 500;"><?= e($s['nombre'] . ' ' . $s['apellido']) ?></div>
                            </div>
                        </td>
                        <td><?= e($s['dni']) ?></td>
                        <td><span class="badge <?= $s['tipo_socio'] === 'universitario' ? 'badge-info' : 'badge-warning' ?>"><?= ucfirst($s['tipo_socio']) ?></span></td>
                        <td>$<?= number_format($s['monto_cuota'], 0, ',', '.') ?></td>
                        <td><span class="badge <?= $s['estado_pago'] === 'al_dia' ? 'badge-success' : 'badge-danger' ?>"><?= $s['estado_pago'] === 'al_dia' ? 'Al día' : 'Vencido' ?></span></td>
                        <td><?= $s['fecha_vencimiento'] ? date('d/m/Y', strtotime($s['fecha_vencimiento'])) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    // Gráfico de ingresos mensuales (barras)
    new Chart(document.getElementById('chartIngresos'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($labels_ingresos) ?>,
            datasets: [{
                label: 'Ingresos ($)',
                data: <?= json_encode($datos_ingresos) ?>,
                backgroundColor: 'rgba(210, 255, 31, 0.6)',
                borderColor: '#D2FF1F',
                borderWidth: 1,
                borderRadius: 8,
                barThickness: 40
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    ticks: { color: 'rgba(255,255,255,0.6)' },
                    grid: { color: 'rgba(255,255,255,0.05)' }
                },
                y: {
                    ticks: {
                        color: 'rgba(255,255,255,0.6)',
                        callback: function(val) { return '$' + val.toLocaleString('es-AR'); }
                    },
                    grid: { color: 'rgba(255,255,255,0.05)' }
                }
            }
        }
    });

    // Gráfico de asistencia por horario (barras horizontales)
    new Chart(document.getElementById('chartAsistencia'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($labels_asistencia) ?>,
            datasets: [{
                label: 'Asistencias',
                data: <?= json_encode($datos_asistencia) ?>,
                backgroundColor: [
                    'rgba(245, 158, 11, 0.6)',
                    'rgba(34, 197, 94, 0.6)',
                    'rgba(99, 102, 241, 0.6)',
                    'rgba(255, 255, 255, 0.3)'
                ],
                borderColor: [
                    '#F59E0B',
                    '#22C55E',
                    '#6366F1',
                    'rgba(255,255,255,0.5)'
                ],
                borderWidth: 1,
                borderRadius: 8,
                barThickness: 40
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    ticks: { color: 'rgba(255,255,255,0.6)' },
                    grid: { color: 'rgba(255,255,255,0.05)' }
                },
                y: {
                    ticks: { color: 'rgba(255,255,255,0.6)' },
                    grid: { display: false }
                }
            }
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
