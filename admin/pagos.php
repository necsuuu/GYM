<?php
require_once __DIR__ . '/../includes/header.php';

$db = db();

// Procesar nuevo pago
$mensaje = '';
$tipo_mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'nuevo_pago') {
        $socio_id = intval($_POST['socio_id']);
        $metodo = $_POST['metodo_pago'];

        if (!in_array($metodo, ['efectivo', 'mercadopago'])) {
            $metodo = 'efectivo';
        }

        $stmt = $db->prepare("SELECT * FROM socios WHERE id = :id");
        $stmt->execute(['id' => $socio_id]);
        $socio = $stmt->fetch();

        if ($socio) {
            $stmt = $db->prepare("INSERT INTO pagos (socio_id, monto, metodo_pago, estado) VALUES (:socio_id, :monto, :metodo, 'completado')");
            $stmt->execute([
                'socio_id' => $socio_id,
                'monto' => $socio['monto_cuota'],
                'metodo' => $metodo
            ]);

            // Actualizar estado del socio
            $stmt = $db->prepare("UPDATE socios SET estado_pago = 'al_dia', fecha_vencimiento = DATE_ADD(CURRENT_DATE(), INTERVAL 1 MONTH) WHERE id = :id");
            $stmt->execute(['id' => $socio_id]);

            logAccion('registrar_pago', 'pagos', $socio_id, "{$socio['nombre']} {$socio['apellido']} - \$" . number_format($socio['monto_cuota']) . " ({$metodo})");

            $mensaje = 'Pago registrado. Socio actualizado a "al día".';
            $tipo_mensaje = 'success';
        }
    }
}

// Obtener socios para el select
$socios_stmt = $db->query("SELECT id, nombre, apellido, dni, monto_cuota, estado_pago FROM socios WHERE activo = 1 ORDER BY apellido, nombre");
$socios = $socios_stmt->fetchAll();

// Últimos pagos
$pagos_stmt = $db->query("SELECT p.*, s.nombre, s.apellido, s.dni FROM pagos p JOIN socios s ON p.socio_id = s.id ORDER BY p.fecha_pago DESC LIMIT 20");
$pagos = $pagos_stmt->fetchAll();
?>

<div class="page-header" style="display: flex; align-items: center; justify-content: space-between;">
    <div>
        <h1>Pagos</h1>
        <p>Registro de pagos y cuotas</p>
    </div>
    <div style="display: flex; gap: 10px;">
        <a href="/admin/exportar.php?tipo=pagos" class="btn btn-outline" style="width: auto; padding: 10px 18px;">
            <i class="ti ti-download"></i> Exportar CSV
        </a>
        <button class="btn btn-primary" onclick="openModal('modalNuevoPago')" style="width: auto;">
            <i class="ti ti-plus"></i> Registrar pago
        </button>
    </div>
</div>

<?php if ($mensaje): ?>
    <div style="background: rgba(34,197,94,0.1); border: 1px solid rgba(34,197,94,0.3); border-radius: 12px; padding: 14px 20px; margin-bottom: 20px; color: var(--success); font-size: 0.9rem;">
        <?= e($mensaje) ?>
    </div>
<?php endif; ?>

<!-- Tabla de pagos -->
<div class="table-container">
    <div class="table-header">
        <h2>Últimos pagos</h2>
    </div>
    <table>
        <thead>
            <tr>
                <th>Socio</th>
                <th>DNI</th>
                <th>Monto</th>
                <th>Método</th>
                <th>Estado</th>
                <th>Fecha</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($pagos)): ?>
                <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 40px;">Sin pagos registrados</td></tr>
            <?php else: ?>
                <?php foreach ($pagos as $pago): ?>
                    <tr>
                        <td><?= e($pago['nombre'] . ' ' . $pago['apellido']) ?></td>
                        <td><?= e($pago['dni']) ?></td>
                        <td style="font-weight: 600;">$<?= number_format($pago['monto'], 0, ',', '.') ?></td>
                        <td><span class="badge badge-info"><?= $pago['metodo_pago'] === 'mercadopago' ? 'MercadoPago' : 'Efectivo' ?></span></td>
                        <td><span class="badge <?= $pago['estado'] === 'completado' ? 'badge-success' : 'badge-warning' ?>"><?= ucfirst($pago['estado']) ?></span></td>
                        <td><?= date('d/m/Y H:i', strtotime($pago['fecha_pago'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal: Nuevo pago -->
<div class="modal-backdrop" id="modalNuevoPago">
    <div class="modal">
        <div class="modal-header">
            <h2>Registrar pago</h2>
            <button class="modal-close" onclick="closeModal('modalNuevoPago')">&times;</button>
        </div>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="accion" value="nuevo_pago">
            <div class="form-group">
                <label>Socio</label>
                <select name="socio_id" class="form-control" id="pago_socio" required onchange="actualizarMontoPago()">
                    <option value="">Seleccionar socio...</option>
                    <?php foreach ($socios as $s): ?>
                        <option value="<?= $s['id'] ?>" data-monto="<?= $s['monto_cuota'] ?>" data-estado="<?= $s['estado_pago'] ?>">
                            <?= e($s['apellido'] . ', ' . $s['nombre']) ?> (DNI: <?= e($s['dni']) ?>) - $<?= number_format($s['monto_cuota'], 0, ',', '.') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Monto a pagar</label>
                <div id="pago_monto_display" style="font-size: 1.5rem; font-weight: 700; color: var(--primary); padding: 12px 0;">$0</div>
            </div>
            <div class="form-group">
                <label>Método de pago</label>
                <select name="metodo_pago" class="form-control" required>
                    <option value="efectivo">Efectivo</option>
                    <option value="mercadopago">MercadoPago</option>
                </select>
            </div>
            <div style="display: flex; gap: 12px; margin-top: 8px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalNuevoPago')" style="flex: 1;">Cancelar</button>
                <button type="submit" class="btn btn-primary" style="flex: 1;">Registrar pago</button>
            </div>
        </form>
    </div>
</div>

<script>
function actualizarMontoPago() {
    const select = document.getElementById('pago_socio');
    const option = select.options[select.selectedIndex];
    const monto = option.dataset.monto || 0;
    document.getElementById('pago_monto_display').textContent = '$' + Number(monto).toLocaleString('es-AR');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
