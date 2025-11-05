<?php
/**
 * Modelo de Gastos
 */

require_once __DIR__ . '/Model.php';

class Gasto extends Model {
    protected $table = 'gastos';

    /**
     * Obtiene gastos con información de terceros y categorías
     */
    public function getConDetalles($empresaId, $fechaInicio = null, $fechaFin = null, $estado = null) {
        $sql = "SELECT g.*,
                       t.nombre as tercero_nombre,
                       t.numero_documento as tercero_documento,
                       c.nombre as categoria_nombre,
                       cr.nombre as concepto_retencion_nombre,
                       u.nombre as usuario_nombre
                FROM {$this->table} g
                LEFT JOIN terceros t ON g.tercero_id = t.id
                LEFT JOIN categorias c ON g.categoria_id = c.id
                LEFT JOIN conceptos_retencion cr ON g.concepto_retencion_id = cr.id
                LEFT JOIN usuarios u ON g.usuario_id = u.id
                WHERE g.empresa_id = ?";

        $params = [$empresaId];

        if ($fechaInicio) {
            $sql .= " AND g.fecha >= ?";
            $params[] = $fechaInicio;
        }

        if ($fechaFin) {
            $sql .= " AND g.fecha <= ?";
            $params[] = $fechaFin;
        }

        if ($estado) {
            $sql .= " AND g.estado = ?";
            $params[] = $estado;
        }

        $sql .= " ORDER BY g.fecha DESC, g.id DESC";

        return $this->db->query($sql, $params);
    }

    /**
     * Calcula totales de gastos
     */
    public function getTotales($empresaId, $fechaInicio = null, $fechaFin = null) {
        $sql = "SELECT
                    COUNT(*) as cantidad,
                    SUM(subtotal) as subtotal,
                    SUM(iva) as iva,
                    SUM(retencion_fuente) as retencion_fuente,
                    SUM(retencion_iva) as retencion_iva,
                    SUM(retencion_ica) as retencion_ica,
                    SUM(total) as total,
                    SUM(CASE WHEN estado = 'pagado' THEN total ELSE 0 END) as pagado,
                    SUM(CASE WHEN estado = 'pendiente' THEN total ELSE 0 END) as pendiente,
                    SUM(CASE WHEN deducible = 1 THEN total ELSE 0 END) as deducible
                FROM {$this->table}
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

        $sql .= " AND estado != 'anulado'";

        return $this->db->queryOne($sql, $params);
    }

    /**
     * Obtiene gastos agrupados por categoría
     */
    public function getPorCategoria($empresaId, $fechaInicio, $fechaFin) {
        $sql = "SELECT
                    c.nombre as categoria,
                    c.color,
                    COUNT(g.id) as cantidad,
                    SUM(g.total) as total
                FROM {$this->table} g
                LEFT JOIN categorias c ON g.categoria_id = c.id
                WHERE g.empresa_id = ?
                  AND g.fecha BETWEEN ? AND ?
                  AND g.estado != 'anulado'
                GROUP BY g.categoria_id, c.nombre, c.color
                ORDER BY total DESC";

        return $this->db->query($sql, [$empresaId, $fechaInicio, $fechaFin]);
    }

    /**
     * Obtiene gastos agrupados por tipo
     */
    public function getPorTipo($empresaId, $fechaInicio, $fechaFin) {
        $sql = "SELECT
                    tipo_gasto,
                    COUNT(*) as cantidad,
                    SUM(total) as total
                FROM {$this->table}
                WHERE empresa_id = ?
                  AND fecha BETWEEN ? AND ?
                  AND estado != 'anulado'
                GROUP BY tipo_gasto
                ORDER BY total DESC";

        return $this->db->query($sql, [$empresaId, $fechaInicio, $fechaFin]);
    }

    /**
     * Registra un nuevo gasto y actualiza flujo de caja
     */
    public function registrar($data) {
        $this->db->beginTransaction();

        try {
            // Insertar gasto
            $gastoId = $this->insert($data);

            if (!$gastoId) {
                throw new Exception("Error al registrar gasto");
            }

            // Si está pagado, registrar en flujo de caja
            if ($data['estado'] === 'pagado' && $data['fecha_pago']) {
                $flujoCaja = new FlujoCaja();
                $flujoCaja->registrarEgreso([
                    'empresa_id' => $data['empresa_id'],
                    'fecha' => $data['fecha_pago'],
                    'categoria' => $data['concepto'],
                    'concepto' => $data['concepto'],
                    'monto' => $data['total'],
                    'referencia_tipo' => 'gasto',
                    'referencia_id' => $gastoId,
                    'cuenta_banco' => $data['cuenta_banco'] ?? null,
                    'forma_pago' => $data['forma_pago'],
                    'observaciones' => $data['observaciones'] ?? null,
                    'usuario_id' => $data['usuario_id']
                ]);
            }

            $this->db->commit();
            return $gastoId;

        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Error en registrar gasto: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Marca un gasto como pagado
     */
    public function marcarPagado($id, $fechaPago, $usuarioId) {
        $gasto = $this->getById($id);
        if (!$gasto) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            // Actualizar gasto
            $this->update($id, [
                'estado' => 'pagado',
                'fecha_pago' => $fechaPago
            ]);

            // Registrar en flujo de caja
            $flujoCaja = new FlujoCaja();
            $flujoCaja->registrarEgreso([
                'empresa_id' => $gasto['empresa_id'],
                'fecha' => $fechaPago,
                'categoria' => $gasto['concepto'],
                'concepto' => $gasto['concepto'],
                'monto' => $gasto['total'],
                'referencia_tipo' => 'gasto',
                'referencia_id' => $id,
                'cuenta_banco' => $gasto['cuenta_banco'],
                'forma_pago' => $gasto['forma_pago'],
                'observaciones' => 'Pago de gasto #' . $id,
                'usuario_id' => $usuarioId
            ]);

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Error al marcar gasto como pagado: " . $e->getMessage());
            return false;
        }
    }
}
