<?php
/**
 * Estado de Pérdidas y Ganancias (P&G)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/Auth.php';

Auth::require();

require_once __DIR__ . '/../src/Models/EstadoPG.php';

$empresaId = 1;
$usuarioId = Auth::userId();
$estadoPGModel = new EstadoPG();

$mensaje = '';
$error = '';

// Generar nuevo estado P&G
if (isset($_POST['generar'])) {
    $fechaInicio = $_POST['fecha_inicio'];
    $fechaFin = $_POST['fecha_fin'];

    $pgId = $estadoPGModel->generar($empresaId, $fechaInicio, $fechaFin, $usuarioId);
    if ($pgId) {
        $mensaje = 'Estado de P&G generado exitosamente';
    } else {
        $error = 'Error al generar el estado P&G';
    }
}

// Obtener estados P&G generados
$estadosPG = $estadoPGModel->getTodos($empresaId);

// Mostrar detalle de un período
$mostrarDetalle = isset($_GET['periodo']);
$estadoPG = null;
if ($mostrarDetalle) {
    $periodo = $_GET['periodo'];
    $estadoPG = $estadoPGModel->getPorPeriodo($empresaId, $periodo);
}

$pageTitle = 'Estado de Pérdidas y Ganancias';
?>

<?php include __DIR__ . '/../src/Views/layout_header.php'; ?>

<div class="page-header">
    <h1><?php echo $pageTitle; ?></h1>
    <?php if (!$mostrarDetalle): ?>
        <button onclick="mostrarFormulario()" class="btn btn-primary">+ Generar P&G</button>
    <?php else: ?>
        <a href="?accion=listar" class="btn btn-secondary">← Volver al Listado</a>
    <?php endif; ?>
</div>

<?php if ($mensaje): ?>
    <div class="alert alert-success"><?php echo h($mensaje); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo h($error); ?></div>
<?php endif; ?>

<?php if (!$mostrarDetalle): ?>
    <!-- Formulario Generar P&G -->
    <div id="formularioGenerar" style="display:none;">
        <div class="card">
            <div class="card-header">
                <h3>Generar Nuevo Estado P&G</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Fecha Inicio *</label>
                            <input type="date" name="fecha_inicio" value="<?php echo date('Y-m-01'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Fecha Fin *</label>
                            <input type="date" name="fecha_fin" value="<?php echo date('Y-m-t'); ?>" required>
                        </div>
                    </div>
                    <button type="submit" name="generar" class="btn btn-primary">Generar Estado P&G</button>
                    <button type="button" onclick="ocultarFormulario()" class="btn btn-secondary">Cancelar</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Lista de Estados P&G -->
    <div class="card">
        <div class="card-header">
            <h3>Estados P&G Generados</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Período</th>
                            <th>Fecha Inicio</th>
                            <th>Fecha Fin</th>
                            <th class="text-right">Ingresos</th>
                            <th class="text-right">Gastos</th>
                            <th class="text-right">Utilidad Neta</th>
                            <th>Generado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($estadosPG)): ?>
                            <tr>
                                <td colspan="8" class="text-center">No hay estados P&G generados</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($estadosPG as $pg): ?>
                                <tr>
                                    <td><strong><?php echo h($pg['periodo']); ?></strong></td>
                                    <td><?php echo formatDate($pg['fecha_inicio']); ?></td>
                                    <td><?php echo formatDate($pg['fecha_fin']); ?></td>
                                    <td class="text-right text-success"><?php echo formatMoney($pg['total_ingresos']); ?></td>
                                    <td class="text-right text-danger"><?php echo formatMoney($pg['total_gastos_operacionales'] + $pg['total_gastos_no_operacionales']); ?></td>
                                    <td class="text-right <?php echo $pg['utilidad_neta'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <strong><?php echo formatMoney($pg['utilidad_neta']); ?></strong>
                                    </td>
                                    <td><small><?php echo formatDate($pg['fecha_creacion']); ?></small></td>
                                    <td>
                                        <a href="?periodo=<?php echo $pg['periodo']; ?>" class="btn btn-sm btn-primary">Ver Detalle</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- Detalle del Estado P&G -->
    <?php if ($estadoPG): ?>
        <div class="card">
            <div class="card-header">
                <h3>Estado de Resultados - Período <?php echo h($estadoPG['periodo']); ?></h3>
                <span><?php echo formatDate($estadoPG['fecha_inicio']); ?> al <?php echo formatDate($estadoPG['fecha_fin']); ?></span>
            </div>
            <div class="card-body">
                <table class="table" style="max-width:800px; margin:0 auto;">
                    <tbody>
                        <!-- INGRESOS -->
                        <tr style="background-color:#f8fafc;">
                            <td><strong>INGRESOS OPERACIONALES</strong></td>
                            <td class="text-right"><strong><?php echo formatMoney($estadoPG['total_ingresos']); ?></strong></td>
                        </tr>

                        <?php if (isset($estadoPG['detalle']['ingresos'])): ?>
                            <?php foreach ($estadoPG['detalle']['ingresos'] as $ing): ?>
                                <tr>
                                    <td style="padding-left:30px;"><?php echo h($ing['nombre'] ?? 'Sin categoría'); ?></td>
                                    <td class="text-right"><?php echo formatMoney($ing['total']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- COSTOS -->
                        <tr style="background-color:#f8fafc;">
                            <td><strong>(-) COSTOS DE VENTAS</strong></td>
                            <td class="text-right text-danger"><strong><?php echo formatMoney($estadoPG['total_costos']); ?></strong></td>
                        </tr>

                        <!-- UTILIDAD BRUTA -->
                        <tr style="background-color:#e0f2fe; font-weight:bold;">
                            <td>UTILIDAD BRUTA</td>
                            <td class="text-right"><?php echo formatMoney($estadoPG['utilidad_bruta']); ?></td>
                        </tr>

                        <!-- GASTOS OPERACIONALES -->
                        <tr style="background-color:#f8fafc;">
                            <td><strong>(-) GASTOS OPERACIONALES</strong></td>
                            <td class="text-right text-danger"><strong><?php echo formatMoney($estadoPG['total_gastos_operacionales']); ?></strong></td>
                        </tr>

                        <?php if (isset($estadoPG['detalle']['gastos_operacionales'])): ?>
                            <?php foreach ($estadoPG['detalle']['gastos_operacionales'] as $gasto): ?>
                                <tr>
                                    <td style="padding-left:30px;"><?php echo h($gasto['nombre'] ?? 'Sin categoría'); ?></td>
                                    <td class="text-right text-danger"><?php echo formatMoney($gasto['total']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- UTILIDAD OPERACIONAL -->
                        <tr style="background-color:#dbeafe; font-weight:bold;">
                            <td>UTILIDAD OPERACIONAL</td>
                            <td class="text-right"><?php echo formatMoney($estadoPG['utilidad_operacional']); ?></td>
                        </tr>

                        <!-- GASTOS NO OPERACIONALES -->
                        <tr style="background-color:#f8fafc;">
                            <td><strong>(-) GASTOS NO OPERACIONALES</strong></td>
                            <td class="text-right text-danger"><strong><?php echo formatMoney($estadoPG['total_gastos_no_operacionales']); ?></strong></td>
                        </tr>

                        <!-- UTILIDAD ANTES DE IMPUESTOS -->
                        <tr style="background-color:#bfdbfe; font-weight:bold;">
                            <td>UTILIDAD ANTES DE IMPUESTOS</td>
                            <td class="text-right"><?php echo formatMoney($estadoPG['utilidad_antes_impuestos']); ?></td>
                        </tr>

                        <!-- IMPUESTOS -->
                        <tr>
                            <td>(-) Impuestos</td>
                            <td class="text-right text-danger"><?php echo formatMoney($estadoPG['impuestos']); ?></td>
                        </tr>

                        <!-- UTILIDAD NETA -->
                        <tr style="background-color:<?php echo $estadoPG['utilidad_neta'] >= 0 ? '#dcfce7' : '#fee2e2'; ?>; font-weight:bold; font-size:16px;">
                            <td>UTILIDAD NETA</td>
                            <td class="text-right <?php echo $estadoPG['utilidad_neta'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                <strong><?php echo formatMoney($estadoPG['utilidad_neta']); ?></strong>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div style="margin-top:30px; text-align:center;">
                    <button onclick="window.print()" class="btn btn-secondary">🖨️ Imprimir</button>
                    <button onclick="exportarCSV()" class="btn btn-secondary">📥 Exportar CSV</button>
                </div>
            </div>
        </div>

        <!-- Indicadores -->
        <div class="kpi-grid" style="grid-template-columns: repeat(3, 1fr); margin-top:20px;">
            <div class="kpi-card">
                <div class="kpi-label">Margen Bruto</div>
                <div class="kpi-value">
                    <?php
                    $margenBruto = $estadoPG['total_ingresos'] > 0
                        ? ($estadoPG['utilidad_bruta'] / $estadoPG['total_ingresos']) * 100
                        : 0;
                    echo number_format($margenBruto, 2) . '%';
                    ?>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Margen Operacional</div>
                <div class="kpi-value">
                    <?php
                    $margenOp = $estadoPG['total_ingresos'] > 0
                        ? ($estadoPG['utilidad_operacional'] / $estadoPG['total_ingresos']) * 100
                        : 0;
                    echo number_format($margenOp, 2) . '%';
                    ?>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Margen Neto</div>
                <div class="kpi-value">
                    <?php
                    $margenNeto = $estadoPG['total_ingresos'] > 0
                        ? ($estadoPG['utilidad_neta'] / $estadoPG['total_ingresos']) * 100
                        : 0;
                    echo number_format($margenNeto, 2) . '%';
                    ?>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="alert alert-warning">No se encontró el estado P&G para este período</div>
    <?php endif; ?>
<?php endif; ?>

<script>
function mostrarFormulario() {
    document.getElementById('formularioGenerar').style.display = 'block';
}

function ocultarFormulario() {
    document.getElementById('formularioGenerar').style.display = 'none';
}

function exportarCSV() {
    alert('Función de exportación CSV próximamente');
}
</script>

<?php include __DIR__ . '/../src/Views/layout_footer.php'; ?>
