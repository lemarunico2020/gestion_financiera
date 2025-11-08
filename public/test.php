<?php
/**
 * Archivo de diagnóstico
 */

echo "<h1>Diagnóstico del Sistema</h1>";
echo "<hr>";

// 1. Verificar PHP
echo "<h2>1. Versión de PHP</h2>";
echo "Versión: " . phpversion() . "<br>";
echo "SAPI: " . php_sapi_name() . "<br>";

// 2. Verificar extensiones
echo "<h2>2. Extensiones PHP</h2>";
$extensiones = ['pdo', 'pdo_mysql', 'mbstring', 'json'];
foreach ($extensiones as $ext) {
    $loaded = extension_loaded($ext);
    echo "$ext: " . ($loaded ? '✓ Instalada' : '✗ NO instalada') . "<br>";
}

// 3. Verificar archivos
echo "<h2>3. Archivos del Sistema</h2>";
$archivos = [
    '../config/config.php',
    '../config/database.php',
    '../src/Utils/Auth.php',
    '../src/Models/Usuario.php'
];

foreach ($archivos as $archivo) {
    $ruta = __DIR__ . '/' . $archivo;
    $existe = file_exists($ruta);
    echo "$archivo: " . ($existe ? '✓ Existe' : '✗ NO existe') . "<br>";
}

// 4. Probar carga de config
echo "<h2>4. Carga de Configuración</h2>";
try {
    require_once __DIR__ . '/../config/config.php';
    echo "✓ config.php cargado correctamente<br>";
    echo "APP_NAME: " . (defined('APP_NAME') ? APP_NAME : 'NO DEFINIDO') . "<br>";
    echo "DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NO DEFINIDO') . "<br>";
    echo "DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NO DEFINIDO') . "<br>";
} catch (Exception $e) {
    echo "✗ Error al cargar config.php: " . $e->getMessage() . "<br>";
}

// 5. Probar conexión a BD
echo "<h2>5. Conexión a Base de Datos</h2>";
try {
    require_once __DIR__ . '/../config/database.php';
    $db = Database::getInstance();
    echo "✓ Conexión a base de datos exitosa<br>";

    // Verificar tablas
    $tablas = $db->query("SHOW TABLES");
    echo "Tablas encontradas: " . count($tablas) . "<br>";

} catch (Exception $e) {
    echo "✗ Error de conexión: " . $e->getMessage() . "<br>";
}

// 6. Verificar permisos de sesión
echo "<h2>6. Sesiones PHP</h2>";
$session_path = session_save_path();
echo "Ruta de sesiones: " . ($session_path ?: 'Por defecto') . "<br>";
echo "Session status: " . session_status() . " (1=deshabilitado, 2=activo)<br>";

// 7. Display errors
echo "<h2>7. Configuración de Errores</h2>";
echo "display_errors: " . ini_get('display_errors') . "<br>";
echo "error_reporting: " . ini_get('error_reporting') . "<br>";

echo "<hr>";
echo "<p><strong>Si todos los checks están OK, el sistema debería funcionar.</strong></p>";
echo "<p><a href='login.php'>Ir al Login</a></p>";
?>
