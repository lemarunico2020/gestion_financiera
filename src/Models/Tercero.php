<?php
/**
 * Modelo de Terceros (Clientes y Proveedores)
 */

require_once __DIR__ . '/Model.php';

class Tercero extends Model {
    protected $table = 'terceros';

    /**
     * Obtiene clientes
     */
    public function getClientes() {
        return $this->getAll("tipo IN ('cliente', 'ambos') AND activo = 1", [], 'nombre ASC');
    }

    /**
     * Obtiene proveedores
     */
    public function getProveedores() {
        return $this->getAll("tipo IN ('proveedor', 'ambos') AND activo = 1", [], 'nombre ASC');
    }

    /**
     * Verifica si un documento ya existe
     */
    public function documentoExists($tipoDocumento, $numeroDocumento, $excludeId = null) {
        $where = 'tipo_documento = ? AND numero_documento = ?';
        $params = [$tipoDocumento, $numeroDocumento];

        if ($excludeId) {
            $where .= ' AND id != ?';
            $params[] = $excludeId;
        }

        return $this->exists($where, $params);
    }

    /**
     * Busca terceros por nombre o documento
     */
    public function buscar($termino) {
        $sql = "SELECT * FROM {$this->table}
                WHERE activo = 1
                  AND (nombre LIKE ? OR numero_documento LIKE ?)
                ORDER BY nombre ASC
                LIMIT 20";

        $termino = '%' . $termino . '%';
        return $this->db->query($sql, [$termino, $termino]);
    }
}
