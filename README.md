# Sistema de Gestión Financiera

Sistema completo de gestión financiera para empresas colombianas, desarrollado en PHP con base de datos MariaDB/MySQL, cumpliendo con la normatividad tributaria colombiana.

## 🚀 Características Principales

### Módulos Implementados

- ✅ **Gestión de Ingresos**: Registro detallado de ingresos con retenciones
- ✅ **Gestión de Gastos**: Control de gastos operacionales y no operacionales
- ✅ **Flujo de Caja**: Seguimiento en tiempo real del flujo de efectivo
- ✅ **Impuestos Colombianos**: Cálculo automático de IVA, retención en la fuente, ICA
- ✅ **Estado de P&G**: Generación automática de Estado de Pérdidas y Ganancias
- ✅ **Balance General**: Reportes de balance con base al PUC colombiano
- ✅ **Gestión de Documentos**: Carga y almacenamiento de facturas (PDF, JPG, PNG)
- ✅ **Terceros**: Gestión de clientes y proveedores
- ✅ **Dashboard**: Panel de control con KPIs en tiempo real
- ✅ **Autenticación**: Sistema seguro de login con roles

### Cumplimiento Normativo Colombiano

- **Plan Único de Cuentas (PUC)** simplificado
- **Retención en la fuente** con conceptos más comunes
- **IVA**: General (19%), Reducido (5%)
- **Retención de IVA**: 15%
- **Retención de ICA**
- **UVT** y **Salario Mínimo** configurables
- **Tipos de contribuyente**: Gran contribuyente, Régimen común, Régimen simple

## 📋 Requisitos del Sistema

### Servidor Web
- Apache 2.4+ con mod_rewrite
- PHP 7.4 o superior
- MariaDB 10.3+ o MySQL 5.7+

### Extensiones PHP Requeridas
- PDO
- pdo_mysql
- mbstring
- json
- gd (para procesamiento de imágenes)
- fileinfo

## 🛠️ Instalación

### 1. Clonar el Repositorio

```bash
git clone https://github.com/lemarunico2020/gestion_financiera.git
cd gestion_financiera
```

### 2. Configurar Permisos

```bash
chmod -R 755 .
chmod -R 775 public/uploads
```

### 3. Configurar Apache

Crear un Virtual Host o copiar el proyecto a la carpeta `htdocs` (XAMPP/WAMP) o `www` (LAMP).

**Opción A: Virtual Host (Recomendado)**

```apache
<VirtualHost *:80>
    ServerName gestion-financiera.local
    DocumentRoot /ruta/a/gestion_financiera/public

    <Directory /ruta/a/gestion_financiera/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

No olvides agregar al archivo `hosts`:
```
127.0.0.1 gestion-financiera.local
```

**Opción B: Carpeta htdocs**

Simplemente copia la carpeta a `C:\xampp\htdocs\` (Windows) o `/opt/lampp/htdocs/` (Linux).

### 4. Crear Base de Datos

Puedes crear la base de datos de dos formas:

**Opción A: Usar el instalador automático (Recomendado)**

Accede desde el navegador:
```
http://localhost/gestion_financiera/install.php
```

O ejecuta desde línea de comandos:
```bash
php install.php
```

**Opción B: Importar manualmente**

```bash
mysql -u root -p < database/schema.sql
```

O desde phpMyAdmin:
1. Crear base de datos: `gestion_financiera`
2. Importar el archivo: `database/schema.sql`

### 5. Configurar Conexión a BD

El instalador lo hace automáticamente, pero si lo haces manualmente, edita `config/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_financiera');
define('DB_USER', 'tu_usuario');
define('DB_PASS', 'tu_contraseña');
```

### 6. Acceder al Sistema

```
http://localhost/gestion_financiera/public/
```

**Credenciales por defecto:**
- Email: `admin@empresa.com`
- Password: `admin123`

⚠️ **IMPORTANTE**: Cambia la contraseña después del primer acceso.

## 📁 Estructura del Proyecto

```
gestion_financiera/
├── config/
│   ├── config.php          # Configuración general
│   └── database.php        # Clase de conexión a BD
├── database/
│   └── schema.sql          # Esquema de base de datos
├── public/
│   ├── css/
│   │   └── style.css       # Estilos principales
│   ├── js/
│   │   └── main.js         # JavaScript principal
│   ├── uploads/            # Archivos subidos (facturas, documentos)
│   │   ├── facturas/
│   │   └── documentos/
│   ├── index.php           # Punto de entrada
│   ├── login.php           # Página de login
│   ├── logout.php          # Cerrar sesión
│   ├── dashboard.php       # Panel principal
│   ├── ingresos.php        # Gestión de ingresos
│   ├── gastos.php          # Gestión de gastos
│   ├── flujo_caja.php      # Flujo de caja
│   ├── impuestos.php       # Gestión de impuestos
│   ├── reportes_pg.php     # Estado P&G
│   ├── balance.php         # Balance general
│   ├── terceros.php        # Clientes y proveedores
│   └── documentos.php      # Gestión de documentos
├── src/
│   ├── Controllers/        # Controladores (futuro)
│   ├── Models/             # Modelos de datos
│   │   ├── Model.php       # Modelo base
│   │   ├── Usuario.php
│   │   ├── Empresa.php
│   │   ├── Ingreso.php
│   │   ├── Gasto.php
│   │   ├── FlujoCaja.php
│   │   ├── Impuesto.php
│   │   ├── Documento.php
│   │   ├── EstadoPG.php
│   │   ├── Tercero.php
│   │   └── Categoria.php
│   ├── Utils/
│   │   └── Auth.php        # Autenticación y sesiones
│   └── Views/
│       ├── layout_header.php
│       └── layout_footer.php
├── .htaccess               # Configuración Apache
├── install.php             # Instalador automático
└── README.md
```

## 🔐 Seguridad

### Características de Seguridad Implementadas

- ✅ Autenticación con contraseñas hasheadas (bcrypt)
- ✅ Protección CSRF
- ✅ Sesiones seguras con timeout
- ✅ Prepared statements (prevención SQL injection)
- ✅ Validación de archivos subidos
- ✅ Headers de seguridad (X-Frame-Options, XSS-Protection, etc.)
- ✅ Prevención de acceso a archivos sensibles vía .htaccess
- ✅ Roles de usuario (admin, contador, usuario)

### Recomendaciones para Producción

1. **Cambiar credenciales**: Modifica el usuario admin por defecto
2. **Configurar HTTPS**: Usa SSL/TLS en producción
3. **Eliminar instalador**: Borra `install.php` después de instalar
4. **Actualizar config.php**:
   - Cambia `DEBUG_MODE` a `false`
   - Actualiza `APP_URL` con tu dominio
5. **Configurar backups**: Programa backups automáticos de la BD
6. **Permisos**: Asegura que los archivos no sean escribibles por el servidor web (excepto uploads)

## 📊 Base de Datos

### Tablas Principales

| Tabla | Descripción |
|-------|-------------|
| `usuarios` | Usuarios del sistema |
| `empresas` | Información de empresas |
| `terceros` | Clientes y proveedores |
| `categorias` | Categorías de ingresos/gastos |
| `ingresos` | Registro de ingresos |
| `gastos` | Registro de gastos |
| `flujo_caja` | Movimientos de flujo de caja |
| `impuestos` | Impuestos y declaraciones |
| `documentos` | Facturas y documentos |
| `estados_pg` | Estados de P&G generados |
| `balances` | Balances generados |
| `cuentas_contables` | Plan Único de Cuentas (PUC) |
| `conceptos_retencion` | Conceptos de retención fuente |

### Datos Pre-cargados

El sistema incluye:
- ✅ Usuario administrador
- ✅ 10 conceptos de retención en la fuente más comunes
- ✅ 6 categorías de ingresos
- ✅ 13 categorías de gastos
- ✅ PUC simplificado (63 cuentas básicas)
- ✅ Configuración de impuestos colombianos

## 🎨 Funcionalidades por Módulo

### Dashboard
- KPIs del mes actual (ingresos, gastos, flujo neto, saldo)
- Gráfico de ingresos por categoría
- Gráfico de gastos por categoría
- Flujo de caja mensual del año
- Alertas de impuestos pendientes

### Ingresos
- Registro de ingresos con cálculo automático de impuestos
- Aplicación de retenciones (fuente, IVA, ICA)
- Estados: Pendiente, Pagado, Anulado
- Vinculación con terceros (clientes)
- Carga de facturas en PDF/JPG
- Reportes por período, categoría, tercero

### Gastos
- Registro de gastos con clasificación
- Tipos: Operacional, No operacional, Financiero, Fiscal
- Cálculo de retenciones según concepto
- Gastos deducibles/no deducibles
- Vinculación con proveedores
- Carga de comprobantes

### Flujo de Caja
- Saldo en tiempo real
- Vista diaria, mensual, anual
- Proyecciones
- Exportación a Excel/CSV

### Impuestos
- Cálculo automático de IVA bimestral
- Retención en la fuente mensual
- Alertas de vencimiento
- Registro de pagos
- Estados: Pendiente, Pagado, Extemporáneo

### Reportes
- **Estado P&G**: Comparación entre períodos
- **Balance General**: Con base al PUC
- **Flujo de Caja**: Análisis de liquidez
- Exportación a PDF (futuro)

## 🔧 Configuración

### Impuestos (Actualizar Anualmente)

Edita la tabla `configuracion` o directamente en `config/config.php`:

```php
define('IVA_GENERAL', 19);        // IVA general %
define('IVA_REDUCIDO', 5);        // IVA reducido %
define('UVT_ACTUAL', 47065);      // UVT 2024
define('SALARIO_MINIMO', 1300000); // Salario mínimo 2024
```

### Tamaño de Archivos

En `.htaccess` o `php.ini`:

```apache
php_value upload_max_filesize 5M
php_value post_max_size 6M
```

## 🐛 Solución de Problemas

### Error: "No se puede conectar a la base de datos"
- Verifica que MariaDB/MySQL esté corriendo
- Revisa las credenciales en `config/config.php`
- Comprueba que la base de datos existe

### Error: "No se pueden subir archivos"
- Verifica permisos: `chmod -R 775 public/uploads`
- Comprueba límites de upload en PHP

### Errores de sesión
- Verifica que la carpeta de sesiones de PHP tenga permisos de escritura
- Aumenta `session.gc_maxlifetime` en php.ini

### Error 404 al acceder
- Verifica que mod_rewrite esté habilitado
- Comprueba que .htaccess esté presente
- Revisa la ruta en `config/config.php` -> `APP_URL`

## 📝 Uso Básico

### 1. Registrar un Ingreso

1. Ir a **Ingresos** → **Nuevo Ingreso**
2. Completar datos: cliente, fecha, concepto, valor
3. El sistema calcula automáticamente IVA y retenciones
4. Adjuntar factura (opcional)
5. Guardar

### 2. Registrar un Gasto

1. Ir a **Gastos** → **Nuevo Gasto**
2. Completar datos: proveedor, fecha, concepto, valor
3. Seleccionar tipo de gasto y concepto de retención
4. Adjuntar comprobante (opcional)
5. Guardar

### 3. Generar Estado P&G

1. Ir a **Reportes** → **Estado P&G**
2. Seleccionar período (mes/año)
3. Clic en **Generar**
4. Ver resumen o exportar

### 4. Calcular Impuestos

1. Ir a **Impuestos**
2. Clic en **Calcular IVA del período**
3. Revisar cálculo automático
4. Generar declaración
5. Registrar pago cuando se efectúe

## 🚧 Roadmap / Futuras Mejoras

- [ ] Exportación de reportes a PDF
- [ ] Integración con facturación electrónica DIAN
- [ ] Multi-empresa (cambio entre empresas)
- [ ] Módulo de presupuestos
- [ ] Conciliación bancaria
- [ ] Recordatorios automáticos (email)
- [ ] API REST
- [ ] App móvil
- [ ] Integración con pasarelas de pago
- [ ] Módulo de nómina

## 📞 Soporte

Para reportar bugs o solicitar características, crea un issue en GitHub.

## 📄 Licencia

Este proyecto es de código abierto para uso empresarial.

## 🙏 Créditos

Desarrollado con PHP, MariaDB y normatividad colombiana (DIAN, PUC).

---

**Versión**: 1.0.0
**Fecha**: 2025
**Hecho en**: Colombia 🇨🇴
