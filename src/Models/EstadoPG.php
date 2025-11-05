<?php
/**
 * Modelo de Estado de Pérdidas y Ganancias (P&G)
 */

require_once __DIR__ . '/Model.php';

class EstadoPG extends Model {
    protected $table = 'estados_pg';

    /**
     * Genera el Estado de P&G para un período
     */
    public function generar($empresaId, $fechaInicio, $fechaFin, $usuarioId) {
        $periodo = date('Ym', strtotime($fechaInicio));

        // Calcular ingresos
        $sqlIngresos = "SELECT COALESCE(SUM(total), 0) as total
                        FROM ingresos
                        WHERE empresa_id = ?
                          AND fecha BETWEEN ? AND ?
                          AND estado != 'anulado'";

        $ingresos = $this->db->queryOne($sqlIngresos, [$empresaId, $fechaInicio, $fechaFin]);
        $totalIngresos = $ingresos['total'];

        // Calcular costos de ventas
        $sqlCostos = "SELECT COALESCE(SUM(total), 0) as total
                     FROM gastos
                     WHERE empresa_id = ?
                       AND fecha BETWEEN ? AND ?
                       AND tipo_gasto = 'operacional'
                       AND categoria_id IN (SELECT id FROM categorias WHERE nombre LIKE '%compra%mercancía%')
                       AND estado != 'anulado'";

        $costos = $this->db->queryOne($sqlCostos, [$empresaId, $fechaInicio, $fechaFin]);
        $totalCostos = $costos['total'];

        // Utilidad bruta
        $utilidadBruta = $totalIngresos - $totalCostos;

        // Calcular gastos operacionales (sin incluir costos)
        $sqlGastosOp = "SELECT COALESCE(SUM(total), 0) as total
                       FROM gastos
                       WHERE empresa_id = ?
                         AND fecha BETWEEN ? AND ?
                         AND tipo_gasto = 'operacional'
                         AND categoria_id NOT IN (SELECT id FROM categorias WHERE nombre LIKE '%compra%mercancía%')
                         AND estado != 'anulado'";

        $gastosOp = $this->db->queryOne($sqlGastosOp, [$empresaId, $fechaInicio, $fechaFin]);
        $totalGastosOperacionales = $gastosOp['total'];

        // Utilidad operacional
        $utilidadOperacional = $utilidadBruta - $totalGastosOperacionales;

        // Calcular gastos no operacionales
        $sqlGastosNoOp = "SELECT COALESCE(SUM(total), 0) as total
                         FROM gastos
                         WHERE empresa_id = ?
                           AND fecha BETWEEN ? AND ?
                           AND tipo_gasto = 'no_operacional'
                           AND estado != 'anulado'";

        $gastosNoOp = $this->db->queryOne($sqlGastosNoOp, [$empresaId, $fechaInicio, $fechaFin]);
        $totalGastosNoOperacionales = $gastosNoOp['total'];

        // Utilidad antes de impuestos
        $utilidadAntesImpuestos = $utilidadOperacional - $totalGastosNoOperacionales;

        // Calcular impuestos del período
        $sqlImpuestos = "SELECT COALESCE(SUM(valor_impuesto), 0) as total
                        FROM impuestos
                        WHERE empresa_id = ?
                          AND periodo = ?
                          AND tipo_impuesto IN ('renta')";

        $impuestos = $this->db->queryOne($sqlImpuestos, [$empresaId, $periodo]);
        $totalImpuestos = $impuestos['total'];

        // Utilidad neta
        $utilidadNeta = $utilidadAntesImpuestos - $totalImpuestos;

        // Obtener detalle por categorías (guardado en JSON)
        $detalle = $this->obtenerDetallePG($empresaId, $fechaInicio, $fechaFin);

        // Insertar el estado P&G
        $data = [
            'empresa_id' => $empresaId,
            'periodo' => $periodo,
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'total_ingresos' => $totalIngresos,
            'total_costos' => $totalCostos,
            'utilidad_bruta' => $utilidadBruta,
            'total_gastos_operacionales' => $totalGastosOperacionales,
            'utilidad_operacional' => $utilidadOperacional,
            'total_gastos_no_operacionales' => $totalGastosNoOperacionales,
            'utilidad_antes_impuestos' => $utilidadAntesImpuestos,
            'impuestos' => $totalImpuestos,
            'utilidad_neta' => $utilidadNeta,
            'data_json' => json_encode($detalle, JSON_UNESCAPED_UNICODE),
            'usuario_id' => $usuarioId
        ];

        return $this->insert($data);
    }

    /**
     * Obtiene detalle del P&G por categorías
     */
    private function obtenerDetallePG($empresaId, $fechaInicio, $fechaFin) {
        $detalle = [];

        // Detalle de ingresos por categoría
        $sqlIngresos = "SELECT c.nombre, SUM(i.total) as total
                       FROM ingresos i
                       LEFT JOIN categorias c ON i.categoria_id = c.id
                       WHERE i.empresa_id = ?
                         AND i.fecha BETWEEN ? AND ?
                         AND i.estado != 'anulado'
                       GROUP BY c.id, c.nombre
                       ORDER BY total DESC";

        $detalle['ingresos'] = $this->db->query($sqlIngresos, [$empresaId, $fechaInicio, $fechaFin]);

        // Detalle de gastos operacionales por categoría
        $sqlGastosOp = "SELECT c.nombre, SUM(g.total) as total
                       FROM gastos g
                       LEFT JOIN categorias c ON g.categoria_id = c.id
                       WHERE g.empresa_id = ?
                         AND g.fecha BETWEEN ? AND ?
                         AND g.tipo_gasto = 'operacional'
                         AND g.estado != 'anulado'
                       GROUP BY c.id, c.nombre
                       ORDER BY total DESC";

        $detalle['gastos_operacionales'] = $this->db->query($sqlGastosOp, [$empresaId, $fechaInicio, $fechaFin]);

        // Detalle de gastos no operacionales por categoría
        $sqlGastosNoOp = "SELECT c.nombre, SUM(g.total) as total
                         FROM gastos g
                         LEFT JOIN categorias c ON g.categoria_id = c.id
                         WHERE g.empresa_id = ?
                           AND g.fecha BETWEEN ? AND ?
                           AND g.tipo_gasto = 'no_operacional'
                           AND g.estado != 'anulado'
                         GROUP BY c.id, c.nombre
                         ORDER BY total DESC";

        $detalle['gastos_no_operacionales'] = $this->db->query($sqlGastosNoOp, [$empresaId, $fechaInicio, $fechaFin]);

        return $detalle;
    }

    /**
     * Obtiene el P&G de un período específico
     */
    public function getPorPeriodo($empresaId, $periodo) {
        $pg = $this->getOne('empresa_id = ? AND periodo = ?', [$empresaId, $periodo]);

        if ($pg && !empty($pg['data_json'])) {
            $pg['detalle'] = json_decode($pg['data_json'], true);
        }

        return $pg;
    }

    /**
     * Obtiene todos los P&G de una empresa
     */
    public function getTodos($empresaId) {
        return $this->getAll('empresa_id = ?', [$empresaId], 'periodo DESC');
    }

    /**
     * Compara dos períodos
     */
    public function comparar($empresaId, $periodo1, $periodo2) {
        $pg1 = $this->getPorPeriodo($empresaId, $periodo1);
        $pg2 = $this->getPorPeriodo($empresaId, $periodo2);

        if (!$pg1 || !$pg2) {
            return null;
        }

        return [
            'periodo1' => $pg1,
            'periodo2' => $pg2,
            'variaciones' => [
                'ingresos' => $pg2['total_ingresos'] - $pg1['total_ingresos'],
                'costos' => $pg2['total_costos'] - $pg1['total_costos'],
                'gastos_operacionales' => $pg2['total_gastos_operacionales'] - $pg1['total_gastos_operacionales'],
                'utilidad_neta' => $pg2['utilidad_neta'] - $pg1['utilidad_neta']
            ]
        ];
    }
}
