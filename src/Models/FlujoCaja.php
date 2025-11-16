<?php
/**
 * Modelo de Flujo de Caja
 */

require_once __DIR__ . '/Model.php';

class FlujoCaja extends Model {
    protected $table = 'flujo_caja';

    /**
     * Obtiene el flujo de caja con filtros
     */
    public function getFlujo($empresaId, $fechaInicio = null, $fechaFin = null, $tipo = null) {
        $sql = "SELECT * FROM {$this->table}
                WHERE empresa_id = ?";

        $params = [$empresaId];

        if ($fechaInicio) {
            $sql .= " AND fecha >= ?";
            $params[] = $fechaInicio;
        }

        if ($fechaFin) {
            $sql .= " AND fecha <= ?";
            $params[] = $fechaFin;
        }

        if ($tipo) {
            $sql .= " AND tipo = ?";
            $params[] = $tipo;
        }

        $sql .= " ORDER BY fecha ASC, id ASC";

        return $this->db->query($sql, $params);
    }

    /**
     * Obtiene el saldo actual
     */
    public function getSaldoActual($empresaId) {
        $sql = "SELECT saldo_acumulado
                FROM {$this->table}
                WHERE empresa_id = ?
                ORDER BY fecha DESC, id DESC
                LIMIT 1";

        $result = $this->db->queryOne($sql, [$empresaId]);
        return $result ? $result['saldo_acumulado'] : 0;
    }

    /**
     * Calcula el saldo a una fecha específica
     */
    public function getSaldoAFecha($empresaId, $fecha) {
        $sql = "SELECT saldo_acumulado
                FROM {$this->table}
                WHERE empresa_id = ?
                  AND fecha <= ?
                ORDER BY fecha DESC, id DESC
                LIMIT 1";

        $result = $this->db->queryOne($sql, [$empresaId, $fecha]);
        return $result ? $result['saldo_acumulado'] : 0;
    }

    /**
     * Obtiene totales del flujo de caja
     */
    public function getTotales($empresaId, $fechaInicio, $fechaFin) {
        $sql = "SELECT
                    SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE 0 END) as total_ingresos,
                    SUM(CASE WHEN tipo = 'egreso' THEN monto ELSE 0 END) as total_egresos,
                    (SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE 0 END) -
                     SUM(CASE WHEN tipo = 'egreso' THEN monto ELSE 0 END)) as flujo_neto
                FROM {$this->table}
                WHERE empresa_id = ?
                  AND fecha BETWEEN ? AND ?";

        return $this->db->queryOne($sql, [$empresaId, $fechaInicio, $fechaFin]);
    }

    /**
     * Registra un ingreso en el flujo de caja
     */
    public function registrarIngreso($data) {
        $data['tipo'] = 'ingreso';
        return $this->registrarMovimiento($data);
    }

    /**
     * Registra un egreso en el flujo de caja
     */
    public function registrarEgreso($data) {
        $data['tipo'] = 'egreso';
        return $this->registrarMovimiento($data);
    }

    /**
     * Registra un movimiento en el flujo de caja
     */
    private function registrarMovimiento($data) {
        // Obtener saldo actual
        $saldoActual = $this->getSaldoActual($data['empresa_id']);

        // Calcular nuevo saldo
        if ($data['tipo'] === 'ingreso') {
            $nuevoSaldo = $saldoActual + $data['monto'];
        } else {
            $nuevoSaldo = $saldoActual - $data['monto'];
        }

        $data['saldo_acumulado'] = $nuevoSaldo;

        return $this->insert($data);
    }

    /**
     * Obtiene flujo de caja agrupado por día
     */
    public function getFlujoDiario($empresaId, $fechaInicio, $fechaFin) {
        $sql = "SELECT
                    fecha,
                    SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE 0 END) as ingresos,
                    SUM(CASE WHEN tipo = 'egreso' THEN monto ELSE 0 END) as egresos,
                    (SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE 0 END) -
                     SUM(CASE WHEN tipo = 'egreso' THEN monto ELSE 0 END)) as flujo_neto
                FROM {$this->table}
                WHERE empresa_id = ?
                  AND fecha BETWEEN ? AND ?
                GROUP BY fecha
                ORDER BY fecha ASC";

        return $this->db->query($sql, [$empresaId, $fechaInicio, $fechaFin]);
    }

    /**
     * Obtiene flujo de caja agrupado por mes
     */
    public function getFlujoMensual($empresaId, $anio) {
        $sql = "SELECT
                    DATE_FORMAT(fecha, '%Y-%m') as periodo,
                    DATE_FORMAT(fecha, '%m/%Y') as periodo_formato,
                    SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE 0 END) as ingresos,
                    SUM(CASE WHEN tipo = 'egreso' THEN monto ELSE 0 END) as egresos,
                    (SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE 0 END) -
                     SUM(CASE WHEN tipo = 'egreso' THEN monto ELSE 0 END)) as flujo_neto
                FROM {$this->table}
                WHERE empresa_id = ?
                  AND YEAR(fecha) = ?
                GROUP BY DATE_FORMAT(fecha, '%Y-%m')
                ORDER BY fecha ASC";

        return $this->db->query($sql, [$empresaId, $anio]);
    }

    /**
     * Recalcula todos los saldos acumulados (útil para correcciones)
     */
    public function recalcularSaldos($empresaId) {
        $this->db->beginTransaction();

        try {
            // Obtener todos los movimientos ordenados
            $movimientos = $this->getFlujo($empresaId);

            $saldo = 0;
            foreach ($movimientos as $movimiento) {
                if ($movimiento['tipo'] === 'ingreso') {
                    $saldo += $movimiento['monto'];
                } else {
                    $saldo -= $movimiento['monto'];
                }

                $this->update($movimiento['id'], ['saldo_acumulado' => $saldo]);
            }

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Error al recalcular saldos: " . $e->getMessage());
            return false;
        }
    }
}
