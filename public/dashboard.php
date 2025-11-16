<?php
/**
 * Dashboard Principal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/Auth.php';

// Verificar autenticación
Auth::require();

// Cargar modelos
require_once __DIR__ . '/../src/Models/Ingreso.php';
require_once __DIR__ . '/../src/Models/Gasto.php';
require_once __DIR__ . '/../src/Models/FlujoCaja.php';
require_once __DIR__ . '/../src/Models/Impuesto.php';

// Por ahora usamos empresa_id = 1 (más adelante se puede implementar selector)
$empresaId = 1;

// Obtener fechas del mes actual
$fechaInicio = date('Y-m-01');
$fechaFin = date('Y-m-t');

// Obtener estadísticas del mes
$ingresoModel = new Ingreso();
$gastoModel = new Gasto();
$flujoModel = new FlujoCaja();
$impuestoModel = new Impuesto();

$totalesIngresos = $ingresoModel->getTotales($empresaId, $fechaInicio, $fechaFin);
$totalesGastos = $gastoModel->getTotales($empresaId, $fechaInicio, $fechaFin);
$totalesFlujo = $flujoModel->getTotales($empresaId, $fechaInicio, $fechaFin);
$saldoActual = $flujoModel->getSaldoActual($empresaId);

// Ingresos y gastos por categoría
$ingresosPorCategoria = $ingresoModel->getPorCategoria($empresaId, $fechaInicio, $fechaFin);
$gastosPorCategoria = $gastoModel->getPorCategoria($empresaId, $fechaInicio, $fechaFin);

// Impuestos pendientes
$impuestosPendientes = $impuestoModel->getImpuestosPendientes($empresaId);

// Flujo mensual del año
$flujoMensual = $flujoModel->getFlujoMensual($empresaId, date('Y'));

$pageTitle = 'Dashboard';
?>

<?php include __DIR__ . '/../src/Views/layout_header.php'; ?>

<!-- KPIs -->
<div class="kpi-grid">
    <div class="kpi-card kpi-success">
        <div class="kpi-header">
            <span class="kpi-icon">💰</span>
            <span class="kpi-label">Ingresos del Mes</span>
        </div>
        <div class="kpi-value"><?php echo formatMoney($totalesIngresos['total'] ?? 0); ?></div>
        <div class="kpi-footer">
            <span class="badge badge-success">Pagado: <?php echo formatMoney($totalesIngresos['pagado'] ?? 0); ?></span>
            <span class="badge badge-warning">Pendiente: <?php echo formatMoney($totalesIngresos['pendiente'] ?? 0); ?></span>
        </div>
    </div>

    <div class="kpi-card kpi-danger">
        <div class="kpi-header">
            <span class="kpi-icon">💸</span>
            <span class="kpi-label">Gastos del Mes</span>
        </div>
        <div class="kpi-value"><?php echo formatMoney($totalesGastos['total'] ?? 0); ?></div>
        <div class="kpi-footer">
            <span class="badge badge-danger">Pagado: <?php echo formatMoney($totalesGastos['pagado'] ?? 0); ?></span>
            <span class="badge badge-warning">Pendiente: <?php echo formatMoney($totalesGastos['pendiente'] ?? 0); ?></span>
        </div>
    </div>

    <div class="kpi-card kpi-info">
        <div class="kpi-header">
            <span class="kpi-icon">📈</span>
            <span class="kpi-label">Flujo Neto del Mes</span>
        </div>
        <div class="kpi-value"><?php echo formatMoney($totalesFlujo['flujo_neto'] ?? 0); ?></div>
        <div class="kpi-footer">
            <small>Ingresos - Egresos</small>
        </div>
    </div>

    <div class="kpi-card kpi-primary">
        <div class="kpi-header">
            <span class="kpi-icon">🏦</span>
            <span class="kpi-label">Saldo Actual</span>
        </div>
        <div class="kpi-value"><?php echo formatMoney($saldoActual); ?></div>
        <div class="kpi-footer">
            <small>Flujo de Caja Acumulado</small>
        </div>
    </div>
</div>

<!-- Gráficos y Tablas -->
<div class="dashboard-grid">
    <!-- Ingresos por Categoría -->
    <div class="card">
        <div class="card-header">
            <h3>Ingresos por Categoría</h3>
            <span class="badge"><?php echo count($ingresosPorCategoria); ?> categorías</span>
        </div>
        <div class="card-body">
            <?php if (!empty($ingresosPorCategoria)): ?>
                <div class="category-list">
                    <?php foreach ($ingresosPorCategoria as $cat): ?>
                        <div class="category-item">
                            <div class="category-info">
                                <span class="category-dot" style="background-color: <?php echo h($cat['color'] ?? '#6366f1'); ?>"></span>
                                <span class="category-name"><?php echo h($cat['categoria'] ?? 'Sin categoría'); ?></span>
                            </div>
                            <div class="category-amount">
                                <span><?php echo formatMoney($cat['total']); ?></span>
                                <small>(<?php echo $cat['cantidad']; ?>)</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted">No hay ingresos registrados en este período</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Gastos por Categoría -->
    <div class="card">
        <div class="card-header">
            <h3>Gastos por Categoría</h3>
            <span class="badge"><?php echo count($gastosPorCategoria); ?> categorías</span>
        </div>
        <div class="card-body">
            <?php if (!empty($gastosPorCategoria)): ?>
                <div class="category-list">
                    <?php foreach ($gastosPorCategoria as $cat): ?>
                        <div class="category-item">
                            <div class="category-info">
                                <span class="category-dot" style="background-color: <?php echo h($cat['color'] ?? '#ef4444'); ?>"></span>
                                <span class="category-name"><?php echo h($cat['categoria'] ?? 'Sin categoría'); ?></span>
                            </div>
                            <div class="category-amount">
                                <span><?php echo formatMoney($cat['total']); ?></span>
                                <small>(<?php echo $cat['cantidad']; ?>)</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted">No hay gastos registrados en este período</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Flujo Mensual -->
    <div class="card card-full">
        <div class="card-header">
            <h3>Flujo de Caja Mensual <?php echo date('Y'); ?></h3>
        </div>
        <div class="card-body">
            <?php if (!empty($flujoMensual)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Período</th>
                                <th class="text-right">Ingresos</th>
                                <th class="text-right">Egresos</th>
                                <th class="text-right">Flujo Neto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($flujoMensual as $mes): ?>
                                <tr>
                                    <td><?php echo h($mes['periodo_formato']); ?></td>
                                    <td class="text-right text-success"><?php echo formatMoney($mes['ingresos']); ?></td>
                                    <td class="text-right text-danger"><?php echo formatMoney($mes['egresos']); ?></td>
                                    <td class="text-right <?php echo $mes['flujo_neto'] >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo formatMoney($mes['flujo_neto']); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted">No hay datos de flujo de caja disponibles</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Impuestos Pendientes -->
    <div class="card card-full">
        <div class="card-header">
            <h3>Impuestos Pendientes</h3>
            <span class="badge badge-warning"><?php echo count($impuestosPendientes); ?> pendientes</span>
        </div>
        <div class="card-body">
            <?php if (!empty($impuestosPendientes)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Período</th>
                                <th>Fecha Límite</th>
                                <th class="text-right">Valor</th>
                                <th class="text-right">Saldo</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($impuestosPendientes as $imp): ?>
                                <?php
                                    $vencido = strtotime($imp['fecha_limite']) < time();
                                    $estadoClass = $imp['estado'] === 'extemporaneo' || $vencido ? 'badge-danger' : 'badge-warning';
                                ?>
                                <tr>
                                    <td><?php echo h(ucfirst(str_replace('_', ' ', $imp['tipo_impuesto']))); ?></td>
                                    <td><?php echo h($imp['periodo']); ?></td>
                                    <td><?php echo formatDate($imp['fecha_limite']); ?></td>
                                    <td class="text-right"><?php echo formatMoney($imp['valor_impuesto']); ?></td>
                                    <td class="text-right"><?php echo formatMoney($imp['saldo']); ?></td>
                                    <td><span class="badge <?php echo $estadoClass; ?>"><?php echo h($imp['estado']); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center">✅ No hay impuestos pendientes</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../src/Views/layout_footer.php'; ?>
