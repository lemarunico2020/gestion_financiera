<?php
/**
 * Modelo de Categorías
 */

require_once __DIR__ . '/Model.php';

class Categoria extends Model {
    protected $table = 'categorias';

    /**
     * Obtiene categorías de ingresos
     */
    public function getIngresos() {
        return $this->getAll("tipo = 'ingreso' AND activo = 1", [], 'nombre ASC');
    }

    /**
     * Obtiene categorías de gastos
     */
    public function getGastos() {
        return $this->getAll("tipo = 'gasto' AND activo = 1", [], 'nombre ASC');
    }

    /**
     * Obtiene categorías por tipo
     */
    public function getPorTipo($tipo) {
        return $this->getAll("tipo = ? AND activo = 1", [$tipo], 'nombre ASC');
    }
}
