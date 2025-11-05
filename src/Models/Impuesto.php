<?php
/**
 * Modelo de Impuestos
 */

require_once __DIR__ . '/Model.php';

class Impuesto extends Model {
    protected $table = 'impuestos';

    /**
     * Obtiene impuestos con filtros
     */
    public function getImpuestos($empresaId, $tipoImpuesto = null, $periodo = null, $estado = null) {
        $sql = "SELECT i.*, u.nombre as usuario_nombre
                FROM {$this->table} i
                LEFT JOIN usuarios u ON i.usuario_id = u.id
                WHERE i.empresa_id = ?";

        $params = [$empresaId];

        if ($tipoImpuesto) {
            $sql .= " AND i.tipo_impuesto = ?";
            $params[] = $tipoImpuesto;
        }

        if ($periodo) {
            $sql .= " AND i.periodo = ?";
            $params[] = $periodo;
        }

        if ($estado) {
            $sql .= " AND i.estado = ?";
            $params[] = $estado;
        }

        $sql .= " ORDER BY i.fecha_limite DESC, i.id DESC";

        return $this->db->query($sql, $params);
    }

    /**
     * Calcula el IVA por pagar del período
     */
    public function calcularIVAPeriodo($empresaId, $periodo) {
        // Formato periodo: YYYYMM
        $anio = substr($periodo, 0, 4);
        $mes = substr($periodo, 4, 2);
        $fechaInicio = "$anio-$mes-01";
        $fechaFin = date("Y-m-t", strtotime($fechaInicio));

        // IVA generado (ventas)
        $sqlGenerado = "SELECT COALESCE(SUM(iva), 0) as iva_generado
                        FROM ingresos
                        WHERE empresa_id = ?
                          AND fecha BETWEEN ? AND ?
                          AND estado != 'anulado'";

        $ivaGenerado = $this->db->queryOne($sqlGenerado, [$empresaId, $fechaInicio, $fechaFin]);

        // IVA descontable (compras)
        $sqlDescontable = "SELECT COALESCE(SUM(iva), 0) as iva_descontable
                          FROM gastos
                          WHERE empresa_id = ?
                            AND fecha BETWEEN ? AND ?
                            AND estado != 'anulado'
                            AND deducible = 1";

        $ivaDescontable = $this->db->queryOne($sqlDescontable, [$empresaId, $fechaInicio, $fechaFin]);

        $ivaPorPagar = $ivaGenerado['iva_generado'] - $ivaDescontable['iva_descontable'];

        return [
            'periodo' => $periodo,
            'iva_generado' => $ivaGenerado['iva_generado'],
            'iva_descontable' => $ivaDescontable['iva_descontable'],
            'iva_por_pagar' => max(0, $ivaPorPagar), // No puede ser negativo
            'saldo_favor' => $ivaPorPagar < 0 ? abs($ivaPorPagar) : 0
        ];
    }

    /**
     * Calcula retenciones en la fuente del período
     */
    public function calcularRetencionFuentePeriodo($empresaId, $periodo) {
        $anio = substr($periodo, 0, 4);
        $mes = substr($periodo, 4, 2);
        $fechaInicio = "$anio-$mes-01";
        $fechaFin = date("Y-m-t", strtotime($fechaInicio));

        // Retenciones practicadas (en compras)
        $sqlPracticadas = "SELECT COALESCE(SUM(retencion_fuente), 0) as retencion_practicada
                          FROM gastos
                          WHERE empresa_id = ?
                            AND fecha BETWEEN ? AND ?
                            AND estado != 'anulado'";

        $practicadas = $this->db->queryOne($sqlPracticadas, [$empresaId, $fechaInicio, $fechaFin]);

        // Retenciones asumidas (en ventas)
        $sqlAsumidas = "SELECT COALESCE(SUM(retencion_fuente), 0) as retencion_asumida
                       FROM ingresos
                       WHERE empresa_id = ?
                         AND fecha BETWEEN ? AND ?
                         AND estado != 'anulado'";

        $asumidas = $this->db->queryOne($sqlAsumidas, [$empresaId, $fechaInicio, $fechaFin]);

        return [
            'periodo' => $periodo,
            'retencion_practicada' => $practicadas['retencion_practicada'],
            'retencion_asumida' => $asumidas['retencion_asumida']
        ];
    }

    /**
     * Genera un impuesto para el período
     */
    public function generarImpuesto($empresaId, $tipoImpuesto, $periodo, $usuarioId) {
        $data = [
            'empresa_id' => $empresaId,
            'tipo_impuesto' => $tipoImpuesto,
            'periodo' => $periodo,
            'usuario_id' => $usuarioId
        ];

        // Calcular según tipo de impuesto
        switch ($tipoImpuesto) {
            case 'iva':
                $calculo = $this->calcularIVAPeriodo($empresaId, $periodo);
                $data['base_gravable'] = $calculo['iva_generado'];
                $data['valor_impuesto'] = $calculo['iva_por_pagar'];
                $data['saldo'] = $calculo['iva_por_pagar'];

                // Fecha límite: día 10 del mes siguiente (bimestral en Colombia)
                $anio = substr($periodo, 0, 4);
                $mes = substr($periodo, 4, 2);
                $mesSiguiente = date('Y-m-d', strtotime("$anio-$mes-01 +2 months"));
                $data['fecha_limite'] = date('Y-m-10', strtotime($mesSiguiente));
                break;

            case 'retencion_fuente':
                $calculo = $this->calcularRetencionFuentePeriodo($empresaId, $periodo);
                $data['base_gravable'] = 0;
                $data['valor_impuesto'] = $calculo['retencion_practicada'];
                $data['saldo'] = $calculo['retencion_practicada'];

                // Fecha límite: mes siguiente
                $anio = substr($periodo, 0, 4);
                $mes = substr($periodo, 4, 2);
                $mesSiguiente = date('Y-m-d', strtotime("$anio-$mes-01 +1 month"));
                $data['fecha_limite'] = date('Y-m-15', strtotime($mesSiguiente));
                break;

            default:
                return false;
        }

        return $this->insert($data);
    }

    /**
     * Registra un pago de impuesto
     */
    public function registrarPago($id, $valorPagado, $fechaPago, $numeroRecibo = null) {
        $impuesto = $this->getById($id);
        if (!$impuesto) {
            return false;
        }

        $nuevoValorPagado = $impuesto['valor_pagado'] + $valorPagado;
        $nuevoSaldo = $impuesto['valor_impuesto'] - $nuevoValorPagado;

        $data = [
            'valor_pagado' => $nuevoValorPagado,
            'saldo' => $nuevoSaldo,
            'fecha_pago' => $fechaPago
        ];

        if ($numeroRecibo) {
            $data['numero_recibo'] = $numeroRecibo;
        }

        // Si el saldo es cero, marcar como pagado
        if ($nuevoSaldo <= 0) {
            $data['estado'] = 'pagado';
        }

        return $this->update($id, $data);
    }

    /**
     * Obtiene impuestos pendientes
     */
    public function getImpuestosPendientes($empresaId) {
        $sql = "SELECT * FROM {$this->table}
                WHERE empresa_id = ?
                  AND estado IN ('pendiente', 'extemporaneo')
                ORDER BY fecha_limite ASC";

        return $this->db->query($sql, [$empresaId]);
    }

    /**
     * Marca impuestos vencidos como extemporáneos
     */
    public function marcarExtemporaneos($empresaId) {
        $sql = "UPDATE {$this->table}
                SET estado = 'extemporaneo'
                WHERE empresa_id = ?
                  AND estado = 'pendiente'
                  AND fecha_limite < CURDATE()";

        return $this->db->execute($sql, [$empresaId]);
    }
}
