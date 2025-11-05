<?php
/**
 * Clase para gestionar autenticación y sesiones
 */

class Auth {
    /**
     * Inicia sesión
     */
    public static function login($email, $password) {
        require_once __DIR__ . '/../Models/Usuario.php';

        $usuarioModel = new Usuario();
        $usuario = $usuarioModel->authenticate($email, $password);

        if ($usuario) {
            self::createSession($usuario);
            return true;
        }

        return false;
    }

    /**
     * Crea la sesión del usuario
     */
    private static function createSession($usuario) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Regenerar ID de sesión por seguridad
        session_regenerate_id(true);

        $_SESSION['user_id'] = $usuario['id'];
        $_SESSION['user_nombre'] = $usuario['nombre'];
        $_SESSION['user_email'] = $usuario['email'];
        $_SESSION['user_rol'] = $usuario['rol'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
    }

    /**
     * Cierra sesión
     */
    public static function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        session_destroy();
    }

    /**
     * Verifica si el usuario está autenticado
     */
    public static function check() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
            return false;
        }

        // Verificar timeout de sesión
        if (isset($_SESSION['login_time'])) {
            $elapsed = time() - $_SESSION['login_time'];
            if ($elapsed > SESSION_LIFETIME) {
                self::logout();
                return false;
            }
        }

        return true;
    }

    /**
     * Requiere autenticación (redirige si no está autenticado)
     */
    public static function require() {
        if (!self::check()) {
            redirect(APP_URL . '/public/login.php');
        }
    }

    /**
     * Obtiene el usuario actual
     */
    public static function user() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!self::check()) {
            return null;
        }

        return [
            'id' => $_SESSION['user_id'],
            'nombre' => $_SESSION['user_nombre'],
            'email' => $_SESSION['user_email'],
            'rol' => $_SESSION['user_rol']
        ];
    }

    /**
     * Obtiene el ID del usuario actual
     */
    public static function userId() {
        $user = self::user();
        return $user ? $user['id'] : null;
    }

    /**
     * Verifica si el usuario tiene un rol específico
     */
    public static function hasRole($rol) {
        $user = self::user();
        return $user && $user['rol'] === $rol;
    }

    /**
     * Verifica si el usuario es admin
     */
    public static function isAdmin() {
        return self::hasRole('admin');
    }

    /**
     * Genera un token CSRF
     */
    public static function generateCsrfToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Verifica un token CSRF
     */
    public static function verifyCsrfToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
