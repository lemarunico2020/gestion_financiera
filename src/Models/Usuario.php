<?php
/**
 * Modelo de Usuario
 */

require_once __DIR__ . '/Model.php';

class Usuario extends Model {
    protected $table = 'usuarios';

    /**
     * Autentica un usuario
     */
    public function authenticate($email, $password) {
        $usuario = $this->getOne('email = ? AND activo = 1', [$email]);

        if ($usuario && password_verify($password, $usuario['password'])) {
            // Actualizar última sesión
            $this->update($usuario['id'], ['ultima_sesion' => date('Y-m-d H:i:s')]);
            return $usuario;
        }

        return false;
    }

    /**
     * Crea un nuevo usuario
     */
    public function crear($data) {
        // Hashear password
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_HASH_ALGO, ['cost' => PASSWORD_HASH_COST]);
        }

        return $this->insert($data);
    }

    /**
     * Actualiza un usuario
     */
    public function actualizar($id, $data) {
        // Si se está actualizando el password, hashearlo
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_HASH_ALGO, ['cost' => PASSWORD_HASH_COST]);
        }

        return $this->update($id, $data);
    }

    /**
     * Verifica si un email ya existe
     */
    public function emailExists($email, $excludeId = null) {
        $where = 'email = ?';
        $params = [$email];

        if ($excludeId) {
            $where .= ' AND id != ?';
            $params[] = $excludeId;
        }

        return $this->exists($where, $params);
    }
}
