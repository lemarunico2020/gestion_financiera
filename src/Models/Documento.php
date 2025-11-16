<?php
/**
 * Modelo de Documentos (Facturas, Comprobantes, etc.)
 */

require_once __DIR__ . '/Model.php';

class Documento extends Model {
    protected $table = 'documentos';

    /**
     * Obtiene documentos por referencia
     */
    public function getPorReferencia($referenciaTipo, $referenciaId) {
        $sql = "SELECT d.*, u.nombre as usuario_nombre
                FROM {$this->table} d
                LEFT JOIN usuarios u ON d.usuario_id = u.id
                WHERE d.referencia_tipo = ?
                  AND d.referencia_id = ?
                ORDER BY d.fecha_subida DESC";

        return $this->db->query($sql, [$referenciaTipo, $referenciaId]);
    }

    /**
     * Obtiene documentos de una empresa con filtros
     */
    public function getDocumentos($empresaId, $tipoDocumento = null, $fechaInicio = null, $fechaFin = null) {
        $sql = "SELECT d.*, u.nombre as usuario_nombre
                FROM {$this->table} d
                LEFT JOIN usuarios u ON d.usuario_id = u.id
                WHERE d.empresa_id = ?";

        $params = [$empresaId];

        if ($tipoDocumento) {
            $sql .= " AND d.tipo_documento = ?";
            $params[] = $tipoDocumento;
        }

        if ($fechaInicio) {
            $sql .= " AND DATE(d.fecha_subida) >= ?";
            $params[] = $fechaInicio;
        }

        if ($fechaFin) {
            $sql .= " AND DATE(d.fecha_subida) <= ?";
            $params[] = $fechaFin;
        }

        $sql .= " ORDER BY d.fecha_subida DESC";

        return $this->db->query($sql, $params);
    }

    /**
     * Sube un documento
     */
    public function subirDocumento($archivo, $data) {
        // Validar tipo de archivo
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ALLOWED_EXTENSIONS)) {
            throw new Exception("Tipo de archivo no permitido. Solo se permiten: " . implode(', ', ALLOWED_EXTENSIONS));
        }

        // Validar tamaño
        if ($archivo['size'] > UPLOAD_MAX_SIZE) {
            throw new Exception("El archivo es demasiado grande. Tamaño máximo: " . (UPLOAD_MAX_SIZE / 1024 / 1024) . "MB");
        }

        // Generar nombre único
        $nombreUnico = uniqid() . '_' . time() . '.' . $extension;

        // Determinar subcarpeta según tipo de documento
        $subcarpeta = $data['tipo_documento'] === 'factura_venta' || $data['tipo_documento'] === 'factura_compra'
            ? 'facturas'
            : 'documentos';

        $rutaDestino = UPLOAD_DIR . $subcarpeta . '/' . $nombreUnico;

        // Crear directorio si no existe
        $directorio = dirname($rutaDestino);
        if (!is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }

        // Mover archivo
        if (!move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
            throw new Exception("Error al subir el archivo");
        }

        // Guardar en base de datos
        $documentoData = [
            'empresa_id' => $data['empresa_id'],
            'tipo_documento' => $data['tipo_documento'],
            'referencia_tipo' => $data['referencia_tipo'],
            'referencia_id' => $data['referencia_id'],
            'nombre_archivo' => $archivo['name'],
            'ruta_archivo' => $subcarpeta . '/' . $nombreUnico,
            'tipo_archivo' => $extension,
            'tamano_kb' => round($archivo['size'] / 1024),
            'descripcion' => $data['descripcion'] ?? '',
            'usuario_id' => $data['usuario_id']
        ];

        $documentoId = $this->insert($documentoData);

        if (!$documentoId) {
            // Si falla la BD, eliminar archivo
            unlink($rutaDestino);
            throw new Exception("Error al guardar el documento en la base de datos");
        }

        return $documentoId;
    }

    /**
     * Elimina un documento (archivo y registro)
     */
    public function eliminarDocumento($id) {
        $documento = $this->getById($id);
        if (!$documento) {
            return false;
        }

        $this->db->beginTransaction();

        try {
            // Eliminar archivo físico
            $rutaCompleta = UPLOAD_DIR . $documento['ruta_archivo'];
            if (file_exists($rutaCompleta)) {
                unlink($rutaCompleta);
            }

            // Eliminar registro
            $sql = "DELETE FROM {$this->table} WHERE id = ?";
            $this->db->execute($sql, [$id]);

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Error al eliminar documento: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtiene la ruta completa de un documento
     */
    public function getRutaCompleta($id) {
        $documento = $this->getById($id);
        if (!$documento) {
            return null;
        }

        return UPLOAD_DIR . $documento['ruta_archivo'];
    }

    /**
     * Cuenta documentos por tipo
     */
    public function contarPorTipo($empresaId) {
        $sql = "SELECT tipo_documento, COUNT(*) as cantidad
                FROM {$this->table}
                WHERE empresa_id = ?
                GROUP BY tipo_documento";

        return $this->db->query($sql, [$empresaId]);
    }
}
