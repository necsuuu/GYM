<?php
require_once __DIR__ . '/../includes/header.php';

$db = db();

// Filtro de búsqueda
$busqueda = trim($_GET['q'] ?? '');
if ($busqueda) {
    $like = "%$busqueda%";
    $stmt = $db->prepare("SELECT * FROM socios WHERE activo = 1 AND (nombre LIKE :q1 OR apellido LIKE :q2 OR dni LIKE :q3) ORDER BY apellido, nombre");
    $stmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like]);
} else {
    $stmt = $db->query("SELECT * FROM socios WHERE activo = 1 ORDER BY apellido, nombre");
}
$socios = $stmt->fetchAll();

// Procesar formulario de nuevo socio
$mensaje = '';
$tipo_mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'nuevo') {
        $nombre = sanitizar($_POST['nombre'] ?? '');
        $apellido = sanitizar($_POST['apellido'] ?? '');
        $dni = trim($_POST['dni'] ?? '');
        $telefono = sanitizar($_POST['telefono'] ?? '');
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
                    $stmt = $db->prepare("UPDATE socios SET activo = 1, nombre = :nombre, apellido = :apellido, telefono = :telefono, tipo_socio = :tipo_socio, monto_cuota = :monto, estado_pago = 'al_dia', fecha_vencimiento = DATE_ADD(CURRENT_DATE(), INTERVAL 1 MONTH) WHERE id = :id");
                    $stmt->execute(['nombre' => $nombre, 'apellido' => $apellido, 'telefono' => $telefono, 'tipo_socio' => $tipo_socio, 'monto' => $monto, 'id' => $existente['id']]);
                    $stmt = $db->prepare("INSERT INTO pagos (socio_id, monto, metodo_pago, estado) VALUES (:sid, :monto, 'efectivo', 'completado')");
                    $stmt->execute(['sid' => $existente['id'], 'monto' => $monto]);
                    $mensaje = 'Socio reactivado exitosamente.';
                    $tipo_mensaje = 'success';
                    logAccion('crear_socio', 'socios', $existente['id'], "Reactivado: {$nombre} {$apellido} (DNI {$dni}, \$" . number_format($monto) . ")");
                } else {
                    $mensaje = 'Ya existe un socio activo con ese DNI.';
                    $tipo_mensaje = 'error';
                }
            } else {
                try {
                    $stmt = $db->prepare("INSERT INTO socios (nombre, apellido, dni, telefono, tipo_socio, monto_cuota, estado_pago, fecha_vencimiento) VALUES (:nombre, :apellido, :dni, :telefono, :tipo_socio, :monto, 'al_dia', DATE_ADD(CURRENT_DATE(), INTERVAL 1 MONTH))");
                    $stmt->execute([
                        'nombre' => $nombre,
                        'apellido' => $apellido,
                        'dni' => $dni,
                        'telefono' => $telefono,
                        'tipo_socio' => $tipo_socio,
                        'monto' => $monto
                    ]);
                    $nuevo_id = $db->lastInsertId();
                    $stmt = $db->prepare("INSERT INTO pagos (socio_id, monto, metodo_pago, estado) VALUES (:sid, :monto, 'efectivo', 'completado')");
                    $stmt->execute(['sid' => $nuevo_id, 'monto' => $monto]);
                    $mensaje = 'Socio registrado exitosamente.';
                    $tipo_mensaje = 'success';
                    logAccion('crear_socio', 'socios', $nuevo_id, "Nuevo: {$nombre} {$apellido} (DNI {$dni}, {$tipo_socio}, \$" . number_format($monto) . ")");
                } catch (PDOException $e) {
                    $mensaje = 'Error al registrar socio.';
                    $tipo_mensaje = 'error';
                }
            }
            $socios = $db->query("SELECT * FROM socios WHERE activo = 1 ORDER BY apellido, nombre")->fetchAll();
        }
    }

    if ($accion === 'editar') {
        $id = intval($_POST['id']);
        $nombre = sanitizar($_POST['nombre']);
        $apellido = sanitizar($_POST['apellido']);
        $telefono = sanitizar($_POST['telefono']);
        $tipo_socio = $_POST['tipo_socio'];

        if (!validarTipoSocio($tipo_socio)) { $tipo_socio = 'regular'; }

        $monto = ($tipo_socio === 'universitario') ? CUOTA_UNIVERSITARIO : CUOTA_REGULAR;

        $stmt = $db->prepare("UPDATE socios SET nombre=:nombre, apellido=:apellido, telefono=:telefono, tipo_socio=:tipo_socio, monto_cuota=:monto WHERE id=:id");
        $stmt->execute(['nombre' => $nombre, 'apellido' => $apellido, 'telefono' => $telefono, 'tipo_socio' => $tipo_socio, 'monto' => $monto, 'id' => $id]);
        $dni_edit = sanitizar($_POST['dni'] ?? '');
        logAccion('editar_socio', 'socios', $id, "Editado: {$nombre} {$apellido} (DNI {$dni_edit})");
        $mensaje = 'Socio actualizado.';
        $tipo_mensaje = 'success';
        $socios = $db->query("SELECT * FROM socios WHERE activo = 1 ORDER BY apellido, nombre")->fetchAll();
    }

    if ($accion === 'eliminar') {
        $id = intval($_POST['id']);
        $stmt = $db->prepare("SELECT nombre, apellido, dni FROM socios WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $sp = $stmt->fetch();
        $stmt = $db->prepare("UPDATE socios SET activo = 0 WHERE id = :id");
        $stmt->execute(['id' => $id]);
        logAccion('eliminar_socio', 'socios', $id, "Eliminado: {$sp['nombre']} {$sp['apellido']} (DNI {$sp['dni']})");
        $mensaje = 'Socio eliminado.';
        $tipo_mensaje = 'success';
        $socios = $db->query("SELECT * FROM socios WHERE activo = 1 ORDER BY apellido, nombre")->fetchAll();
    }
}
?>

<div class="page-header" style="display: flex; align-items: center; justify-content: space-between;">
    <div>
        <h1>Socios</h1>
        <p>Gestión de socios del gimnasio</p>
    </div>
    <div style="display: flex; gap: 10px;">
        <a href="/admin/exportar.php?tipo=socios<?= $busqueda ? '&q=' . urlencode($busqueda) : '' ?>" class="btn btn-outline" style="width: auto; padding: 10px 18px;">
            <i class="ti ti-download"></i> Exportar CSV
        </a>
        <button class="btn btn-primary" onclick="openModal('modalNuevoSocio')" style="width: auto;">
            <i class="ti ti-plus"></i> Nuevo socio
        </button>
    </div>
</div>

<?php if ($mensaje): ?>
    <div style="background: <?= $tipo_mensaje === 'success' ? 'rgba(34,197,94,0.1)' : 'rgba(239,68,68,0.1)' ?>; border: 1px solid <?= $tipo_mensaje === 'success' ? 'rgba(34,197,94,0.3)' : 'rgba(239,68,68,0.3)' ?>; border-radius: 12px; padding: 14px 20px; margin-bottom: 20px; color: <?= $tipo_mensaje === 'success' ? 'var(--success)' : 'var(--danger)' ?>; font-size: 0.9rem;">
        <?= e($mensaje) ?>
    </div>
<?php endif; ?>

<!-- Búsqueda -->
<form method="GET" style="margin-bottom: 20px;">
    <div style="display: flex; gap: 12px;">
        <input type="text" name="q" class="form-control" placeholder="Buscar por nombre, apellido o DNI..." value="<?= e($busqueda) ?>" style="max-width: 400px;">
        <button type="submit" class="btn btn-outline" style="width: auto;">Buscar</button>
        <?php if ($busqueda): ?>
            <a href="/admin/socios.php" class="btn btn-sm" style="background: var(--bg-card); color: var(--text-secondary);">Limpiar</a>
        <?php endif; ?>
    </div>
</form>

<!-- Tabla de socios -->
<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Socio</th>
                <th>DNI</th>
                <th>Teléfono</th>
                <th>Tipo</th>
                <th>Cuota</th>
                <th>Estado</th>
                <th>Vencimiento</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($socios)): ?>
                <tr><td colspan="8" style="text-align: center; color: var(--text-muted); padding: 40px;">No se encontraron socios</td></tr>
            <?php else: ?>
                <?php foreach ($socios as $socio): ?>
                    <tr style="cursor: pointer;" onclick="window.location='/admin/socio.php?id=<?= $socio['id'] ?>'">
                        <td>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(210,255,31,0.1); display: flex; align-items: center; justify-content: center; color: var(--primary); font-weight: 600; font-size: 0.8rem;">
                                    <?= strtoupper(substr($socio['nombre'], 0, 1) . substr($socio['apellido'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight: 500;"><?= e($socio['nombre'] . ' ' . $socio['apellido']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= e($socio['dni']) ?></td>
                        <td><?= e($socio['telefono'] ?? '-') ?></td>
                        <td><span class="badge <?= $socio['tipo_socio'] === 'universitario' ? 'badge-info' : 'badge-warning' ?>"><?= ucfirst($socio['tipo_socio']) ?></span></td>
                        <td>$<?= number_format($socio['monto_cuota'], 0, ',', '.') ?></td>
                        <td><span class="badge <?= $socio['estado_pago'] === 'al_dia' ? 'badge-success' : ($socio['estado_pago'] === 'vencido' ? 'badge-danger' : 'badge-warning') ?>"><?= $socio['estado_pago'] === 'al_dia' ? 'Al día' : ucfirst($socio['estado_pago']) ?></span></td>
                        <td><?= $socio['fecha_vencimiento'] ? date('d/m/Y', strtotime($socio['fecha_vencimiento'])) : '-' ?></td>
                        <td>
                            <div style="display: flex; gap: 6px;" onclick="event.stopPropagation();">
                                <button class="btn btn-sm btn-outline" onclick="event.stopPropagation(); editarSocio(<?= htmlspecialchars(json_encode($socio)) ?>)" title="Editar"><i class="ti ti-pencil"></i></button>
                                <form method="POST" style="display: inline;" onsubmit="event.stopPropagation(); return confirm('¿Eliminar este socio?')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id" value="<?= $socio['id'] ?>">
                                    <button type="submit" class="btn btn-sm" style="background: rgba(239,68,68,0.15); color: var(--danger);" title="Eliminar"><i class="ti ti-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal: Nuevo socio -->
<div class="modal-backdrop" id="modalNuevoSocio">
    <div class="modal">
        <div class="modal-header">
            <h2>Nuevo socio</h2>
            <button class="modal-close" onclick="closeModal('modalNuevoSocio')">&times;</button>
        </div>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="accion" value="nuevo">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Apellido *</label>
                    <input type="text" name="apellido" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>DNI *</label>
                <input type="text" name="dni" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Teléfono</label>
                <input type="text" name="telefono" class="form-control" placeholder="+54 9 11 1234-5678">
            </div>
            <div class="form-group">
                <label>Tipo de socio</label>
                <select name="tipo_socio" class="form-control" onchange="actualizarMonto(this)">
                    <option value="regular">Regular - $30.000</option>
                    <option value="universitario">Universitario - $25.000</option>
                </select>
            </div>
            <div style="display: flex; gap: 12px; margin-top: 8px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalNuevoSocio')" style="flex: 1;">Cancelar</button>
                <button type="submit" class="btn btn-primary" style="flex: 1;">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Editar socio -->
<div class="modal-backdrop" id="modalEditarSocio">
    <div class="modal">
        <div class="modal-header">
            <h2>Editar socio</h2>
            <button class="modal-close" onclick="closeModal('modalEditarSocio')">&times;</button>
        </div>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="accion" value="editar">
            <input type="hidden" name="id" id="edit_id">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" name="nombre" id="edit_nombre" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Apellido</label>
                    <input type="text" name="apellido" id="edit_apellido" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>Teléfono</label>
                <input type="text" name="telefono" id="edit_telefono" class="form-control">
            </div>
            <div class="form-group">
                <label>Tipo de socio</label>
                <select name="tipo_socio" id="edit_tipo" class="form-control">
                    <option value="regular">Regular - $30.000</option>
                    <option value="universitario">Universitario - $25.000</option>
                </select>
            </div>
            <div style="display: flex; gap: 12px; margin-top: 8px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalEditarSocio')" style="flex: 1;">Cancelar</button>
                <button type="submit" class="btn btn-primary" style="flex: 1;">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<script>
function editarSocio(socio) {
    document.getElementById('edit_id').value = socio.id;
    document.getElementById('edit_nombre').value = socio.nombre;
    document.getElementById('edit_apellido').value = socio.apellido;
    document.getElementById('edit_telefono').value = socio.telefono || '';
    document.getElementById('edit_tipo').value = socio.tipo_socio;
    openModal('modalEditarSocio');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
