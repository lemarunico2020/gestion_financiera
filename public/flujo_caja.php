<?php
/**
 * Flujo de Caja
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/Auth.php';

Auth::require();

require_once __DIR__ . '/../src/Models/FlujoCaja.php';

$empresaId = 1;
$flujoModel = new FlujoCaja();

// Parámetros de filtro
$vista = $_GET['vista'] ?? 'mensual'; // diario, mensual, anual
$fecha = $_GET['fecha'] ?? date('Y-m');
$anio = $_GET['anio'] ?? date('Y');

// Obtener datos según vista
if ($vista === 'diario') {
    $fechaInicio = date('Y-m-01', strtotime($fecha));
    $fechaFin = date('Y-m-t', strtotime($fecha));
    $flujo = $flujoModel->getFlujoDiario($empresaId, $fechaInicio, $fechaFin);
    $totales = $flujoModel->getTotales($empresaId, $fechaInicio, $fechaFin);
} elseif ($vista === 'mensual') {
    $flujo = $flujoModel->getFlujoMensual($empresaId, $anio);
    $fechaInicio = "$anio-01-01";
    $fechaFin = "$anio-12-31";
    $totales = $flujoModel->getTotales($empresaId, $fechaInicio, $fechaFin);
} else {
    $fechaInicio = "$anio-01-01";
    $fechaFin = "$anio-12-31";
    $flujo = $flujoModel->getFlujo($empresaId, $fechaInicio, $fechaFin);
    $totales = $flujoModel->getTotales($empresaId, $fechaInicio, $fechaFin);
}

$saldoActual = $flujoModel->getSaldoActual($empresaId);

$pageTitle = 'Flujo de Caja';
?>

<?php include __DIR__ . '/../src/Views/layout_header.php'; ?>

<div class="page-header">
    <h1><?php echo $pageTitle; ?></h1>
    <div>
        <a href="?vista=diario&fecha=<?php echo date('Y-m'); ?>" class="btn btn-sm <?php echo $vista === 'diario' ? 'btn-primary' : 'btn-secondary'; ?>">Diario</a>
        <a href="?vista=mensual&anio=<?php echo date('Y'); ?>" class="btn btn-sm <?php echo $vista === 'mensual' ? 'btn-primary' : 'btn-secondary'; ?>">Mensual</a>
        <a href="?vista=detallado&anio=<?php echo date('Y'); ?>" class="btn btn-sm <?php echo $vista === 'detallado' ? 'btn-primary' : 'btn-secondary'; ?>">Detallado</a>
    </div>
</div>

<!-- Filtros -->
<div class="card">
    <div class="card-body">
        <form method="GET" class="form-row">
            <input type="hidden" name="vista" value="<?php echo h($vista); ?>">

            <?php if ($vista === 'diario'): ?>
                <div class="form-group">
                    <label>Mes</label>
                    <input type="month" name="fecha" value="<?php echo h($fecha); ?>">
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label>Año</label>
                    <select name="anio">
                        <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php echo $y == $anio ? 'selected' : ''; ?>><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="form-group" style="align-self: flex-end;">
                <button type="submit" class="btn btn-primary">Filtrar</button>
            </div>
        </form>
    </div>
</div>

<!-- KPIs -->
<div class="kpi-grid" style="grid-template-columns: repeat(4, 1fr);">
    <div class="kpi-card kpi-primary">
        <div class="kpi-header">
            <span class="kpi-icon">🏦</span>
            <span class="kpi-label">Saldo Actual</span>
        </div>
        <div class="kpi-value"><?php echo formatMoney($saldoActual); ?></div>
    </div>

    <div class="kpi-card kpi-success">
        <div class="kpi-header">
            <span class="kpi-icon">💰</span>
            <span class="kpi-label">Total Ingresos</span>
        </div>
        <div class="kpi-value"><?php echo formatMoney($totales['total_ingresos'] ?? 0); ?></div>
    </div>

    <div class="kpi-card kpi-danger">
        <div class="kpi-header">
            <span class="kpi-icon">💸</span>
            <span class="kpi-label">Total Egresos</span>
        </div>
        <div class="kpi-value"><?php echo formatMoney($totales['total_egresos'] ?? 0); ?></div>
    </div>

    <div class="kpi-card kpi-info">
        <div class="kpi-header">
            <span class="kpi-icon">📊</span>
            <span class="kpi-label">Flujo Neto</span>
        </div>
        <div class="kpi-value <?php echo ($totales['flujo_neto'] ?? 0) >= 0 ? '' : 'text-danger'; ?>">
            <?php echo formatMoney($totales['flujo_neto'] ?? 0); ?>
        </div>
    </div>
</div>

<!-- Tabla de Flujo -->
<div class="card">
    <div class="card-header">
        <h3>Flujo de Caja - Vista <?php echo ucfirst($vista); ?></h3>
        <button onclick="exportarCSV()" class="btn btn-sm btn-secondary">Exportar CSV</button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table" id="tablaFlujo">
                <thead>
                    <tr>
                        <?php if ($vista === 'diario'): ?>
                            <th>Fecha</th>
                        <?php elseif ($vista === 'mensual'): ?>
                            <th>Período</th>
                        <?php else: ?>
                            <th>Fecha</th>
                            <th>Concepto</th>
                            <th>Categoría</th>
                        <?php endif; ?>
                        <th class="text-right">Ingresos</th>
                        <th class="text-right">Egresos</th>
                        <th class="text-right">Flujo Neto</th>
                        <?php if ($vista === 'detallado'): ?>
                            <th class="text-right">Saldo Acumulado</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($flujo)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No hay movimientos de flujo de caja</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($flujo as $item): ?>
                            <tr>
                                <?php if ($vista === 'diario'): ?>
                                    <td><?php echo formatDate($item['fecha']); ?></td>
                                    <td class="text-right text-success"><?php echo formatMoney($item['ingresos']); ?></td>
                                    <td class="text-right text-danger"><?php echo formatMoney($item['egresos']); ?></td>
                                    <td class="text-right <?php echo $item['flujo_neto'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo formatMoney($item['flujo_neto']); ?>
                                    </td>
                                <?php elseif ($vista === 'mensual'): ?>
                                    <td><?php echo h($item['periodo_formato']); ?></td>
                                    <td class="text-right text-success"><?php echo formatMoney($item['ingresos']); ?></td>
                                    <td class="text-right text-danger"><?php echo formatMoney($item['egresos']); ?></td>
                                    <td class="text-right <?php echo $item['flujo_neto'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo formatMoney($item['flujo_neto']); ?>
                                    </td>
                                <?php else: ?>
                                    <td><?php echo formatDate($item['fecha']); ?></td>
                                    <td><?php echo h($item['concepto']); ?></td>
                                    <td><?php echo h($item['categoria']); ?></td>
                                    <td class="text-right <?php echo $item['tipo'] === 'ingreso' ? 'text-success' : ''; ?>">
                                        <?php echo $item['tipo'] === 'ingreso' ? formatMoney($item['monto']) : '-'; ?>
                                    </td>
                                    <td class="text-right <?php echo $item['tipo'] === 'egreso' ? 'text-danger' : ''; ?>">
                                        <?php echo $item['tipo'] === 'egreso' ? formatMoney($item['monto']) : '-'; ?>
                                    </td>
                                    <td class="text-right">
                                        <?php
                                        $neto = $item['tipo'] === 'ingreso' ? $item['monto'] : -$item['monto'];
                                        echo formatMoney($neto);
                                        ?>
                                    </td>
                                    <td class="text-right"><strong><?php echo formatMoney($item['saldo_acumulado']); ?></strong></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr style="background-color: #f8fafc; font-weight: bold;">
                        <td><?php echo $vista === 'detallado' ? 'TOTALES' : 'TOTAL'; ?></td>
                        <?php if ($vista === 'detallado'): ?>
                            <td></td>
                            <td></td>
                        <?php endif; ?>
                        <td class="text-right text-success"><?php echo formatMoney($totales['total_ingresos'] ?? 0); ?></td>
                        <td class="text-right text-danger"><?php echo formatMoney($totales['total_egresos'] ?? 0); ?></td>
                        <td class="text-right <?php echo ($totales['flujo_neto'] ?? 0) >= 0 ? 'text-success' : 'text-danger'; ?>">
                            <?php echo formatMoney($totales['flujo_neto'] ?? 0); ?>
                        </td>
                        <?php if ($vista === 'detallado'): ?>
                            <td class="text-right"><strong><?php echo formatMoney($saldoActual); ?></strong></td>
                        <?php endif; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Gráfico (placeholder - se puede implementar con Chart.js) -->
<div class="card">
    <div class="card-header">
        <h3>Gráfico de Flujo</h3>
    </div>
    <div class="card-body">
        <div style="text-align:center; padding:60px; color:#94a3b8;">
            <p>Gráfico de flujo de caja (implementar con Chart.js o similar)</p>
            <p><small>Mostrará línea de ingresos, egresos y saldo acumulado</small></p>
        </div>
    </div>
</div>

<script>
function exportarCSV() {
    const tabla = document.getElementById('tablaFlujo');
    let csv = [];
    const filas = tabla.querySelectorAll('tr');

    filas.forEach(fila => {
        const cols = fila.querySelectorAll('td, th');
        const rowData = Array.from(cols).map(col => {
            return '"' + col.textContent.trim().replace(/"/g, '""') + '"';
        });
        csv.push(rowData.join(','));
    });

    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');

    if (link.download !== undefined) {
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', 'flujo_caja_<?php echo date('Y-m-d'); ?>.csv');
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}
</script>

<?php include __DIR__ . '/../src/Views/layout_footer.php'; ?>
