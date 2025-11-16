-- Base de datos para Gestión Financiera - Normatividad Colombiana
-- Compatible con MariaDB/MySQL

CREATE DATABASE IF NOT EXISTS gestion_financiera CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_financiera;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'contador', 'usuario') DEFAULT 'usuario',
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultima_sesion TIMESTAMP NULL,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de empresas
CREATE TABLE empresas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nit VARCHAR(20) UNIQUE NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    razon_social VARCHAR(200) NOT NULL,
    direccion VARCHAR(200),
    ciudad VARCHAR(100),
    telefono VARCHAR(20),
    email VARCHAR(100),
    representante_legal VARCHAR(100),
    tipo_contribuyente ENUM('gran_contribuyente', 'regimen_comun', 'regimen_simple') DEFAULT 'regimen_comun',
    autorretenedor TINYINT(1) DEFAULT 0,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    activo TINYINT(1) DEFAULT 1,
    INDEX idx_nit (nit)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Plan Único de Cuentas (PUC) - Simplificado
CREATE TABLE cuentas_contables (
    id INT PRIMARY KEY AUTO_INCREMENT,
    codigo VARCHAR(20) UNIQUE NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    tipo ENUM('activo', 'pasivo', 'patrimonio', 'ingreso', 'gasto', 'costo') NOT NULL,
    naturaleza ENUM('debito', 'credito') NOT NULL,
    nivel INT NOT NULL, -- 1=clase, 2=grupo, 3=cuenta, 4=subcuenta
    cuenta_padre_id INT NULL,
    acepta_movimiento TINYINT(1) DEFAULT 1,
    descripcion TEXT,
    activo TINYINT(1) DEFAULT 1,
    FOREIGN KEY (cuenta_padre_id) REFERENCES cuentas_contables(id),
    INDEX idx_codigo (codigo),
    INDEX idx_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Terceros (Clientes y Proveedores)
CREATE TABLE terceros (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tipo_documento ENUM('CC', 'NIT', 'CE', 'PASAPORTE') NOT NULL,
    numero_documento VARCHAR(20) UNIQUE NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    tipo ENUM('cliente', 'proveedor', 'ambos') NOT NULL,
    direccion VARCHAR(200),
    ciudad VARCHAR(100),
    telefono VARCHAR(20),
    email VARCHAR(100),
    contacto VARCHAR(100),
    regimen ENUM('responsable_iva', 'no_responsable_iva', 'gran_contribuyente') DEFAULT 'no_responsable_iva',
    autorretenedor TINYINT(1) DEFAULT 0,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    activo TINYINT(1) DEFAULT 1,
    INDEX idx_documento (numero_documento),
    INDEX idx_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Categorías para ingresos y gastos
CREATE TABLE categorias (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    tipo ENUM('ingreso', 'gasto') NOT NULL,
    descripcion TEXT,
    cuenta_contable_id INT,
    color VARCHAR(7), -- Color hex para reportes
    activo TINYINT(1) DEFAULT 1,
    FOREIGN KEY (cuenta_contable_id) REFERENCES cuentas_contables(id),
    INDEX idx_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Conceptos de retención (Retención en la fuente)
CREATE TABLE conceptos_retencion (
    id INT PRIMARY KEY AUTO_INCREMENT,
    codigo VARCHAR(10) UNIQUE NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    porcentaje_general DECIMAL(5,2) NOT NULL,
    base_minima DECIMAL(15,2) DEFAULT 0,
    descripcion TEXT,
    activo TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ingresos
CREATE TABLE ingresos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    empresa_id INT NOT NULL,
    tercero_id INT,
    categoria_id INT,
    fecha DATE NOT NULL,
    concepto VARCHAR(200) NOT NULL,
    descripcion TEXT,
    subtotal DECIMAL(15,2) NOT NULL,
    iva DECIMAL(15,2) DEFAULT 0,
    iva_porcentaje DECIMAL(5,2) DEFAULT 0,
    retencion_fuente DECIMAL(15,2) DEFAULT 0,
    retencion_iva DECIMAL(15,2) DEFAULT 0,
    retencion_ica DECIMAL(15,2) DEFAULT 0,
    total DECIMAL(15,2) NOT NULL,
    numero_factura VARCHAR(50),
    forma_pago ENUM('efectivo', 'transferencia', 'cheque', 'tarjeta', 'credito') NOT NULL,
    estado ENUM('pendiente', 'pagado', 'anulado') DEFAULT 'pendiente',
    fecha_pago DATE NULL,
    cuenta_banco VARCHAR(100),
    observaciones TEXT,
    usuario_id INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id),
    FOREIGN KEY (tercero_id) REFERENCES terceros(id),
    FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    INDEX idx_fecha (fecha),
    INDEX idx_estado (estado),
    INDEX idx_empresa (empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Gastos
CREATE TABLE gastos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    empresa_id INT NOT NULL,
    tercero_id INT,
    categoria_id INT,
    fecha DATE NOT NULL,
    concepto VARCHAR(200) NOT NULL,
    descripcion TEXT,
    subtotal DECIMAL(15,2) NOT NULL,
    iva DECIMAL(15,2) DEFAULT 0,
    iva_porcentaje DECIMAL(5,2) DEFAULT 0,
    retencion_fuente DECIMAL(15,2) DEFAULT 0,
    concepto_retencion_id INT NULL,
    retencion_iva DECIMAL(15,2) DEFAULT 0,
    retencion_ica DECIMAL(15,2) DEFAULT 0,
    total DECIMAL(15,2) NOT NULL,
    numero_factura VARCHAR(50),
    forma_pago ENUM('efectivo', 'transferencia', 'cheque', 'tarjeta', 'credito') NOT NULL,
    estado ENUM('pendiente', 'pagado', 'anulado') DEFAULT 'pendiente',
    fecha_pago DATE NULL,
    cuenta_banco VARCHAR(100),
    tipo_gasto ENUM('operacional', 'no_operacional', 'financiero', 'fiscal') DEFAULT 'operacional',
    deducible TINYINT(1) DEFAULT 1,
    observaciones TEXT,
    usuario_id INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id),
    FOREIGN KEY (tercero_id) REFERENCES terceros(id),
    FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    FOREIGN KEY (concepto_retencion_id) REFERENCES conceptos_retencion(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    INDEX idx_fecha (fecha),
    INDEX idx_estado (estado),
    INDEX idx_empresa (empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Impuestos
CREATE TABLE impuestos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    empresa_id INT NOT NULL,
    tipo_impuesto ENUM('iva', 'retencion_fuente', 'retencion_iva', 'ica', 'renta', 'otro') NOT NULL,
    periodo VARCHAR(20) NOT NULL, -- Formato: YYYYMM o YYYY
    fecha_limite DATE NOT NULL,
    base_gravable DECIMAL(15,2) DEFAULT 0,
    valor_impuesto DECIMAL(15,2) NOT NULL,
    valor_pagado DECIMAL(15,2) DEFAULT 0,
    saldo DECIMAL(15,2) NOT NULL,
    estado ENUM('pendiente', 'pagado', 'extemporaneo', 'anulado') DEFAULT 'pendiente',
    fecha_pago DATE NULL,
    numero_formulario VARCHAR(50),
    numero_recibo VARCHAR(50),
    observaciones TEXT,
    usuario_id INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    INDEX idx_tipo (tipo_impuesto),
    INDEX idx_periodo (periodo),
    INDEX idx_empresa (empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Flujo de Caja
CREATE TABLE flujo_caja (
    id INT PRIMARY KEY AUTO_INCREMENT,
    empresa_id INT NOT NULL,
    fecha DATE NOT NULL,
    tipo ENUM('ingreso', 'egreso') NOT NULL,
    categoria VARCHAR(100) NOT NULL,
    concepto VARCHAR(200) NOT NULL,
    monto DECIMAL(15,2) NOT NULL,
    saldo_acumulado DECIMAL(15,2) NOT NULL,
    referencia_tipo ENUM('ingreso', 'gasto', 'impuesto', 'otro') NULL,
    referencia_id INT NULL,
    cuenta_banco VARCHAR(100),
    forma_pago ENUM('efectivo', 'transferencia', 'cheque', 'tarjeta') NOT NULL,
    observaciones TEXT,
    usuario_id INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    INDEX idx_fecha (fecha),
    INDEX idx_tipo (tipo),
    INDEX idx_empresa (empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Documentos (Facturas, Soportes, etc.)
CREATE TABLE documentos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    empresa_id INT NOT NULL,
    tipo_documento ENUM('factura_venta', 'factura_compra', 'comprobante', 'retencion', 'ica', 'contrato', 'otro') NOT NULL,
    referencia_tipo ENUM('ingreso', 'gasto', 'impuesto', 'otro') NOT NULL,
    referencia_id INT NOT NULL,
    nombre_archivo VARCHAR(255) NOT NULL,
    ruta_archivo VARCHAR(500) NOT NULL,
    tipo_archivo ENUM('pdf', 'jpg', 'jpeg', 'png') NOT NULL,
    tamano_kb INT NOT NULL,
    descripcion TEXT,
    usuario_id INT NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    INDEX idx_referencia (referencia_tipo, referencia_id),
    INDEX idx_empresa (empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Balance General (Snapshot periódico)
CREATE TABLE balances (
    id INT PRIMARY KEY AUTO_INCREMENT,
    empresa_id INT NOT NULL,
    periodo VARCHAR(20) NOT NULL, -- Formato: YYYYMM
    fecha_corte DATE NOT NULL,
    total_activos DECIMAL(15,2) NOT NULL,
    total_pasivos DECIMAL(15,2) NOT NULL,
    total_patrimonio DECIMAL(15,2) NOT NULL,
    data_json TEXT, -- JSON con detalle de cuentas
    usuario_id INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    INDEX idx_periodo (periodo),
    INDEX idx_empresa (empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Estado de Pérdidas y Ganancias (P&G)
CREATE TABLE estados_pg (
    id INT PRIMARY KEY AUTO_INCREMENT,
    empresa_id INT NOT NULL,
    periodo VARCHAR(20) NOT NULL, -- Formato: YYYYMM
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    total_ingresos DECIMAL(15,2) NOT NULL,
    total_costos DECIMAL(15,2) NOT NULL,
    utilidad_bruta DECIMAL(15,2) NOT NULL,
    total_gastos_operacionales DECIMAL(15,2) NOT NULL,
    utilidad_operacional DECIMAL(15,2) NOT NULL,
    total_gastos_no_operacionales DECIMAL(15,2) NOT NULL,
    utilidad_antes_impuestos DECIMAL(15,2) NOT NULL,
    impuestos DECIMAL(15,2) NOT NULL,
    utilidad_neta DECIMAL(15,2) NOT NULL,
    data_json TEXT, -- JSON con detalle de cuentas
    usuario_id INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    INDEX idx_periodo (periodo),
    INDEX idx_empresa (empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Configuración del sistema
CREATE TABLE configuracion (
    id INT PRIMARY KEY AUTO_INCREMENT,
    clave VARCHAR(100) UNIQUE NOT NULL,
    valor TEXT,
    descripcion VARCHAR(200),
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Datos iniciales
-- ============================================

-- Usuario administrador por defecto (password: admin123)
INSERT INTO usuarios (nombre, email, password, rol)
VALUES ('Administrador', 'admin@empresa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Conceptos de retención en la fuente más comunes en Colombia
INSERT INTO conceptos_retencion (codigo, nombre, porcentaje_general, base_minima) VALUES
('1105', 'Compras generales', 2.50, 27),
('1110', 'Servicios generales', 4.00, 4),
('1115', 'Honorarios y comisiones', 11.00, 0),
('1120', 'Servicios de licenciamiento o uso de software', 3.50, 0),
('1125', 'Arrendamiento de bienes muebles', 4.00, 0),
('1130', 'Arrendamiento de bienes inmuebles', 3.50, 0),
('1135', 'Servicios de hoteles y restaurantes', 3.50, 4),
('1140', 'Servicios de transporte', 1.00, 4),
('1145', 'Servicios de publicidad', 1.00, 4),
('1150', 'Rendimientos financieros', 7.00, 0);

-- Categorías de ingresos
INSERT INTO categorias (nombre, tipo, descripcion, color) VALUES
('Venta de productos', 'ingreso', 'Ingresos por venta de productos', '#10b981'),
('Venta de servicios', 'ingreso', 'Ingresos por prestación de servicios', '#3b82f6'),
('Honorarios', 'ingreso', 'Ingresos por honorarios profesionales', '#8b5cf6'),
('Arrendamientos', 'ingreso', 'Ingresos por arrendamiento de bienes', '#f59e0b'),
('Rendimientos financieros', 'ingreso', 'Intereses y rendimientos financieros', '#14b8a6'),
('Otros ingresos', 'ingreso', 'Otros ingresos no operacionales', '#6366f1');

-- Categorías de gastos
INSERT INTO categorias (nombre, tipo, descripcion, color) VALUES
('Arrendamiento', 'gasto', 'Gastos por arrendamiento de oficina/local', '#ef4444'),
('Servicios públicos', 'gasto', 'Agua, luz, gas, internet, teléfono', '#f97316'),
('Nómina', 'gasto', 'Sueldos, salarios y prestaciones', '#dc2626'),
('Honorarios profesionales', 'gasto', 'Pago de honorarios a profesionales', '#ec4899'),
('Compras de mercancía', 'gasto', 'Compra de productos para reventa', '#f43f5e'),
('Publicidad y marketing', 'gasto', 'Gastos de publicidad y marketing', '#a855f7'),
('Mantenimiento', 'gasto', 'Mantenimiento de equipos e instalaciones', '#fb923c'),
('Transporte', 'gasto', 'Gastos de transporte y fletes', '#facc15'),
('Papelería y suministros', 'gasto', 'Útiles de oficina y suministros', '#84cc16'),
('Seguros', 'gasto', 'Pólizas de seguros', '#06b6d4'),
('Gastos financieros', 'gasto', 'Intereses y comisiones bancarias', '#64748b'),
('Impuestos', 'gasto', 'Impuestos y tasas', '#991b1b'),
('Otros gastos', 'gasto', 'Otros gastos operacionales', '#6b7280');

-- Cuentas contables básicas del PUC (Plan Único de Cuentas)
-- CLASE 1: ACTIVOS
INSERT INTO cuentas_contables (codigo, nombre, tipo, naturaleza, nivel, cuenta_padre_id, acepta_movimiento) VALUES
('1', 'ACTIVO', 'activo', 'debito', 1, NULL, 0),
('11', 'DISPONIBLE', 'activo', 'debito', 2, 1, 0),
('1105', 'Caja', 'activo', 'debito', 3, 2, 1),
('1110', 'Bancos', 'activo', 'debito', 3, 2, 1),
('13', 'DEUDORES', 'activo', 'debito', 2, 1, 0),
('1305', 'Clientes', 'activo', 'debito', 3, 5, 1),
('1355', 'Anticipo de impuestos', 'activo', 'debito', 3, 5, 1),
('15', 'INVENTARIOS', 'activo', 'debito', 2, 1, 0),
('1435', 'Mercancías no fabricadas por la empresa', 'activo', 'debito', 3, 8, 1),
('16', 'PROPIEDADES PLANTA Y EQUIPO', 'activo', 'debito', 2, 1, 0),
('1524', 'Equipos de oficina', 'activo', 'debito', 3, 10, 1),
('1528', 'Equipos de computación', 'activo', 'debito', 3, 10, 1);

-- CLASE 2: PASIVOS
INSERT INTO cuentas_contables (codigo, nombre, tipo, naturaleza, nivel, cuenta_padre_id, acepta_movimiento) VALUES
('2', 'PASIVO', 'pasivo', 'credito', 1, NULL, 0),
('21', 'OBLIGACIONES FINANCIERAS', 'pasivo', 'credito', 2, 13, 0),
('2105', 'Bancos nacionales', 'pasivo', 'credito', 3, 14, 1),
('22', 'PROVEEDORES', 'pasivo', 'credito', 2, 13, 0),
('2205', 'Proveedores nacionales', 'pasivo', 'credito', 3, 16, 1),
('23', 'CUENTAS POR PAGAR', 'pasivo', 'credito', 2, 13, 0),
('2365', 'Retención en la fuente', 'pasivo', 'credito', 3, 18, 1),
('2367', 'Impuesto a las ventas retenido', 'pasivo', 'credito', 3, 18, 1),
('24', 'IMPUESTOS POR PAGAR', 'pasivo', 'credito', 2, 13, 0),
('2408', 'Impuesto sobre las ventas por pagar', 'pasivo', 'credito', 3, 21, 1),
('2412', 'Impuesto de industria y comercio', 'pasivo', 'credito', 3, 21, 1),
('25', 'OBLIGACIONES LABORALES', 'pasivo', 'credito', 2, 13, 0),
('2505', 'Salarios por pagar', 'pasivo', 'credito', 3, 24, 1);

-- CLASE 3: PATRIMONIO
INSERT INTO cuentas_contables (codigo, nombre, tipo, naturaleza, nivel, cuenta_padre_id, acepta_movimiento) VALUES
('3', 'PATRIMONIO', 'patrimonio', 'credito', 1, NULL, 0),
('31', 'CAPITAL SOCIAL', 'patrimonio', 'credito', 2, 26, 0),
('3105', 'Capital suscrito y pagado', 'patrimonio', 'credito', 3, 27, 1),
('32', 'RESERVAS', 'patrimonio', 'credito', 2, 26, 0),
('3205', 'Reservas obligatorias', 'patrimonio', 'credito', 3, 29, 1),
('36', 'RESULTADOS DEL EJERCICIO', 'patrimonio', 'credito', 2, 26, 0),
('3605', 'Utilidad del ejercicio', 'patrimonio', 'credito', 3, 31, 1),
('3610', 'Pérdida del ejercicio', 'patrimonio', 'debito', 3, 31, 1);

-- CLASE 4: INGRESOS
INSERT INTO cuentas_contables (codigo, nombre, tipo, naturaleza, nivel, cuenta_padre_id, acepta_movimiento) VALUES
('4', 'INGRESOS', 'ingreso', 'credito', 1, NULL, 0),
('41', 'OPERACIONALES', 'ingreso', 'credito', 2, 34, 0),
('4135', 'Comercio al por mayor y al por menor', 'ingreso', 'credito', 3, 35, 1),
('4140', 'Hoteles y restaurantes', 'ingreso', 'credito', 3, 35, 1),
('4145', 'Transporte, almacenamiento y comunicaciones', 'ingreso', 'credito', 3, 35, 1),
('4150', 'Actividades inmobiliarias, empresariales', 'ingreso', 'credito', 3, 35, 1),
('42', 'NO OPERACIONALES', 'ingreso', 'credito', 2, 34, 0),
('4210', 'Financieros', 'ingreso', 'credito', 3, 40, 1),
('4215', 'Arrendamientos', 'ingreso', 'credito', 3, 40, 1),
('4295', 'Diversos', 'ingreso', 'credito', 3, 40, 1);

-- CLASE 5: GASTOS
INSERT INTO cuentas_contables (codigo, nombre, tipo, naturaleza, nivel, cuenta_padre_id, acepta_movimiento) VALUES
('5', 'GASTOS', 'gasto', 'debito', 1, NULL, 0),
('51', 'OPERACIONALES DE ADMINISTRACIÓN', 'gasto', 'debito', 2, 44, 0),
('5105', 'Gastos de personal', 'gasto', 'debito', 3, 45, 1),
('5110', 'Honorarios', 'gasto', 'debito', 3, 45, 1),
('5115', 'Impuestos', 'gasto', 'debito', 3, 45, 1),
('5120', 'Arrendamientos', 'gasto', 'debito', 3, 45, 1),
('5135', 'Servicios', 'gasto', 'debito', 3, 45, 1),
('5140', 'Gastos legales', 'gasto', 'debito', 3, 45, 1),
('5145', 'Mantenimiento y reparaciones', 'gasto', 'debito', 3, 45, 1),
('5195', 'Diversos', 'gasto', 'debito', 3, 45, 1),
('52', 'OPERACIONALES DE VENTAS', 'gasto', 'debito', 2, 44, 0),
('5205', 'Gastos de personal', 'gasto', 'debito', 3, 54, 1),
('5210', 'Honorarios', 'gasto', 'debito', 3, 54, 1),
('5215', 'Publicidad y propaganda', 'gasto', 'debito', 3, 54, 1),
('53', 'NO OPERACIONALES', 'gasto', 'debito', 2, 44, 0),
('5305', 'Financieros', 'gasto', 'debito', 3, 58, 1),
('5395', 'Gastos diversos', 'gasto', 'debito', 3, 58, 1);

-- CLASE 6: COSTOS DE VENTAS
INSERT INTO cuentas_contables (codigo, nombre, tipo, naturaleza, nivel, cuenta_padre_id, acepta_movimiento) VALUES
('6', 'COSTOS DE VENTAS', 'costo', 'debito', 1, NULL, 0),
('61', 'COSTO DE VENTAS', 'costo', 'debito', 2, 61, 0),
('6135', 'Comercio al por mayor y menor', 'costo', 'debito', 3, 62, 1);

-- Configuraciones iniciales
INSERT INTO configuracion (clave, valor, descripcion) VALUES
('iva_general', '19', 'Porcentaje de IVA general en Colombia'),
('iva_reducido', '5', 'Porcentaje de IVA reducido en Colombia'),
('uvt_actual', '47065', 'Valor de la UVT para el año actual en pesos colombianos'),
('salario_minimo', '1300000', 'Salario mínimo legal mensual vigente');
