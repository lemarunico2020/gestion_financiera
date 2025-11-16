<?php
/**
 * Gestión de Impuestos
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/Auth.php';

Auth::require();

require_once __DIR__ . '/../src/Models/Impuesto.php';

$empresaId = 1;
$usuarioId = Auth::userId();
$impuestoModel = new Impuesto();

$mensaje = '';
$error = '';

$accion = $_GET['accion'] ?? 'listar';

// Calcular IVA del período
if ($accion === 'calcular_iva' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $periodo = $_POST['periodo'];
    $calculo = $impuestoModel->calcularIVAPeriodo($empresaId, $periodo);

    if ($impuestoModel->generarImpuesto($empresaId, 'iva', $periodo, $usuarioId)) {
        $mensaje = "IVA calculado para el período $periodo: " . formatMoney($calculo['iva_por_pagar']);
    } else {
        $error = 'Error al generar el impuesto';
    }
    $accion = 'listar';
}

// Calcular retención del período
if ($accion === 'calcular_retencion' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $periodo = $_POST['periodo'];
    $calculo = $impuestoModel->calcularRetencionFuentePeriodo($empresaId, $periodo);

    if ($impuestoModel->generarImpuesto($empresaId, 'retencion_fuente', $periodo, $usuarioId)) {
        $mensaje = "Retención calculada para el período $periodo: " . formatMoney($calculo['retencion_practicada']);
    } else {
        $error = 'Error al generar la retención';
    }
    $accion = 'listar';
}

// Registrar pago
if ($accion === 'pagar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $valor = floatval($_POST['valor_pagado']);
    $fechaPago = $_POST['fecha_pago'];
    $numeroRecibo = $_POST['numero_recibo'] ?? null;

    if ($impuestoModel->registrarPago($id, $valor, $fechaPago, $numeroRecibo)) {
        $mensaje = 'Pago registrado exitosamente';
    } else {
        $error = 'Error al registrar el pago';
    }
    $accion = 'listar';
}

// Obtener impuestos
$impuestos = $impuestoModel->getImpuestos($empresaId);
$impuestosPendientes = $impuestoModel->getImpuestosPendientes($empresaId);

// Marcar extemporáneos
$impuestoModel->marcarExtemporaneos($empresaId);

$pageTitle = 'Gestión de Impuestos';
?>

<?php include __DIR__ . '/../src/Views/layout_header.php'; ?>

<div class="page-header">
    <h1><?php echo $pageTitle; ?></h1>
    <div>
        <button onclick="mostrarCalcularIVA()" class="btn btn-primary">Calcular IVA</button>
        <button onclick="mostrarCalcularRetencion()" class="btn btn-secondary">Calcular Retención</button>
    </div>
</div>

<?php if ($mensaje): ?>
    <div class="alert alert-success"><?php echo h($mensaje); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo h($error); ?></div>
<?php endif; ?>

<!-- Alertas de Impuestos Pendientes -->
<?php if (!empty($impuestosPendientes)): ?>
    <div class="alert alert-warning">
        <strong>⚠️ Tienes <?php echo count($impuestosPendientes); ?> impuestos pendientes de pago</strong>
        <ul>
            <?php foreach (array_slice($impuestosPendientes, 0, 3) as $imp): ?>
                <li>
                    <?php echo h(ucfirst(str_replace('_', ' ', $imp['tipo_impuesto']))); ?> -
                    Período: <?php echo h($imp['periodo']); ?> -
                    Fecha límite: <?php echo formatDate($imp['fecha_limite']); ?> -
                    Saldo: <?php echo formatMoney($imp['saldo']); ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Lista de Impuestos -->
<div class="card">
    <div class="card-header">
        <h3>Declaraciones y Pagos</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tipo Impuesto</th>
                        <th>Período</th>
                        <th>Fecha Límite</th>
                        <th class="text-right">Base Gravable</th>
                        <th class="text-right">Valor Impuesto</th>
                        <th class="text-right">Valor Pagado</th>
                        <th class="text-right">Saldo</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($impuestos)): ?>
                        <tr>
                            <td colspan="9" class="text-center">No hay impuestos registrados</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($impuestos as $imp): ?>
                            <?php
                            $vencido = strtotime($imp['fecha_limite']) < time() && $imp['estado'] !== 'pagado';
                            $badgeClass = 'badge-warning';
                            if ($imp['estado'] === 'pagado') $badgeClass = 'badge-success';
                            if ($imp['estado'] === 'extemporaneo' || $vencido) $badgeClass = 'badge-danger';
                            ?>
                            <tr class="<?php echo $vencido ? 'bg-danger-light' : ''; ?>">
                                <td><?php echo h(ucfirst(str_replace('_', ' ', $imp['tipo_impuesto']))); ?></td>
                                <td><?php echo h($imp['periodo']); ?></td>
                                <td>
                                    <?php echo formatDate($imp['fecha_limite']); ?>
                                    <?php if ($vencido): ?>
                                        <span class="badge badge-danger" style="font-size:10px;">VENCIDO</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right"><?php echo formatMoney($imp['base_gravable']); ?></td>
                                <td class="text-right"><strong><?php echo formatMoney($imp['valor_impuesto']); ?></strong></td>
                                <td class="text-right"><?php echo formatMoney($imp['valor_pagado']); ?></td>
                                <td class="text-right"><strong><?php echo formatMoney($imp['saldo']); ?></strong></td>
                                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo h($imp['estado']); ?></span></td>
                                <td>
                                    <?php if ($imp['saldo'] > 0): ?>
                                        <button onclick="mostrarPago(<?php echo $imp['id']; ?>, <?php echo $imp['saldo']; ?>)"
                                                class="btn btn-sm btn-success">Pagar</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Calcular IVA -->
<div id="modalCalcularIVA" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999;">
    <div style="background:white; max-width:500px; margin:100px auto; padding:30px; border-radius:8px;">
        <h3>Calcular IVA del Período</h3>
        <form method="POST" action="?accion=calcular_iva">
            <div class="form-group">
                <label>Período (AAAAMMM)</label>
                <input type="month" name="periodo" value="<?php echo date('Y-m'); ?>" required>
                <small>El IVA en Colombia se declara bimestralmente</small>
            </div>
            <button type="submit" class="btn btn-primary">Calcular y Generar</button>
            <button type="button" onclick="cerrarModal('modalCalcularIVA')" class="btn btn-secondary">Cancelar</button>
        </form>
    </div>
</div>

<!-- Modal Calcular Retención -->
<div id="modalCalcularRetencion" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999;">
    <div style="background:white; max-width:500px; margin:100px auto; padding:30px; border-radius:8px;">
        <h3>Calcular Retención en la Fuente</h3>
        <form method="POST" action="?accion=calcular_retencion">
            <div class="form-group">
                <label>Período (AAAAMM)</label>
                <input type="month" name="periodo" value="<?php echo date('Y-m'); ?>" required>
                <small>La retención se declara mensualmente</small>
            </div>
            <button type="submit" class="btn btn-primary">Calcular y Generar</button>
            <button type="button" onclick="cerrarModal('modalCalcularRetencion')" class="btn btn-secondary">Cancelar</button>
        </form>
    </div>
</div>

<!-- Modal Pagar Impuesto -->
<div id="modalPagar" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999;">
    <div style="background:white; max-width:500px; margin:100px auto; padding:30px; border-radius:8px;">
        <h3>Registrar Pago de Impuesto</h3>
        <form method="POST" action="?accion=pagar">
            <input type="hidden" name="id" id="pago_id">
            <div class="form-group">
                <label>Valor a Pagar</label>
                <input type="number" name="valor_pagado" id="valor_pagado" step="0.01" required>
            </div>
            <div class="form-group">
                <label>Fecha de Pago</label>
                <input type="date" name="fecha_pago" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label>Número de Recibo</label>
                <input type="text" name="numero_recibo" placeholder="Opcional">
            </div>
            <button type="submit" class="btn btn-success">Registrar Pago</button>
            <button type="button" onclick="cerrarModal('modalPagar')" class="btn btn-secondary">Cancelar</button>
        </form>
    </div>
</div>

<script>
function mostrarCalcularIVA() {
    document.getElementById('modalCalcularIVA').style.display = 'block';
}

function mostrarCalcularRetencion() {
    document.getElementById('modalCalcularRetencion').style.display = 'block';
}

function mostrarPago(id, saldo) {
    document.getElementById('pago_id').value = id;
    document.getElementById('valor_pagado').value = saldo;
    document.getElementById('modalPagar').style.display = 'block';
}

function cerrarModal(id) {
    document.getElementById(id).style.display = 'none';
}
</script>

<style>
.bg-danger-light {
    background-color: rgba(239, 68, 68, 0.05);
}
</style>

<?php include __DIR__ . '/../src/Views/layout_footer.php'; ?>
