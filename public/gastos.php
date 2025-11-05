<?php
/**
 * Gestión de Gastos
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/Auth.php';

Auth::require();

require_once __DIR__ . '/../src/Models/Gasto.php';
require_once __DIR__ . '/../src/Models/Tercero.php';
require_once __DIR__ . '/../src/Models/Categoria.php';
require_once __DIR__ . '/../src/Models/Model.php';

$empresaId = 1;
$usuarioId = Auth::userId();

$gastoModel = new Gasto();
$terceroModel = new Tercero();
$categoriaModel = new Categoria();

// Obtener conceptos de retención
$db = Database::getInstance();
$conceptosRetencion = $db->query("SELECT * FROM conceptos_retencion WHERE activo = 1 ORDER BY nombre");

$mensaje = '';
$error = '';

$accion = $_GET['accion'] ?? 'listar';
$id = $_GET['id'] ?? null;

// Crear o editar gasto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($accion, ['crear', 'editar'])) {
    $data = [
        'empresa_id' => $empresaId,
        'tercero_id' => $_POST['tercero_id'] ?: null,
        'categoria_id' => $_POST['categoria_id'] ?: null,
        'fecha' => $_POST['fecha'],
        'concepto' => $_POST['concepto'],
        'descripcion' => $_POST['descripcion'] ?? '',
        'subtotal' => floatval($_POST['subtotal']),
        'iva_porcentaje' => floatval($_POST['iva_porcentaje']),
        'iva' => floatval($_POST['iva']),
        'retencion_fuente' => floatval($_POST['retencion_fuente'] ?? 0),
        'concepto_retencion_id' => $_POST['concepto_retencion_id'] ?: null,
        'retencion_iva' => floatval($_POST['retencion_iva'] ?? 0),
        'retencion_ica' => floatval($_POST['retencion_ica'] ?? 0),
        'total' => floatval($_POST['total']),
        'numero_factura' => $_POST['numero_factura'] ?? '',
        'forma_pago' => $_POST['forma_pago'],
        'estado' => $_POST['estado'],
        'fecha_pago' => $_POST['fecha_pago'] ?: null,
        'cuenta_banco' => $_POST['cuenta_banco'] ?? '',
        'tipo_gasto' => $_POST['tipo_gasto'],
        'deducible' => isset($_POST['deducible']) ? 1 : 0,
        'observaciones' => $_POST['observaciones'] ?? '',
        'usuario_id' => $usuarioId
    ];

    if ($accion === 'crear') {
        $gastoId = $gastoModel->registrar($data);
        if ($gastoId) {
            $mensaje = 'Gasto registrado exitosamente';
        } else {
            $error = 'Error al registrar el gasto';
        }
    } else {
        if ($gastoModel->update($id, $data)) {
            $mensaje = 'Gasto actualizado exitosamente';
        } else {
            $error = 'Error al actualizar el gasto';
        }
    }
}

// Eliminar gasto
if ($accion === 'eliminar' && $id) {
    if ($gastoModel->delete($id)) {
        $mensaje = 'Gasto eliminado exitosamente';
    } else {
        $error = 'Error al eliminar el gasto';
    }
    $accion = 'listar';
}

// Marcar como pagado
if ($accion === 'marcar_pagado' && $id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $fechaPago = $_POST['fecha_pago'];
    if ($gastoModel->marcarPagado($id, $fechaPago, $usuarioId)) {
        $mensaje = 'Gasto marcado como pagado';
    } else {
        $error = 'Error al marcar como pagado';
    }
    $accion = 'listar';
}

// Obtener datos para formulario
$proveedores = $terceroModel->getProveedores();
$categorias = $categoriaModel->getGastos();

// Obtener gasto para editar
$gasto = null;
if ($accion === 'editar' && $id) {
    $gasto = $gastoModel->getById($id);
}

// Filtros para listado
$fechaInicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fechaFin = $_GET['fecha_fin'] ?? date('Y-m-t');
$estado = $_GET['estado'] ?? '';

// Obtener gastos
$gastos = $gastoModel->getConDetalles($empresaId, $fechaInicio, $fechaFin, $estado ?: null);
$totales = $gastoModel->getTotales($empresaId, $fechaInicio, $fechaFin);

$pageTitle = 'Gestión de Gastos';
?>

<?php include __DIR__ . '/../src/Views/layout_header.php'; ?>

<div class="page-header">
    <h1><?php echo $pageTitle; ?></h1>
    <?php if ($accion === 'listar'): ?>
        <a href="?accion=crear" class="btn btn-primary">+ Nuevo Gasto</a>
    <?php endif; ?>
</div>

<?php if ($mensaje): ?>
    <div class="alert alert-success"><?php echo h($mensaje); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo h($error); ?></div>
<?php endif; ?>

<?php if ($accion === 'listar'): ?>
    <!-- Filtros -->
    <div class="card">
        <div class="card-body">
            <form method="GET" class="form-row">
                <div class="form-group">
                    <label>Fecha Inicio</label>
                    <input type="date" name="fecha_inicio" value="<?php echo h($fechaInicio); ?>">
                </div>
                <div class="form-group">
                    <label>Fecha Fin</label>
                    <input type="date" name="fecha_fin" value="<?php echo h($fechaFin); ?>">
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="estado">
                        <option value="">Todos</option>
                        <option value="pendiente" <?php echo $estado === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="pagado" <?php echo $estado === 'pagado' ? 'selected' : ''; ?>>Pagado</option>
                        <option value="anulado" <?php echo $estado === 'anulado' ? 'selected' : ''; ?>>Anulado</option>
                    </select>
                </div>
                <div class="form-group" style="align-self: flex-end;">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Totales -->
    <div class="kpi-grid" style="grid-template-columns: repeat(5, 1fr);">
        <div class="kpi-card kpi-danger">
            <div class="kpi-label">Total Gastos</div>
            <div class="kpi-value"><?php echo formatMoney($totales['total'] ?? 0); ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Pagados</div>
            <div class="kpi-value"><?php echo formatMoney($totales['pagado'] ?? 0); ?></div>
        </div>
        <div class="kpi-card kpi-warning">
            <div class="kpi-label">Pendientes</div>
            <div class="kpi-value"><?php echo formatMoney($totales['pendiente'] ?? 0); ?></div>
        </div>
        <div class="kpi-card kpi-success">
            <div class="kpi-label">Deducibles</div>
            <div class="kpi-value"><?php echo formatMoney($totales['deducible'] ?? 0); ?></div>
        </div>
        <div class="kpi-card kpi-info">
            <div class="kpi-label">Cantidad</div>
            <div class="kpi-value"><?php echo $totales['cantidad'] ?? 0; ?></div>
        </div>
    </div>

    <!-- Lista de Gastos -->
    <div class="card">
        <div class="card-header">
            <h3>Gastos Registrados</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Proveedor</th>
                            <th>Concepto</th>
                            <th>Tipo</th>
                            <th class="text-right">Subtotal</th>
                            <th class="text-right">IVA</th>
                            <th class="text-right">Total</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($gastos)): ?>
                            <tr>
                                <td colspan="9" class="text-center">No hay gastos registrados</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($gastos as $gasto_item): ?>
                                <tr>
                                    <td><?php echo formatDate($gasto_item['fecha']); ?></td>
                                    <td><?php echo h($gasto_item['tercero_nombre'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php echo h($gasto_item['concepto']); ?>
                                        <?php if ($gasto_item['deducible']): ?>
                                            <span class="badge badge-success" style="font-size:10px;">Deducible</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small><?php echo h(ucfirst(str_replace('_', ' ', $gasto_item['tipo_gasto']))); ?></small></td>
                                    <td class="text-right"><?php echo formatMoney($gasto_item['subtotal']); ?></td>
                                    <td class="text-right"><?php echo formatMoney($gasto_item['iva']); ?></td>
                                    <td class="text-right"><strong><?php echo formatMoney($gasto_item['total']); ?></strong></td>
                                    <td>
                                        <?php
                                        $badgeClass = 'badge-warning';
                                        if ($gasto_item['estado'] === 'pagado') $badgeClass = 'badge-success';
                                        if ($gasto_item['estado'] === 'anulado') $badgeClass = 'badge-danger';
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?>"><?php echo h($gasto_item['estado']); ?></span>
                                    </td>
                                    <td>
                                        <a href="?accion=editar&id=<?php echo $gasto_item['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                        <?php if ($gasto_item['estado'] === 'pendiente'): ?>
                                            <button onclick="marcarPagado(<?php echo $gasto_item['id']; ?>)" class="btn btn-sm btn-success">Pagar</button>
                                        <?php endif; ?>
                                        <a href="?accion=eliminar&id=<?php echo $gasto_item['id']; ?>"
                                           onclick="return confirm('¿Eliminar este gasto?')"
                                           class="btn btn-sm btn-danger">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif (in_array($accion, ['crear', 'editar'])): ?>
    <!-- Formulario de Gasto -->
    <div class="card">
        <div class="card-header">
            <h3><?php echo $accion === 'crear' ? 'Nuevo Gasto' : 'Editar Gasto'; ?></h3>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="fecha">Fecha *</label>
                        <input type="date" id="fecha" name="fecha" required
                               value="<?php echo h($gasto['fecha'] ?? date('Y-m-d')); ?>">
                    </div>
                    <div class="form-group">
                        <label for="numero_factura">Número de Factura</label>
                        <input type="text" id="numero_factura" name="numero_factura"
                               value="<?php echo h($gasto['numero_factura'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="tercero_id">Proveedor</label>
                        <select id="tercero_id" name="tercero_id">
                            <option value="">Seleccionar proveedor...</option>
                            <?php foreach ($proveedores as $proveedor): ?>
                                <option value="<?php echo $proveedor['id']; ?>"
                                    <?php echo ($gasto['tercero_id'] ?? '') == $proveedor['id'] ? 'selected' : ''; ?>>
                                    <?php echo h($proveedor['nombre'] . ' - ' . $proveedor['numero_documento']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="categoria_id">Categoría *</label>
                        <select id="categoria_id" name="categoria_id" required>
                            <option value="">Seleccionar categoría...</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"
                                    <?php echo ($gasto['categoria_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo h($cat['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="concepto">Concepto *</label>
                    <input type="text" id="concepto" name="concepto" required
                           value="<?php echo h($gasto['concepto'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion"><?php echo h($gasto['descripcion'] ?? ''); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="tipo_gasto">Tipo de Gasto *</label>
                        <select id="tipo_gasto" name="tipo_gasto" required>
                            <option value="operacional" <?php echo ($gasto['tipo_gasto'] ?? 'operacional') === 'operacional' ? 'selected' : ''; ?>>Operacional</option>
                            <option value="no_operacional" <?php echo ($gasto['tipo_gasto'] ?? '') === 'no_operacional' ? 'selected' : ''; ?>>No Operacional</option>
                            <option value="financiero" <?php echo ($gasto['tipo_gasto'] ?? '') === 'financiero' ? 'selected' : ''; ?>>Financiero</option>
                            <option value="fiscal" <?php echo ($gasto['tipo_gasto'] ?? '') === 'fiscal' ? 'selected' : ''; ?>>Fiscal</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="deducible" value="1"
                                <?php echo ($gasto['deducible'] ?? 1) ? 'checked' : ''; ?>>
                            Deducible de impuestos
                        </label>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="subtotal">Subtotal *</label>
                        <input type="number" id="subtotal" name="subtotal" step="0.01" required
                               value="<?php echo $gasto['subtotal'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="iva_porcentaje">IVA % *</label>
                        <select id="iva_porcentaje" name="iva_porcentaje" required>
                            <option value="0" <?php echo ($gasto['iva_porcentaje'] ?? 0) == 0 ? 'selected' : ''; ?>>Excluido (0%)</option>
                            <option value="5" <?php echo ($gasto['iva_porcentaje'] ?? 0) == 5 ? 'selected' : ''; ?>>Reducido (5%)</option>
                            <option value="19" <?php echo ($gasto['iva_porcentaje'] ?? 19) == 19 ? 'selected' : ''; ?>>General (19%)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="iva">IVA</label>
                        <input type="number" id="iva" name="iva" step="0.01" readonly
                               value="<?php echo $gasto['iva'] ?? ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="concepto_retencion_id">Concepto Retención</label>
                        <select id="concepto_retencion_id" name="concepto_retencion_id">
                            <option value="">Ninguno</option>
                            <?php foreach ($conceptosRetencion as $cr): ?>
                                <option value="<?php echo $cr['id']; ?>"
                                    data-porcentaje="<?php echo $cr['porcentaje_general']; ?>"
                                    <?php echo ($gasto['concepto_retencion_id'] ?? '') == $cr['id'] ? 'selected' : ''; ?>>
                                    <?php echo h($cr['nombre'] . ' - ' . $cr['porcentaje_general'] . '%'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="retencion_fuente">Retención Fuente</label>
                        <input type="number" id="retencion_fuente" name="retencion_fuente" step="0.01"
                               value="<?php echo $gasto['retencion_fuente'] ?? '0'; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="total">Total *</label>
                    <input type="number" id="total" name="total" step="0.01" required readonly
                           value="<?php echo $gasto['total'] ?? ''; ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="forma_pago">Forma de Pago *</label>
                        <select id="forma_pago" name="forma_pago" required>
                            <option value="efectivo" <?php echo ($gasto['forma_pago'] ?? '') === 'efectivo' ? 'selected' : ''; ?>>Efectivo</option>
                            <option value="transferencia" <?php echo ($gasto['forma_pago'] ?? 'transferencia') === 'transferencia' ? 'selected' : ''; ?>>Transferencia</option>
                            <option value="cheque" <?php echo ($gasto['forma_pago'] ?? '') === 'cheque' ? 'selected' : ''; ?>>Cheque</option>
                            <option value="tarjeta" <?php echo ($gasto['forma_pago'] ?? '') === 'tarjeta' ? 'selected' : ''; ?>>Tarjeta</option>
                            <option value="credito" <?php echo ($gasto['forma_pago'] ?? '') === 'credito' ? 'selected' : ''; ?>>Crédito</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cuenta_banco">Cuenta/Banco</label>
                        <input type="text" id="cuenta_banco" name="cuenta_banco"
                               value="<?php echo h($gasto['cuenta_banco'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="estado">Estado *</label>
                        <select id="estado" name="estado" required>
                            <option value="pendiente" <?php echo ($gasto['estado'] ?? 'pendiente') === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="pagado" <?php echo ($gasto['estado'] ?? '') === 'pagado' ? 'selected' : ''; ?>>Pagado</option>
                            <option value="anulado" <?php echo ($gasto['estado'] ?? '') === 'anulado' ? 'selected' : ''; ?>>Anulado</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="fecha_pago">Fecha de Pago</label>
                        <input type="date" id="fecha_pago" name="fecha_pago"
                               value="<?php echo h($gasto['fecha_pago'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="observaciones">Observaciones</label>
                    <textarea id="observaciones" name="observaciones"><?php echo h($gasto['observaciones'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $accion === 'crear' ? 'Registrar Gasto' : 'Actualizar Gasto'; ?>
                    </button>
                    <a href="?accion=listar" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Modal para marcar como pagado -->
<div id="modalPago" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999;">
    <div style="background:white; max-width:400px; margin:100px auto; padding:30px; border-radius:8px;">
        <h3>Marcar como Pagado</h3>
        <form id="formPago" method="POST">
            <div class="form-group">
                <label>Fecha de Pago</label>
                <input type="date" name="fecha_pago" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <button type="submit" class="btn btn-success">Confirmar Pago</button>
            <button type="button" onclick="cerrarModal()" class="btn btn-secondary">Cancelar</button>
        </form>
    </div>
</div>

<script>
function marcarPagado(id) {
    document.getElementById('formPago').action = '?accion=marcar_pagado&id=' + id;
    document.getElementById('modalPago').style.display = 'block';
}

function cerrarModal() {
    document.getElementById('modalPago').style.display = 'none';
}

// Calcular retención automáticamente
document.getElementById('concepto_retencion_id')?.addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    const porcentaje = parseFloat(option.dataset.porcentaje || 0);
    const subtotal = parseFloat(document.getElementById('subtotal').value || 0);

    if (porcentaje > 0 && subtotal > 0) {
        const retencion = (subtotal * porcentaje) / 100;
        document.getElementById('retencion_fuente').value = retencion.toFixed(2);
        calcularTotales();
    }
});
</script>

<?php include __DIR__ . '/../src/Views/layout_footer.php'; ?>
