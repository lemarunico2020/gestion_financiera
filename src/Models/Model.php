<?php
/**
 * Clase base para todos los modelos
 * Proporciona métodos comunes para operaciones CRUD
 */

class Model {
    protected $db;
    protected $table;
    protected $primaryKey = 'id';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Obtiene todos los registros
     */
    public function getAll($where = '', $params = [], $orderBy = '') {
        $sql = "SELECT * FROM {$this->table}";
        if ($where) {
            $sql .= " WHERE " . $where;
        }
        if ($orderBy) {
            $sql .= " ORDER BY " . $orderBy;
        }
        return $this->db->query($sql, $params);
    }

    /**
     * Obtiene un registro por ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->queryOne($sql, [$id]);
    }

    /**
     * Obtiene un registro por condición
     */
    public function getOne($where, $params = []) {
        $sql = "SELECT * FROM {$this->table} WHERE " . $where;
        return $this->db->queryOne($sql, $params);
    }

    /**
     * Inserta un nuevo registro
     */
    public function insert($data) {
        $fields = array_keys($data);
        $values = array_values($data);
        $placeholders = array_fill(0, count($fields), '?');

        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ")
                VALUES (" . implode(', ', $placeholders) . ")";

        if ($this->db->execute($sql, $values)) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    /**
     * Actualiza un registro
     */
    public function update($id, $data) {
        $fields = [];
        $values = [];

        foreach ($data as $field => $value) {
            $fields[] = "$field = ?";
            $values[] = $value;
        }

        $values[] = $id;

        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) .
               " WHERE {$this->primaryKey} = ?";

        return $this->db->execute($sql, $values);
    }

    /**
     * Elimina un registro (soft delete si tiene campo 'activo')
     */
    public function delete($id) {
        // Verificar si la tabla tiene campo 'activo' para soft delete
        $checkSql = "SHOW COLUMNS FROM {$this->table} LIKE 'activo'";
        $hasActivo = $this->db->query($checkSql);

        if ($hasActivo) {
            // Soft delete
            return $this->update($id, ['activo' => 0]);
        } else {
            // Hard delete
            $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
            return $this->db->execute($sql, [$id]);
        }
    }

    /**
     * Cuenta registros
     */
    public function count($where = '', $params = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        if ($where) {
            $sql .= " WHERE " . $where;
        }
        $result = $this->db->queryOne($sql, $params);
        return $result ? $result['total'] : 0;
    }

    /**
     * Verifica si existe un registro
     */
    public function exists($where, $params = []) {
        return $this->count($where, $params) > 0;
    }
}
