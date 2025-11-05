<?php
/**
 * Gestión de Ingresos
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/Auth.php';

Auth::require();

require_once __DIR__ . '/../src/Models/Ingreso.php';
require_once __DIR__ . '/../src/Models/Tercero.php';
require_once __DIR__ . '/../src/Models/Categoria.php';
require_once __DIR__ . '/../src/Models/Documento.php';

$empresaId = 1;
$usuarioId = Auth::userId();

$ingresoModel = new Ingreso();
$terceroModel = new Tercero();
$categoriaModel = new Categoria();
$documentoModel = new Documento();

$mensaje = '';
$error = '';

// Procesar acciones
$accion = $_GET['accion'] ?? 'listar';
$id = $_GET['id'] ?? null;

// Crear o editar ingreso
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
        'retencion_iva' => floatval($_POST['retencion_iva'] ?? 0),
        'retencion_ica' => floatval($_POST['retencion_ica'] ?? 0),
        'total' => floatval($_POST['total']),
        'numero_factura' => $_POST['numero_factura'] ?? '',
        'forma_pago' => $_POST['forma_pago'],
        'estado' => $_POST['estado'],
        'fecha_pago' => $_POST['fecha_pago'] ?: null,
        'cuenta_banco' => $_POST['cuenta_banco'] ?? '',
        'observaciones' => $_POST['observaciones'] ?? '',
        'usuario_id' => $usuarioId
    ];

    if ($accion === 'crear') {
        $ingresoId = $ingresoModel->registrar($data);
        if ($ingresoId) {
            // Subir documento si existe
            if (!empty($_FILES['documento']['name'])) {
                try {
                    $documentoModel->subirDocumento($_FILES['documento'], [
                        'empresa_id' => $empresaId,
                        'tipo_documento' => 'factura_venta',
                        'referencia_tipo' => 'ingreso',
                        'referencia_id' => $ingresoId,
                        'descripcion' => 'Factura de venta',
                        'usuario_id' => $usuarioId
                    ]);
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
            }
            $mensaje = 'Ingreso registrado exitosamente';
        } else {
            $error = 'Error al registrar el ingreso';
        }
    } else {
        if ($ingresoModel->update($id, $data)) {
            $mensaje = 'Ingreso actualizado exitosamente';
        } else {
            $error = 'Error al actualizar el ingreso';
        }
    }
}

// Eliminar ingreso
if ($accion === 'eliminar' && $id) {
    if ($ingresoModel->delete($id)) {
        $mensaje = 'Ingreso eliminado exitosamente';
    } else {
        $error = 'Error al eliminar el ingreso';
    }
    $accion = 'listar';
}

// Marcar como pagado
if ($accion === 'marcar_pagado' && $id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $fechaPago = $_POST['fecha_pago'];
    if ($ingresoModel->marcarPagado($id, $fechaPago, $usuarioId)) {
        $mensaje = 'Ingreso marcado como pagado';
    } else {
        $error = 'Error al marcar como pagado';
    }
    $accion = 'listar';
}

// Obtener datos para formulario
$clientes = $terceroModel->getClientes();
$categorias = $categoriaModel->getIngresos();

// Obtener ingreso para editar
$ingreso = null;
if ($accion === 'editar' && $id) {
    $ingreso = $ingresoModel->getById($id);
}

// Filtros para listado
$fechaInicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fechaFin = $_GET['fecha_fin'] ?? date('Y-m-t');
$estado = $_GET['estado'] ?? '';

// Obtener ingresos
$ingresos = $ingresoModel->getConDetalles($empresaId, $fechaInicio, $fechaFin, $estado ?: null);
$totales = $ingresoModel->getTotales($empresaId, $fechaInicio, $fechaFin);

$pageTitle = 'Gestión de Ingresos';
?>

<?php include __DIR__ . '/../src/Views/layout_header.php'; ?>

<div class="page-header">
    <h1><?php echo $pageTitle; ?></h1>
    <?php if ($accion === 'listar'): ?>
        <a href="?accion=crear" class="btn btn-primary">+ Nuevo Ingreso</a>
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
    <div class="kpi-grid" style="grid-template-columns: repeat(4, 1fr);">
        <div class="kpi-card">
            <div class="kpi-label">Total Ingresos</div>
            <div class="kpi-value"><?php echo formatMoney($totales['total'] ?? 0); ?></div>
        </div>
        <div class="kpi-card kpi-success">
            <div class="kpi-label">Pagados</div>
            <div class="kpi-value"><?php echo formatMoney($totales['pagado'] ?? 0); ?></div>
        </div>
        <div class="kpi-card kpi-warning">
            <div class="kpi-label">Pendientes</div>
            <div class="kpi-value"><?php echo formatMoney($totales['pendiente'] ?? 0); ?></div>
        </div>
        <div class="kpi-card kpi-info">
            <div class="kpi-label">Cantidad</div>
            <div class="kpi-value"><?php echo $totales['cantidad'] ?? 0; ?></div>
        </div>
    </div>

    <!-- Lista de Ingresos -->
    <div class="card">
        <div class="card-header">
            <h3>Ingresos Registrados</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th>Concepto</th>
                            <th>Factura</th>
                            <th class="text-right">Subtotal</th>
                            <th class="text-right">IVA</th>
                            <th class="text-right">Retenciones</th>
                            <th class="text-right">Total</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ingresos)): ?>
                            <tr>
                                <td colspan="10" class="text-center">No hay ingresos registrados</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ingresos as $ing): ?>
                                <tr>
                                    <td><?php echo formatDate($ing['fecha']); ?></td>
                                    <td><?php echo h($ing['tercero_nombre'] ?? 'N/A'); ?></td>
                                    <td><?php echo h($ing['concepto']); ?></td>
                                    <td><?php echo h($ing['numero_factura'] ?: '-'); ?></td>
                                    <td class="text-right"><?php echo formatMoney($ing['subtotal']); ?></td>
                                    <td class="text-right"><?php echo formatMoney($ing['iva']); ?></td>
                                    <td class="text-right">
                                        <?php
                                        $retenciones = $ing['retencion_fuente'] + $ing['retencion_iva'] + $ing['retencion_ica'];
                                        echo formatMoney($retenciones);
                                        ?>
                                    </td>
                                    <td class="text-right"><strong><?php echo formatMoney($ing['total']); ?></strong></td>
                                    <td>
                                        <?php
                                        $badgeClass = 'badge-warning';
                                        if ($ing['estado'] === 'pagado') $badgeClass = 'badge-success';
                                        if ($ing['estado'] === 'anulado') $badgeClass = 'badge-danger';
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?>"><?php echo h($ing['estado']); ?></span>
                                    </td>
                                    <td>
                                        <a href="?accion=editar&id=<?php echo $ing['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                        <?php if ($ing['estado'] === 'pendiente'): ?>
                                            <button onclick="marcarPagado(<?php echo $ing['id']; ?>)" class="btn btn-sm btn-success">Pagar</button>
                                        <?php endif; ?>
                                        <a href="?accion=eliminar&id=<?php echo $ing['id']; ?>"
                                           onclick="return confirm('¿Eliminar este ingreso?')"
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
    <!-- Formulario de Ingreso -->
    <div class="card">
        <div class="card-header">
            <h3><?php echo $accion === 'crear' ? 'Nuevo Ingreso' : 'Editar Ingreso'; ?></h3>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="fecha">Fecha *</label>
                        <input type="date" id="fecha" name="fecha" required
                               value="<?php echo h($ingreso['fecha'] ?? date('Y-m-d')); ?>">
                    </div>
                    <div class="form-group">
                        <label for="numero_factura">Número de Factura</label>
                        <input type="text" id="numero_factura" name="numero_factura"
                               value="<?php echo h($ingreso['numero_factura'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="tercero_id">Cliente</label>
                        <select id="tercero_id" name="tercero_id">
                            <option value="">Seleccionar cliente...</option>
                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?php echo $cliente['id']; ?>"
                                    <?php echo ($ingreso['tercero_id'] ?? '') == $cliente['id'] ? 'selected' : ''; ?>>
                                    <?php echo h($cliente['nombre'] . ' - ' . $cliente['numero_documento']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="categoria_id">Categoría</label>
                        <select id="categoria_id" name="categoria_id">
                            <option value="">Seleccionar categoría...</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"
                                    <?php echo ($ingreso['categoria_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo h($cat['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="concepto">Concepto *</label>
                    <input type="text" id="concepto" name="concepto" required
                           value="<?php echo h($ingreso['concepto'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion"><?php echo h($ingreso['descripcion'] ?? ''); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="subtotal">Subtotal *</label>
                        <input type="number" id="subtotal" name="subtotal" step="0.01" required
                               value="<?php echo $ingreso['subtotal'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="iva_porcentaje">IVA % *</label>
                        <select id="iva_porcentaje" name="iva_porcentaje" required>
                            <option value="0" <?php echo ($ingreso['iva_porcentaje'] ?? 0) == 0 ? 'selected' : ''; ?>>Excluido (0%)</option>
                            <option value="5" <?php echo ($ingreso['iva_porcentaje'] ?? 0) == 5 ? 'selected' : ''; ?>>Reducido (5%)</option>
                            <option value="19" <?php echo ($ingreso['iva_porcentaje'] ?? 19) == 19 ? 'selected' : ''; ?>>General (19%)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="iva">IVA</label>
                        <input type="number" id="iva" name="iva" step="0.01" readonly
                               value="<?php echo $ingreso['iva'] ?? ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="retencion_fuente">Retención Fuente</label>
                        <input type="number" id="retencion_fuente" name="retencion_fuente" step="0.01"
                               value="<?php echo $ingreso['retencion_fuente'] ?? '0'; ?>">
                    </div>
                    <div class="form-group">
                        <label for="retencion_iva">Retención IVA</label>
                        <input type="number" id="retencion_iva" name="retencion_iva" step="0.01"
                               value="<?php echo $ingreso['retencion_iva'] ?? '0'; ?>">
                    </div>
                    <div class="form-group">
                        <label for="retencion_ica">Retención ICA</label>
                        <input type="number" id="retencion_ica" name="retencion_ica" step="0.01"
                               value="<?php echo $ingreso['retencion_ica'] ?? '0'; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="total">Total *</label>
                    <input type="number" id="total" name="total" step="0.01" required readonly
                           value="<?php echo $ingreso['total'] ?? ''; ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="forma_pago">Forma de Pago *</label>
                        <select id="forma_pago" name="forma_pago" required>
                            <option value="efectivo" <?php echo ($ingreso['forma_pago'] ?? '') === 'efectivo' ? 'selected' : ''; ?>>Efectivo</option>
                            <option value="transferencia" <?php echo ($ingreso['forma_pago'] ?? '') === 'transferencia' ? 'selected' : ''; ?>>Transferencia</option>
                            <option value="cheque" <?php echo ($ingreso['forma_pago'] ?? '') === 'cheque' ? 'selected' : ''; ?>>Cheque</option>
                            <option value="tarjeta" <?php echo ($ingreso['forma_pago'] ?? '') === 'tarjeta' ? 'selected' : ''; ?>>Tarjeta</option>
                            <option value="credito" <?php echo ($ingreso['forma_pago'] ?? '') === 'credito' ? 'selected' : ''; ?>>Crédito</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cuenta_banco">Cuenta/Banco</label>
                        <input type="text" id="cuenta_banco" name="cuenta_banco"
                               value="<?php echo h($ingreso['cuenta_banco'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="estado">Estado *</label>
                        <select id="estado" name="estado" required>
                            <option value="pendiente" <?php echo ($ingreso['estado'] ?? 'pendiente') === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="pagado" <?php echo ($ingreso['estado'] ?? '') === 'pagado' ? 'selected' : ''; ?>>Pagado</option>
                            <option value="anulado" <?php echo ($ingreso['estado'] ?? '') === 'anulado' ? 'selected' : ''; ?>>Anulado</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="fecha_pago">Fecha de Pago</label>
                        <input type="date" id="fecha_pago" name="fecha_pago"
                               value="<?php echo h($ingreso['fecha_pago'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="observaciones">Observaciones</label>
                    <textarea id="observaciones" name="observaciones"><?php echo h($ingreso['observaciones'] ?? ''); ?></textarea>
                </div>

                <?php if ($accion === 'crear'): ?>
                    <div class="form-group">
                        <label for="documento">Adjuntar Factura (PDF, JPG, PNG - Máx 5MB)</label>
                        <input type="file" id="documento" name="documento" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $accion === 'crear' ? 'Registrar Ingreso' : 'Actualizar Ingreso'; ?>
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
            <input type="hidden" name="accion" value="marcar_pagado">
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
</script>

<?php include __DIR__ . '/../src/Views/layout_footer.php'; ?>
