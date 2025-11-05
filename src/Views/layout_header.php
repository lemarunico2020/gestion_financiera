<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? h($pageTitle) . ' - ' : ''; ?><?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/public/css/style.css">
    <?php if (isset($extraCss)): ?>
        <?php foreach ($extraCss as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><?php echo APP_NAME; ?></h2>
            </div>

            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="<?php echo APP_URL; ?>/public/dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                            <span class="icon">📊</span>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo APP_URL; ?>/public/ingresos.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'ingresos.php' ? 'active' : ''; ?>">
                            <span class="icon">💰</span>
                            <span>Ingresos</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo APP_URL; ?>/public/gastos.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'gastos.php' ? 'active' : ''; ?>">
                            <span class="icon">💸</span>
                            <span>Gastos</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo APP_URL; ?>/public/flujo_caja.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'flujo_caja.php' ? 'active' : ''; ?>">
                            <span class="icon">📈</span>
                            <span>Flujo de Caja</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo APP_URL; ?>/public/impuestos.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'impuestos.php' ? 'active' : ''; ?>">
                            <span class="icon">📋</span>
                            <span>Impuestos</span>
                        </a>
                    </li>
                    <li class="separator"></li>
                    <li>
                        <a href="<?php echo APP_URL; ?>/public/reportes_pg.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reportes_pg.php' ? 'active' : ''; ?>">
                            <span class="icon">📑</span>
                            <span>Estado P&G</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo APP_URL; ?>/public/balance.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'balance.php' ? 'active' : ''; ?>">
                            <span class="icon">⚖️</span>
                            <span>Balance General</span>
                        </a>
                    </li>
                    <li class="separator"></li>
                    <li>
                        <a href="<?php echo APP_URL; ?>/public/terceros.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'terceros.php' ? 'active' : ''; ?>">
                            <span class="icon">👥</span>
                            <span>Terceros</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo APP_URL; ?>/public/documentos.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'documentos.php' ? 'active' : ''; ?>">
                            <span class="icon">📄</span>
                            <span>Documentos</span>
                        </a>
                    </li>
                    <?php if (Auth::isAdmin()): ?>
                        <li class="separator"></li>
                        <li>
                            <a href="<?php echo APP_URL; ?>/public/configuracion.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'configuracion.php' ? 'active' : ''; ?>">
                                <span class="icon">⚙️</span>
                                <span>Configuración</span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>

            <div class="sidebar-footer">
                <div class="user-info">
                    <p><strong><?php echo h(Auth::user()['nombre']); ?></strong></p>
                    <p><small><?php echo h(Auth::user()['email']); ?></small></p>
                </div>
                <a href="<?php echo APP_URL; ?>/public/logout.php" class="btn btn-sm btn-logout">
                    Cerrar Sesión
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="main-content">
            <header class="top-bar">
                <div class="breadcrumb">
                    <?php if (isset($breadcrumb)): ?>
                        <?php echo $breadcrumb; ?>
                    <?php else: ?>
                        <span><?php echo isset($pageTitle) ? h($pageTitle) : 'Dashboard'; ?></span>
                    <?php endif; ?>
                </div>
                <div class="top-bar-actions">
                    <span class="date"><?php echo strftime('%d de %B, %Y'); ?></span>
                </div>
            </header>

            <main class="content">
