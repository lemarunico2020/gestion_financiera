<?php
/**
 * Modelo de Empresa
 */

require_once __DIR__ . '/Model.php';

class Empresa extends Model {
    protected $table = 'empresas';

    /**
     * Verifica si un NIT ya existe
     */
    public function nitExists($nit, $excludeId = null) {
        $where = 'nit = ?';
        $params = [$nit];

        if ($excludeId) {
            $where .= ' AND id != ?';
            $params[] = $excludeId;
        }

        return $this->exists($where, $params);
    }

    /**
     * Obtiene empresas activas
     */
    public function getActivas() {
        return $this->getAll('activo = 1', [], 'nombre ASC');
    }

    /**
     * Obtiene información completa de una empresa
     */
    public function getInfo($id) {
        return $this->getById($id);
    }
}
