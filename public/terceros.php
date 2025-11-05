<?php
/**
 * Gestión de Terceros (Clientes y Proveedores)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/Auth.php';

Auth::require();

require_once __DIR__ . '/../src/Models/Tercero.php';

$terceroModel = new Tercero();
$usuarioId = Auth::userId();

$mensaje = '';
$error = '';

$accion = $_GET['accion'] ?? 'listar';
$id = $_GET['id'] ?? null;

// Crear o editar tercero
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($accion, ['crear', 'editar'])) {
    $data = [
        'tipo_documento' => $_POST['tipo_documento'],
        'numero_documento' => $_POST['numero_documento'],
        'nombre' => $_POST['nombre'],
        'tipo' => $_POST['tipo'],
        'direccion' => $_POST['direccion'] ?? '',
        'ciudad' => $_POST['ciudad'] ?? '',
        'telefono' => $_POST['telefono'] ?? '',
        'email' => $_POST['email'] ?? '',
        'contacto' => $_POST['contacto'] ?? '',
        'regimen' => $_POST['regimen'],
        'autorretenedor' => isset($_POST['autorretenedor']) ? 1 : 0
    ];

    if ($accion === 'crear') {
        // Verificar si el documento ya existe
        if ($terceroModel->documentoExists($data['tipo_documento'], $data['numero_documento'])) {
            $error = 'Ya existe un tercero con este documento';
        } else {
            if ($terceroModel->insert($data)) {
                $mensaje = 'Tercero registrado exitosamente';
            } else {
                $error = 'Error al registrar el tercero';
            }
        }
    } else {
        if ($terceroModel->documentoExists($data['tipo_documento'], $data['numero_documento'], $id)) {
            $error = 'Ya existe otro tercero con este documento';
        } else {
            if ($terceroModel->update($id, $data)) {
                $mensaje = 'Tercero actualizado exitosamente';
            } else {
                $error = 'Error al actualizar el tercero';
            }
        }
    }
}

// Eliminar tercero
if ($accion === 'eliminar' && $id) {
    if ($terceroModel->delete($id)) {
        $mensaje = 'Tercero eliminado exitosamente';
    } else {
        $error = 'Error al eliminar el tercero';
    }
    $accion = 'listar';
}

// Obtener tercero para editar
$tercero = null;
if ($accion === 'editar' && $id) {
    $tercero = $terceroModel->getById($id);
}

// Filtros para listado
$tipo = $_GET['tipo'] ?? '';
$busqueda = $_GET['busqueda'] ?? '';

// Obtener terceros
if ($busqueda) {
    $terceros = $terceroModel->buscar($busqueda);
} elseif ($tipo) {
    if ($tipo === 'cliente') {
        $terceros = $terceroModel->getClientes();
    } elseif ($tipo === 'proveedor') {
        $terceros = $terceroModel->getProveedores();
    } else {
        $terceros = $terceroModel->getAll('activo = 1', [], 'nombre ASC');
    }
} else {
    $terceros = $terceroModel->getAll('activo = 1', [], 'nombre ASC');
}

$pageTitle = 'Gestión de Terceros';
?>

<?php include __DIR__ . '/../src/Views/layout_header.php'; ?>

<div class="page-header">
    <h1><?php echo $pageTitle; ?></h1>
    <?php if ($accion === 'listar'): ?>
        <a href="?accion=crear" class="btn btn-primary">+ Nuevo Tercero</a>
    <?php endif; ?>
</div>

<?php if ($mensaje): ?>
    <div class="alert alert-success"><?php echo h($mensaje); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo h($error); ?></div>
<?php endif; ?>

<?php if ($accion === 'listar'): ?>
    <!-- Filtros -->
    <div class="card">
        <div class="card-body">
            <form method="GET" class="form-row">
                <div class="form-group">
                    <label>Tipo</label>
                    <select name="tipo">
                        <option value="">Todos</option>
                        <option value="cliente" <?php echo $tipo === 'cliente' ? 'selected' : ''; ?>>Clientes</option>
                        <option value="proveedor" <?php echo $tipo === 'proveedor' ? 'selected' : ''; ?>>Proveedores</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Buscar</label>
                    <input type="text" name="busqueda" placeholder="Nombre o documento..." value="<?php echo h($busqueda); ?>">
                </div>
                <div class="form-group" style="align-self: flex-end;">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <a href="?accion=listar" class="btn btn-secondary">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista de Terceros -->
    <div class="card">
        <div class="card-header">
            <h3>Terceros Registrados (<?php echo count($terceros); ?>)</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tipo Doc</th>
                            <th>Documento</th>
                            <th>Nombre/Razón Social</th>
                            <th>Tipo</th>
                            <th>Ciudad</th>
                            <th>Teléfono</th>
                            <th>Email</th>
                            <th>Régimen</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($terceros)): ?>
                            <tr>
                                <td colspan="9" class="text-center">No hay terceros registrados</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($terceros as $t): ?>
                                <tr>
                                    <td><?php echo h($t['tipo_documento']); ?></td>
                                    <td><?php echo h($t['numero_documento']); ?></td>
                                    <td><strong><?php echo h($t['nombre']); ?></strong></td>
                                    <td>
                                        <?php
                                        $badgeClass = $t['tipo'] === 'cliente' ? 'badge-success' : ($t['tipo'] === 'proveedor' ? 'badge-danger' : 'badge-info');
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?>"><?php echo h(ucfirst($t['tipo'])); ?></span>
                                    </td>
                                    <td><?php echo h($t['ciudad'] ?: '-'); ?></td>
                                    <td><?php echo h($t['telefono'] ?: '-'); ?></td>
                                    <td><?php echo h($t['email'] ?: '-'); ?></td>
                                    <td><small><?php echo h(str_replace('_', ' ', ucfirst($t['regimen']))); ?></small></td>
                                    <td>
                                        <a href="?accion=editar&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                        <a href="?accion=eliminar&id=<?php echo $t['id']; ?>"
                                           onclick="return confirm('¿Eliminar este tercero?')"
                                           class="btn btn-sm btn-danger">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif (in_array($accion, ['crear', 'editar'])): ?>
    <!-- Formulario de Tercero -->
    <div class="card">
        <div class="card-header">
            <h3><?php echo $accion === 'crear' ? 'Nuevo Tercero' : 'Editar Tercero'; ?></h3>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="tipo">Tipo *</label>
                        <select id="tipo" name="tipo" required>
                            <option value="cliente" <?php echo ($tercero['tipo'] ?? 'cliente') === 'cliente' ? 'selected' : ''; ?>>Cliente</option>
                            <option value="proveedor" <?php echo ($tercero['tipo'] ?? '') === 'proveedor' ? 'selected' : ''; ?>>Proveedor</option>
                            <option value="ambos" <?php echo ($tercero['tipo'] ?? '') === 'ambos' ? 'selected' : ''; ?>>Ambos</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tipo_documento">Tipo Documento *</label>
                        <select id="tipo_documento" name="tipo_documento" required>
                            <option value="CC" <?php echo ($tercero['tipo_documento'] ?? 'CC') === 'CC' ? 'selected' : ''; ?>>Cédula (CC)</option>
                            <option value="NIT" <?php echo ($tercero['tipo_documento'] ?? '') === 'NIT' ? 'selected' : ''; ?>>NIT</option>
                            <option value="CE" <?php echo ($tercero['tipo_documento'] ?? '') === 'CE' ? 'selected' : ''; ?>>Cédula Extranjería (CE)</option>
                            <option value="PASAPORTE" <?php echo ($tercero['tipo_documento'] ?? '') === 'PASAPORTE' ? 'selected' : ''; ?>>Pasaporte</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="numero_documento">Número Documento *</label>
                        <input type="text" id="numero_documento" name="numero_documento" required
                               value="<?php echo h($tercero['numero_documento'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="nombre">Nombre/Razón Social *</label>
                    <input type="text" id="nombre" name="nombre" required
                           value="<?php echo h($tercero['nombre'] ?? ''); ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="direccion">Dirección</label>
                        <input type="text" id="direccion" name="direccion"
                               value="<?php echo h($tercero['direccion'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="ciudad">Ciudad</label>
                        <input type="text" id="ciudad" name="ciudad"
                               value="<?php echo h($tercero['ciudad'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="telefono">Teléfono</label>
                        <input type="text" id="telefono" name="telefono"
                               value="<?php echo h($tercero['telefono'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email"
                               value="<?php echo h($tercero['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="contacto">Persona de Contacto</label>
                        <input type="text" id="contacto" name="contacto"
                               value="<?php echo h($tercero['contacto'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="regimen">Régimen *</label>
                        <select id="regimen" name="regimen" required>
                            <option value="responsable_iva" <?php echo ($tercero['regimen'] ?? 'responsable_iva') === 'responsable_iva' ? 'selected' : ''; ?>>Responsable IVA</option>
                            <option value="no_responsable_iva" <?php echo ($tercero['regimen'] ?? '') === 'no_responsable_iva' ? 'selected' : ''; ?>>No responsable IVA</option>
                            <option value="gran_contribuyente" <?php echo ($tercero['regimen'] ?? '') === 'gran_contribuyente' ? 'selected' : ''; ?>>Gran Contribuyente</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="autorretenedor" value="1"
                                <?php echo ($tercero['autorretenedor'] ?? 0) ? 'checked' : ''; ?>>
                            Autorretenedor
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $accion === 'crear' ? 'Registrar Tercero' : 'Actualizar Tercero'; ?>
                    </button>
                    <a href="?accion=listar" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../src/Views/layout_footer.php'; ?>
