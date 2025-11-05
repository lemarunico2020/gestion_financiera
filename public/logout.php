<?php
/**
 * Cerrar sesión
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Utils/Auth.php';

Auth::logout();
redirect(APP_URL . '/public/login.php');
