<?php
/**
 * Archivo de configuración general
 * Sistema de Gestión Financiera
 */

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_financiera');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuración de la aplicación
define('APP_NAME', 'Sistema de Gestión Financiera');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/gestion_financiera');

// Configuración de sesiones
define('SESSION_LIFETIME', 7200); // 2 horas en segundos

// Configuración de seguridad
define('PASSWORD_HASH_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_HASH_COST', 10);

// Configuración de archivos
define('UPLOAD_MAX_SIZE', 5242880); // 5MB en bytes
define('UPLOAD_DIR', __DIR__ . '/../public/uploads/');
define('ALLOWED_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png']);

// Zona horaria
date_default_timezone_set('America/Bogota');

// Configuración de errores (cambiar en producción)
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/php-errors.log');
}

// Configuración regional Colombia
define('LOCALE', 'es_CO');
define('CURRENCY', 'COP');
define('CURRENCY_SYMBOL', '$');

// Impuestos Colombia
define('IVA_GENERAL', 19); // 19%
define('IVA_REDUCIDO', 5);  // 5%
define('IVA_EXCLUIDO', 0);  // 0%

// Retenciones
define('RETENCION_IVA', 15); // 15% sobre el IVA
define('UVT_ACTUAL', 47065); // UVT para 2024 (actualizar anualmente)
define('SALARIO_MINIMO', 1300000); // Salario mínimo 2024 (actualizar anualmente)

// Rutas
define('ROOT_PATH', dirname(__DIR__));
define('SRC_PATH', ROOT_PATH . '/src');
define('PUBLIC_PATH', ROOT_PATH . '/public');

// Función para autoload de clases
spl_autoload_register(function ($class) {
    $file = SRC_PATH . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Función auxiliar para escapar HTML
function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Función auxiliar para formatear moneda
function formatMoney($amount) {
    return CURRENCY_SYMBOL . ' ' . number_format($amount, 2, ',', '.');
}

// Función auxiliar para formatear fecha
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '';
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date($format, $timestamp);
}

// Función auxiliar para redireccionar
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// Función auxiliar para JSON response
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
