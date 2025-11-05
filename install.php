<?php
/**
 * Script de Instalación
 * Este script debe ejecutarse UNA SOLA VEZ para configurar la base de datos
 */

// Solo permitir ejecución desde CLI o localhost
if (php_sapi_name() !== 'cli' && $_SERVER['REMOTE_ADDR'] !== '127.0.0.1' && $_SERVER['REMOTE_ADDR'] !== '::1') {
    die('Este script solo puede ejecutarse desde localhost o CLI');
}

echo "===========================================\n";
echo "  INSTALACIÓN - SISTEMA GESTIÓN FINANCIERA\n";
echo "===========================================\n\n";

// Verificar extensiones PHP requeridas
echo "1. Verificando extensiones PHP...\n";
$required_extensions = ['pdo', 'pdo_mysql', 'mbstring', 'json'];
$missing = [];

foreach ($required_extensions as $ext) {
    if (!extension_loaded($ext)) {
        $missing[] = $ext;
        echo "   ✗ $ext - NO INSTALADA\n";
    } else {
        echo "   ✓ $ext\n";
    }
}

if (!empty($missing)) {
    die("\nError: Faltan extensiones PHP requeridas: " . implode(', ', $missing) . "\n");
}

echo "\n2. Configurando conexión a base de datos...\n";

// Solicitar datos de conexión
if (php_sapi_name() === 'cli') {
    echo "Host de la base de datos [localhost]: ";
    $db_host = trim(fgets(STDIN)) ?: 'localhost';

    echo "Usuario de la base de datos [root]: ";
    $db_user = trim(fgets(STDIN)) ?: 'root';

    echo "Contraseña de la base de datos: ";
    $db_pass = trim(fgets(STDIN));

    echo "Nombre de la base de datos [gestion_financiera]: ";
    $db_name = trim(fgets(STDIN)) ?: 'gestion_financiera';
} else {
    $db_host = 'localhost';
    $db_user = 'root';
    $db_pass = '';
    $db_name = 'gestion_financiera';
}

// Intentar conexión
echo "\n3. Conectando a MariaDB/MySQL...\n";
try {
    $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "   ✓ Conexión exitosa\n";
} catch (PDOException $e) {
    die("\n✗ Error de conexión: " . $e->getMessage() . "\n");
}

// Leer y ejecutar el schema SQL
echo "\n4. Creando base de datos y tablas...\n";
$schema_file = __DIR__ . '/database/schema.sql';

if (!file_exists($schema_file)) {
    die("✗ Error: No se encuentra el archivo schema.sql\n");
}

$sql = file_get_contents($schema_file);

try {
    // Ejecutar el SQL
    $pdo->exec($sql);
    echo "   ✓ Base de datos creada exitosamente\n";
    echo "   ✓ Tablas creadas exitosamente\n";
    echo "   ✓ Datos iniciales insertados\n";
} catch (PDOException $e) {
    die("\n✗ Error al crear base de datos: " . $e->getMessage() . "\n");
}

// Actualizar archivo de configuración
echo "\n5. Actualizando archivo de configuración...\n";
$config_file = __DIR__ . '/config/config.php';
$config_content = file_get_contents($config_file);

$config_content = preg_replace(
    "/define\('DB_HOST', '.*?'\);/",
    "define('DB_HOST', '$db_host');",
    $config_content
);

$config_content = preg_replace(
    "/define\('DB_NAME', '.*?'\);/",
    "define('DB_NAME', '$db_name');",
    $config_content
);

$config_content = preg_replace(
    "/define\('DB_USER', '.*?'\);/",
    "define('DB_USER', '$db_user');",
    $config_content
);

$config_content = preg_replace(
    "/define\('DB_PASS', '.*?'\);/",
    "define('DB_PASS', '$db_pass');",
    $config_content
);

file_put_contents($config_file, $config_content);
echo "   ✓ Configuración actualizada\n";

// Crear empresa por defecto
echo "\n6. Creando empresa por defecto...\n";
try {
    $pdo->exec("USE $db_name");

    $stmt = $pdo->prepare("INSERT INTO empresas (nit, nombre, razon_social, tipo_contribuyente)
                          VALUES (?, ?, ?, ?)");
    $stmt->execute(['900123456-1', 'Mi Empresa', 'Mi Empresa S.A.S.', 'regimen_comun']);

    echo "   ✓ Empresa creada (ID: 1)\n";
} catch (PDOException $e) {
    echo "   ⚠ Empresa ya existe o error: " . $e->getMessage() . "\n";
}

// Verificar permisos de carpetas
echo "\n7. Verificando permisos de carpetas...\n";
$upload_dir = __DIR__ . '/public/uploads';
if (!is_writable($upload_dir)) {
    echo "   ⚠ Advertencia: La carpeta uploads no tiene permisos de escritura\n";
    echo "     Ejecute: chmod -R 775 $upload_dir\n";
} else {
    echo "   ✓ Permisos correctos\n";
}

echo "\n===========================================\n";
echo "  ✓ INSTALACIÓN COMPLETADA EXITOSAMENTE\n";
echo "===========================================\n\n";

echo "Credenciales de acceso:\n";
echo "  Email:    admin@empresa.com\n";
echo "  Password: admin123\n\n";

echo "URL de acceso:\n";
echo "  http://localhost/gestion_financiera/public/\n\n";

echo "IMPORTANTE: \n";
echo "  1. Cambie la contraseña del administrador\n";
echo "  2. Elimine o proteja este archivo (install.php) después de la instalación\n";
echo "  3. Configure SSL/HTTPS en producción\n";
echo "  4. Actualice los valores de impuestos en la configuración si es necesario\n\n";

echo "Para eliminar este archivo de instalación, ejecute:\n";
echo "  rm install.php\n\n";
