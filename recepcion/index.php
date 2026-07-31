<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/layout_header.php';

$db = db();
$hoy = date('Y-m-d');
$recepcionista_id = $_SESSION['usuario_id'];

$mensaje = '';
$tipo_mensaje = '';

// Buscar socio por DNI (para formulario integrado)
$socio_busqueda = null;
$busqueda_dni = trim($_GET['dni_buscar'] ?? $_POST['dni_buscar'] ?? '');
if (!empty($busqueda_dni)) {
    $stmt = $db->prepare("SELECT * FROM socios WHERE dni = :dni AND activo = 1");
    $stmt->execute(['dni' => $busqueda_dni]);
    $socio_busqueda = $stmt->fetch();
}

// Registrar alumno nuevo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'nuevo_rapido') {
    verifyCSRFToken();
    $nombre = sanitizar($_POST['nombre'] ?? '');
    $apellido = sanitizar($_POST['apellido'] ?? '');
    $dni = trim($_POST['dni'] ?? '');
    $tipo_socio = $_POST['tipo_socio'] ?? 'regular';

    if (!validarTipoSocio($tipo_socio)) { $tipo_socio = 'regular'; }

    if (empty($nombre) || empty($apellido) || empty($dni) || !validarDNI($dni)) {
        $mensaje = 'Nombre, apellido y DNI válido son obligatorios.';
        $tipo_mensaje = 'error';
    } else {
        $monto = ($tipo_socio === 'universitario') ? CUOTA_UNIVERSITARIO : CUOTA_REGULAR;

        $check = $db->prepare("SELECT id, activo FROM socios WHERE dni = :dni");
        $check->execute(['dni' => $dni]);
        $existente = $check->fetch();

        if ($existente) {
            if ($existente['activo'] == 0) {
                $stmt = $db->prepare("UPDATE socios SET activo = 1, nombre = :nombre, apellido = :apellido, tipo_socio = :tipo_socio, monto_cuota = :monto, estado_pago = 'al_dia', fecha_vencimiento = DATE_ADD(CURRENT_DATE(), INTERVAL 1 MONTH) WHERE id = :id");
                $stmt->execute(['nombre' => $nombre, 'apellido' => $apellido, 'tipo_socio' => $tipo_socio, 'monto' => $monto, 'id' => $existente['id']]);
                $stmt = $db->prepare("INSERT INTO pagos (socio_id, monto, metodo_pago, estado) VALUES (:sid, :monto, 'efectivo', 'completado')");
                $stmt->execute(['sid' => $existente['id'], 'monto' => $monto]);
                $mensaje = "Alumno {$nombre} {$apellido} reactivado y al día.";
                $tipo_mensaje = 'success';
                logAccion('crear_socio', 'socios', $existente['id'], "Reactivado: {$nombre} {$apellido} (DNI {$dni}, \$" . number_format($monto) . ")");
            } else {
                $mensaje = 'Ya existe un alumno activo con ese DNI.';
                $tipo_mensaje = 'error';
            }
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO socios (nombre, apellido, dni, tipo_socio, monto_cuota, estado_pago, fecha_vencimiento) VALUES (:nombre, :apellido, :dni, :tipo_socio, :monto, 'al_dia', DATE_ADD(CURRENT_DATE(), INTERVAL 1 MONTH))");
                $stmt->execute(['nombre' => $nombre, 'apellido' => $apellido, 'dni' => $dni, 'tipo_socio' => $tipo_socio, 'monto' => $monto]);
                $nuevo_id = $db->lastInsertId();
                $stmt = $db->prepare("INSERT INTO pagos (socio_id, monto, metodo_pago, estado) VALUES (:sid, :monto, 'efectivo', 'completado')");
                $stmt->execute(['sid' => $nuevo_id, 'monto' => $monto]);
                $mensaje = "Alumno {$nombre} {$apellido} registrado y al día.";
                $tipo_mensaje = 'success';
                logAccion('crear_socio', 'socios', $nuevo_id, "Nuevo: {$nombre} {$apellido} (DNI {$dni}, {$tipo_socio}, \$" . number_format($monto) . ")");
            } catch (PDOException $e) {
                $mensaje = 'Error al registrar alumno.';
                $tipo_mensaje = 'error';
            }
        }
    }
}

// Renovar socio
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'renovar') {
    verifyCSRFToken();
    $socio_id = intval($_POST['socio_id']);
    $stmt = $db->prepare("UPDATE socios SET estado_pago = 'al_dia', fecha_vencimiento = DATE_ADD(CURRENT_DATE(), INTERVAL 1 MONTH) WHERE id = :id");
    $stmt->execute(['id' => $socio_id]);
    $stmt2 = $db->prepare("SELECT nombre, apellido FROM socios WHERE id = :id");
    $stmt2->execute(['id' => $socio_id]);
    $sp = $stmt2->fetch();
    logAccion('renovar_socio', 'socios', $socio_id, "Renovado: {$sp['nombre']} {$sp['apellido']}");
    $mensaje = 'Socio renovado exitosamente.';
    $tipo_mensaje = 'success';
    // Refrescar datos del socio
    $stmt = $db->prepare("SELECT * FROM socios WHERE id = :id");
    $stmt->execute(['id' => $socio_id]);
    $socio_busqueda = $stmt->fetch();
}

// Registrar asistencia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'registrar_asistencia') {
    verifyCSRFToken();
    $socio_id = intval($_POST['socio_id']);
    $stmt = $db->prepare("INSERT INTO asistencias (socio_id, recepcionista_id, tipo_registro, fecha, hora) VALUES (:s, :r, 'recepcionista', :f, :h)");
    $stmt->execute(['s' => $socio_id, 'r' => $recepcionista_id, 'f' => $hoy, 'h' => date('H:i:s')]);
    $stmt2 = $db->prepare("SELECT nombre, apellido FROM socios WHERE id = :id");
    $stmt2->execute(['id' => $socio_id]);
    $sp = $stmt2->fetch();
    logAccion('registrar_asistencia', 'asistencias', $socio_id, "{$sp['nombre']} {$sp['apellido']}");
    header("Location: /recepcion/?msg=asistencia_ok");
    exit;
}

// Stats
$asistencias_hoy = $db->prepare("SELECT COUNT(*) FROM asistencias WHERE recepcionista_id = :id AND fecha = :f");
$asistencias_hoy->execute(['id' => $recepcionista_id, 'f' => $hoy]);
$total_asistencias = $asistencias_hoy->fetchColumn();

$socios_vencidos = $db->query("SELECT * FROM socios WHERE activo = 1 AND (estado_pago = 'vencido' OR fecha_vencimiento <= CURRENT_DATE()) ORDER BY apellido")->fetchAll();

// Últimas asistencias del recepcionista
$stmt = $db->prepare("SELECT a.*, s.nombre, s.apellido, s.dni FROM asistencias a JOIN socios s ON a.socio_id = s.id WHERE a.fecha = :f ORDER BY a.created_at DESC LIMIT 10");
$stmt->execute(['f' => $hoy]);
$mis_asistencias = $stmt->fetchAll();
?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'asistencia_ok'): ?>
    <div style="background: rgba(34,197,94,0.1); border: 1px solid rgba(34,197,94,0.3); border-radius: 12px; padding: 14px 20px; margin-bottom: 20px; color: var(--success); font-size: 0.9rem;">
        Asistencia registrada.
    </div>
<?php endif; ?>

<?php if ($mensaje): ?>
    <div style="background: <?= $tipo_mensaje === 'success' ? 'rgba(34,197,94,0.1)' : 'rgba(239,68,68,0.1)' ?>; border: 1px solid <?= $tipo_mensaje === 'success' ? 'rgba(34,197,94,0.3)' : 'rgba(239,68,68,0.3)' ?>; border-radius: 12px; padding: 14px 20px; margin-bottom: 20px; color: <?= $tipo_mensaje === 'success' ? 'var(--success)' : 'var(--danger)' ?>; font-size: 0.9rem;">
        <?= e($mensaje) ?>
    </div>
<?php endif; ?>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns: 1fr 1fr;">
    <div class="stat-card">
        <div class="stat-icon primary"><i class="ti ti-calendar-check"></i></div>
        <div class="stat-value"><?= $total_asistencias ?></div>
        <div class="stat-label">Asistencias hoy</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><i class="ti ti-alert-triangle"></i></div>
        <div class="stat-value"><?= count($socios_vencidos) ?></div>
        <div class="stat-label">Cuota vencida</div>
    </div>
</div>

<!-- Formulario integrado: Alumno nuevo / Renovar -->
<div class="recep-section">
    <div class="recep-section-title"><i class="ti ti-user-plus" style="color: var(--primary);"></i> Alumno nuevo / Renovar</div>
    <div class="quick-form">

        <!-- Paso 1: Buscar DNI -->
        <form method="GET" style="margin-bottom: 16px;">
            <div style="display: flex; gap: 12px; align-items: flex-end;">
                <div class="form-group" style="flex: 1; margin: 0;">
                    <label>DNI del alumno</label>
                    <input type="text" name="dni_buscar" class="form-control" placeholder="Ingresar DNI..." value="<?= e($busqueda_dni) ?>" autofocus>
                </div>
                <button type="submit" class="btn btn-primary" style="width: auto; padding: 14px 28px;">
                    <i class="ti ti-search"></i> Buscar
                </button>
            </div>
        </form>

        <?php if ($busqueda_dni): ?>
            <?php if ($socio_busqueda): ?>
                <!-- Alumno encontrado -->
                <div style="padding: 20px; background: rgba(255,255,255,0.03); border-radius: 12px; border: 1px solid var(--border-color);">
                    <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 16px;">
                        <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(210,255,31,0.1); display: flex; align-items: center; justify-content: center; color: var(--primary); font-weight: 700; font-size: 1.1rem;">
                            <?= strtoupper(substr($socio_busqueda['nombre'], 0, 1) . substr($socio_busqueda['apellido'], 0, 1)) ?>
                        </div>
                        <div>
                            <div style="font-weight: 600; font-size: 1.1rem;"><?= e($socio_busqueda['nombre'] . ' ' . $socio_busqueda['apellido']) ?></div>
                            <div style="color: var(--text-secondary); font-size: 0.85rem;">DNI: <?= e($socio_busqueda['dni']) ?></div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 8px; margin-bottom: 16px;">
                        <span class="badge <?= $socio_busqueda['estado_pago'] === 'al_dia' ? 'badge-success' : 'badge-danger' ?>">
                            <?= $socio_busqueda['estado_pago'] === 'al_dia' ? 'Al día' : 'Vencido' ?>
                        </span>
                        <span class="badge <?= $socio_busqueda['tipo_socio'] === 'universitario' ? 'badge-info' : 'badge-warning' ?>">
                            <?= ucfirst($socio_busqueda['tipo_socio']) ?> — $<?= number_format($socio_busqueda['monto_cuota'], 0, ',', '.') ?>
                        </span>
                        <span class="badge" style="background: rgba(255,255,255,0.05); color: var(--text-secondary);">
                            Vence: <?= $socio_busqueda['fecha_vencimiento'] ? date('d/m/Y', strtotime($socio_busqueda['fecha_vencimiento'])) : '—' ?>
                        </span>
                    </div>

                    <div style="display: flex; gap: 10px;">
                        <?php if ($socio_busqueda['estado_pago'] !== 'al_dia'): ?>
                            <!-- Botón Renovar -->
                            <form method="POST" style="flex: 1;">
                                <?= csrfField() ?>
                                <input type="hidden" name="accion" value="renovar">
                                <input type="hidden" name="socio_id" value="<?= $socio_busqueda['id'] ?>">
                                <input type="hidden" name="dni_buscar" value="<?= e($busqueda_dni) ?>">
                                <button type="submit" class="btn btn-success" style="width: 100%;"><i class="ti ti-refresh"></i> Renovar</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($socio_busqueda['estado_pago'] === 'al_dia'): ?>
                            <!-- Botón Asistencia -->
                            <form method="POST" style="flex: 1;">
                                <?= csrfField() ?>
                                <input type="hidden" name="accion" value="registrar_asistencia">
                                <input type="hidden" name="socio_id" value="<?= $socio_busqueda['id'] ?>">
                                <button type="submit" class="btn btn-primary"><i class="ti ti-check"></i> Registrar asistencia</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

            <?php else: ?>
                <!-- DNI no encontrado → formulario de registro -->
                <div style="padding: 20px; background: rgba(245,158,11,0.05); border-radius: 12px; border: 1px solid rgba(245,158,11,0.2);">
                    <div style="color: var(--warning); font-size: 0.9rem; margin-bottom: 16px;">
                        <i class="ti ti-info-circle" style="margin-right: 6px;"></i>
                        DNI <?= e($busqueda_dni) ?> no encontrado. Completá los datos para registrarlo:
                    </div>

                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="accion" value="nuevo_rapido">
                        <input type="hidden" name="dni_buscar" value="<?= e($busqueda_dni) ?>">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Nombre *</label>
                                <input type="text" name="nombre" class="form-control" required placeholder="Nombre">
                            </div>
                            <div class="form-group">
                                <label>Apellido *</label>
                                <input type="text" name="apellido" class="form-control" required placeholder="Apellido">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>DNI</label>
                                <input type="text" name="dni" class="form-control" value="<?= e($busqueda_dni) ?>" readonly style="opacity: 0.7;">
                            </div>
                            <div class="form-group">
                                <label>Tipo</label>
                                <select name="tipo_socio" class="form-control">
                                    <option value="regular">Regular — $30.000</option>
                                    <option value="universitario">Universitario — $25.000</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: auto; padding: 12px 32px;">
                            <i class="ti ti-plus"></i> Registrar alumno
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</div>

<!-- Socios con cuota vencida -->
<div class="recep-section">
    <div class="recep-section-title"><i class="ti ti-alert-triangle" style="color: var(--danger);"></i> Cuota vencida</div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Socio</th>
                    <th>DNI</th>
                    <th>Vencimiento</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($socios_vencidos)): ?>
                    <tr><td colspan="3" style="text-align: center; color: var(--text-muted); padding: 20px;">Todos al día</td></tr>
                <?php else: ?>
                    <?php foreach ($socios_vencidos as $sp): ?>
                        <tr>
                            <td><?= e($sp['nombre'] . ' ' . $sp['apellido']) ?></td>
                            <td><?= e($sp['dni']) ?></td>
                            <td><span class="badge badge-danger"><?= $sp['fecha_vencimiento'] ? date('d/m/Y', strtotime($sp['fecha_vencimiento'])) : '—' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Mis asistencias de hoy -->
<div class="recep-section">
    <div class="recep-section-title"><i class="ti ti-list" style="color: var(--primary);"></i> Asistencias de hoy</div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Socio</th>
                    <th>DNI</th>
                    <th>Hora</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($mis_asistencias)): ?>
                    <tr><td colspan="3" style="text-align: center; color: var(--text-muted); padding: 16px;">Sin asistencias aún</td></tr>
                <?php else: ?>
                    <?php foreach ($mis_asistencias as $ma): ?>
                        <tr>
                            <td><?= e($ma['nombre'] . ' ' . $ma['apellido']) ?></td>
                            <td><?= e($ma['dni']) ?></td>
                            <td><?= substr($ma['hora'], 0, 5) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
