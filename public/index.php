<?php
/**
 * Página principal - Redirige al dashboard o login
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/Auth.php';

// Verificar si está autenticado
if (Auth::check()) {
    // Redirigir al dashboard
    redirect(APP_URL . '/public/dashboard.php');
} else {
    // Redirigir al login
    redirect(APP_URL . '/public/login.php');
}
