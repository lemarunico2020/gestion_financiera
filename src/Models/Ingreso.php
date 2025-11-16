<?php
/**
 * Modelo de Ingresos
 */

require_once __DIR__ . '/Model.php';

class Ingreso extends Model {
    protected $table = 'ingresos';

    /**
     * Obtiene ingresos con información de terceros y categorías
     */
    public function getConDetalles($empresaId, $fechaInicio = null, $fechaFin = null, $estado = null) {
        $sql = "SELECT i.*,
                       t.nombre as tercero_nombre,
                       t.numero_documento as tercero_documento,
                       c.nombre as categoria_nombre,
                       u.nombre as usuario_nombre
                FROM {$this->table} i
                LEFT JOIN terceros t ON i.tercero_id = t.id
                LEFT JOIN categorias c ON i.categoria_id = c.id
                LEFT JOIN usuarios u ON i.usuario_id = u.id
                WHERE i.empresa_id = ?";

        $params = [$empresaId];

        if ($fechaInicio) {
            $sql .= " AND i.fecha >= ?";
            $params[] = $fechaInicio;
        }

        if ($fechaFin) {
            $sql .= " AND i.fecha <= ?";
            $params[] = $fechaFin;
        }

        if ($estado) {
            $sql .= " AND i.estado = ?";
            $params[] = $estado;
        }

        $sql .= " ORDER BY i.fecha DESC, i.id DESC";

        return $this->db->query($sql, $params);
    }

    /**
     * Calcula totales de ingresos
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
                    SUM(CASE WHEN estado = 'pendiente' THEN total ELSE 0 END) as pendiente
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
     * Obtiene ingresos agrupados por categoría
     */
    public function getPorCategoria($empresaId, $fechaInicio, $fechaFin) {
        $sql = "SELECT
                    c.nombre as categoria,
                    c.color,
                    COUNT(i.id) as cantidad,
                    SUM(i.total) as total
                FROM {$this->table} i
                LEFT JOIN categorias c ON i.categoria_id = c.id
                WHERE i.empresa_id = ?
                  AND i.fecha BETWEEN ? AND ?
                  AND i.estado != 'anulado'
                GROUP BY i.categoria_id, c.nombre, c.color
                ORDER BY total DESC";

        return $this->db->query($sql, [$empresaId, $fechaInicio, $fechaFin]);
    }

    /**
     * Registra un nuevo ingreso y actualiza flujo de caja
     */
    public function registrar($data) {
        $this->db->beginTransaction();

        try {
            // Insertar ingreso
            $ingresoId = $this->insert($data);

            if (!$ingresoId) {
                throw new Exception("Error al registrar ingreso");
            }

            // Si está pagado, registrar en flujo de caja
            if ($data['estado'] === 'pagado' && $data['fecha_pago']) {
                $flujoCaja = new FlujoCaja();
                $flujoCaja->registrarIngreso([
                    'empresa_id' => $data['empresa_id'],
                    'fecha' => $data['fecha_pago'],
                    'categoria' => $data['concepto'],
                    'concepto' => $data['concepto'],
                    'monto' => $data['total'],
                    'referencia_tipo' => 'ingreso',
                    'referencia_id' => $ingresoId,
                    'cuenta_banco' => $data['cuenta_banco'] ?? null,
                    'forma_pago' => $data['forma_pago'],
                    'observaciones' => $data['observaciones'] ?? null,
                    'usuario_id' => $data['usuario_id']
                ]);
            }

            $this->db->commit();
            return $ingresoId;

        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Error en registrar ingreso: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Marca un ingreso como pagado
     */
    public function marcarPagado($id, $fechaPago, $usuarioId) {
        $ingreso = $this->getById($id);
        if (!$ingreso) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            // Actualizar ingreso
            $this->update($id, [
                'estado' => 'pagado',
                'fecha_pago' => $fechaPago
            ]);

            // Registrar en flujo de caja
            $flujoCaja = new FlujoCaja();
            $flujoCaja->registrarIngreso([
                'empresa_id' => $ingreso['empresa_id'],
                'fecha' => $fechaPago,
                'categoria' => $ingreso['concepto'],
                'concepto' => $ingreso['concepto'],
                'monto' => $ingreso['total'],
                'referencia_tipo' => 'ingreso',
                'referencia_id' => $id,
                'cuenta_banco' => $ingreso['cuenta_banco'],
                'forma_pago' => $ingreso['forma_pago'],
                'observaciones' => 'Pago de ingreso #' . $id,
                'usuario_id' => $usuarioId
            ]);

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Error al marcar ingreso como pagado: " . $e->getMessage());
            return false;
        }
    }
}
