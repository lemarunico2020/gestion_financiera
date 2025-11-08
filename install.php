<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalación - Sistema de Gestión Financiera</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #3b82f6 0%, #6366f1 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
            padding: 40px;
        }
        h1 { color: #1e293b; margin-bottom: 10px; }
        .subtitle { color: #64748b; margin-bottom: 30px; }
        .step { margin-bottom: 25px; padding: 20px; background: #f8fafc; border-radius: 8px; }
        .step h3 { color: #1e293b; margin-bottom: 10px; font-size: 16px; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .warning { color: #f59e0b; }
        input, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        button {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            width: 100%;
        }
        button:hover { background: #2563eb; }
        button:disabled { background: #94a3b8; cursor: not-allowed; }
        .info-box {
            background: #dbeafe;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #dcfce7;
            border-left: 4px solid #10b981;
            color: #065f46;
        }
        .alert-error {
            background: #fee2e2;
            border-left: 4px solid #ef4444;
            color: #991b1b;
        }
        ul { padding-left: 20px; margin-top: 10px; }
        li { margin-bottom: 5px; }
        code {
            background: #f1f5f9;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Instalación del Sistema</h1>
        <p class="subtitle">Sistema de Gestión Financiera</p>

        <?php
        $paso = $_GET['paso'] ?? '1';
        $error = '';
        $mensaje = '';

        // PASO 1: Verificar extensiones
        if ($paso === '1') {
            $extensiones = ['pdo', 'pdo_mysql', 'mbstring', 'json'];
            $faltantes = [];
            foreach ($extensiones as $ext) {
                if (!extension_loaded($ext)) {
                    $faltantes[] = $ext;
                }
            }

            echo '<div class="step">';
            echo '<h3>📋 Paso 1: Verificación de Requisitos</h3>';

            if (empty($faltantes)) {
                echo '<p class="success">✓ Todas las extensiones PHP requeridas están instaladas</p>';
                echo '<ul>';
                foreach ($extensiones as $ext) {
                    echo "<li class='success'>✓ $ext</li>";
                }
                echo '</ul>';
                echo '<button onclick="location.href=\'?paso=2\'">Continuar →</button>';
            } else {
                echo '<p class="error">✗ Faltan las siguientes extensiones PHP:</p>';
                echo '<ul>';
                foreach ($faltantes as $ext) {
                    echo "<li class='error'>✗ $ext</li>";
                }
                echo '</ul>';
                echo '<p class="warning">Por favor, instala las extensiones faltantes y recarga esta página.</p>';
            }
            echo '</div>';
        }

        // PASO 2: Configurar base de datos
        elseif ($paso === '2') {
            echo '<div class="step">';
            echo '<h3>🗄️ Paso 2: Configuración de Base de Datos</h3>';

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                // Procesar instalación
                $db_host = $_POST['db_host'] ?? 'localhost';
                $db_user = $_POST['db_user'] ?? 'root';
                $db_pass = $_POST['db_pass'] ?? '';
                $db_name = $_POST['db_name'] ?? 'gestion_financiera';

                try {
                    // Conectar a MySQL
                    $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                    // Leer y ejecutar schema
                    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
                    if ($schema === false) {
                        throw new Exception('No se pudo leer el archivo schema.sql');
                    }

                    // Ejecutar SQL
                    $pdo->exec($schema);

                    // Actualizar config.php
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

                    // Crear empresa por defecto
                    $pdo->exec("USE $db_name");
                    $stmt = $pdo->prepare("INSERT INTO empresas (nit, nombre, razon_social, tipo_contribuyente)
                                          VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE nit=nit");
                    $stmt->execute(['900123456-1', 'Mi Empresa', 'Mi Empresa S.A.S.', 'regimen_comun']);

                    echo '<div class="alert alert-success">';
                    echo '<strong>✓ Instalación Exitosa</strong><br>';
                    echo 'La base de datos ha sido creada correctamente.<br><br>';
                    echo '<strong>Credenciales de acceso:</strong><br>';
                    echo 'Email: <code>admin@empresa.com</code><br>';
                    echo 'Password: <code>admin123</code><br>';
                    echo '</div>';

                    echo '<div class="info-box">';
                    echo '<strong>Próximos pasos:</strong>';
                    echo '<ol>';
                    echo '<li>Accede al sistema con las credenciales anteriores</li>';
                    echo '<li>Cambia la contraseña del administrador</li>';
                    echo '<li>Por seguridad, elimina este archivo install.php</li>';
                    echo '</ol>';
                    echo '</div>';

                    echo '<button onclick="location.href=\'public/login.php\'">Ir al Sistema →</button>';

                } catch (PDOException $e) {
                    echo '<div class="alert alert-error">';
                    echo '<strong>Error de conexión:</strong><br>';
                    echo htmlspecialchars($e->getMessage());
                    echo '</div>';
                    echo '<button onclick="location.href=\'?paso=2\'">← Reintentar</button>';
                } catch (Exception $e) {
                    echo '<div class="alert alert-error">';
                    echo '<strong>Error:</strong><br>';
                    echo htmlspecialchars($e->getMessage());
                    echo '</div>';
                    echo '<button onclick="location.href=\'?paso=2\'">← Reintentar</button>';
                }

            } else {
                // Mostrar formulario
                echo '<form method="POST">';
                echo '<label>Host de la base de datos:</label>';
                echo '<input type="text" name="db_host" value="localhost" required>';

                echo '<label>Usuario de MySQL/MariaDB:</label>';
                echo '<input type="text" name="db_user" value="root" required>';

                echo '<label>Contraseña:</label>';
                echo '<input type="password" name="db_pass" placeholder="Dejar vacío si no tiene contraseña">';

                echo '<label>Nombre de la base de datos:</label>';
                echo '<input type="text" name="db_name" value="gestion_financiera" required>';

                echo '<div class="info-box">';
                echo '<strong>Nota:</strong> La base de datos será creada automáticamente si no existe.';
                echo '</div>';

                echo '<button type="submit">Instalar Sistema</button>';
                echo '</form>';
            }

            echo '</div>';
        }
        ?>
    </div>
</body>
</html>
