-- Servinet · Base de datos DEMO (datos ficticios, sin credenciales)
-- Usuario demo: admin / demo1234  (cámbialo después de instalar)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `servinet`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bitacora`
--

CREATE TABLE `bitacora` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `usuario_id` int(10) UNSIGNED DEFAULT NULL,
  `usuario_nombre` varchar(120) DEFAULT NULL,
  `accion` varchar(120) NOT NULL,
  `modulo` varchar(60) DEFAULT NULL,
  `detalle` varchar(255) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `bitacora`
--

INSERT INTO `bitacora` (`id`, `usuario_id`, `usuario_nombre`, `accion`, `modulo`, `detalle`, `ip`, `fecha`) VALUES
(1, 1, 'Admin Servinet', 'Inició sesión', 'usuarios', 'Acceso al sistema', NULL, '2026-06-21 19:41:30'),
(2, 2, 'Yokasta Reyes', 'Procesó venta', 'pos', 'Factura B0200000456', NULL, '2026-06-21 19:41:30'),
(3, 4, 'Luis Fernández', 'Cambió estado de reparación', 'reparaciones', 'Orden REP-0001 a En reparación', NULL, '2026-06-21 19:41:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `caja_movimientos`
--

CREATE TABLE `caja_movimientos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sesion_id` bigint(20) UNSIGNED DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `tipo` enum('ingreso','egreso') NOT NULL,
  `concepto` varchar(200) NOT NULL,
  `referencia` varchar(60) DEFAULT NULL,
  `metodo_pago` enum('efectivo','tarjeta','transferencia','cheque') NOT NULL DEFAULT 'efectivo',
  `monto` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `caja_movimientos`
--

INSERT INTO `caja_movimientos` (`id`, `sesion_id`, `fecha`, `tipo`, `concepto`, `referencia`, `metodo_pago`, `monto`) VALUES
(1, 1, '2026-06-21 15:41:30', 'ingreso', 'Venta de contado', 'FAC-0002', 'efectivo', 16402.00),
(2, 1, '2026-06-21 15:41:30', 'egreso', 'Pago electricidad', 'GASTO-0002', 'efectivo', 8500.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `caja_sesiones`
--

CREATE TABLE `caja_sesiones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `usuario_id` int(10) UNSIGNED DEFAULT NULL,
  `saldo_inicial` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_ingresos` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_egresos` decimal(12,2) NOT NULL DEFAULT 0.00,
  `saldo_final` decimal(12,2) NOT NULL DEFAULT 0.00,
  `efectivo_contado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tarjeta_contado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `transferencia_contado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cheque_contado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `diferencia` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado` enum('abierta','cerrada') NOT NULL DEFAULT 'abierta',
  `cerrada_en` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `caja_sesiones`
--

INSERT INTO `caja_sesiones` (`id`, `fecha`, `usuario_id`, `saldo_inicial`, `total_ingresos`, `total_egresos`, `saldo_final`, `efectivo_contado`, `tarjeta_contado`, `transferencia_contado`, `cheque_contado`, `diferencia`, `estado`, `cerrada_en`) VALUES
(1, '2026-06-21', 2, 5000.00, 16402.00, 8500.00, 12902.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'abierta', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `campanas`
--

CREATE TABLE `campanas` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `canal` enum('WhatsApp','Email','SMS','Redes') NOT NULL DEFAULT 'WhatsApp',
  `segmento` enum('Todos','Con deuda','Frecuentes','Inactivos') NOT NULL DEFAULT 'Todos',
  `mensaje` text DEFAULT NULL,
  `fecha_envio` date DEFAULT NULL,
  `estado` enum('Borrador','Programada','Enviada') NOT NULL DEFAULT 'Borrador',
  `alcance` int(11) NOT NULL DEFAULT 0,
  `creado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `campanas`
--

INSERT INTO `campanas` (`id`, `nombre`, `canal`, `segmento`, `mensaje`, `fecha_envio`, `estado`, `alcance`, `creado`) VALUES
(1, 'Promo Día del Padre', 'WhatsApp', 'Todos', NULL, '2026-06-15', 'Enviada', 320, '2026-06-21 19:41:30'),
(2, 'Recordatorio de pago', 'Email', 'Con deuda', NULL, '2026-06-22', 'Programada', 45, '2026-06-21 19:41:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `descripcion` varchar(160) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`id`, `nombre`, `descripcion`) VALUES
(1, 'Televisores', NULL),
(2, 'Laptops', NULL),
(3, 'Celulares', NULL),
(4, 'Tablets', NULL),
(5, 'Audio', NULL),
(6, 'Consolas', NULL),
(7, 'Repuestos', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `tipo` enum('persona','empresa') NOT NULL DEFAULT 'persona',
  `nombre` varchar(160) NOT NULL,
  `tipo_id` enum('cedula','rnc','pasaporte') NOT NULL DEFAULT 'cedula',
  `rnc_cedula` varchar(25) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `ciudad` varchar(120) DEFAULT NULL,
  `sector` varchar(120) DEFAULT NULL,
  `dueno` varchar(120) DEFAULT NULL,
  `telefono` varchar(40) DEFAULT NULL,
  `extension` varchar(10) DEFAULT NULL,
  `celular` varchar(40) DEFAULT NULL,
  `fax` varchar(40) DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `contacto` varchar(120) DEFAULT NULL,
  `web` varchar(160) DEFAULT NULL,
  `empresa` varchar(160) DEFAULT NULL,
  `empresa_direccion` varchar(255) DEFAULT NULL,
  `empresa_telefono` varchar(40) DEFAULT NULL,
  `salario` decimal(12,2) NOT NULL DEFAULT 0.00,
  `otros_ingresos` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fecha_nacimiento` date DEFAULT NULL,
  `limite_credito` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descuento_max` decimal(5,2) NOT NULL DEFAULT 0.00,
  `dias_credito` int(11) NOT NULL DEFAULT 0,
  `balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `debito` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estatus` enum('activo','inactivo','suspendido') NOT NULL DEFAULT 'activo',
  `creado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id`, `codigo`, `tipo`, `nombre`, `tipo_id`, `rnc_cedula`, `direccion`, `ciudad`, `sector`, `dueno`, `telefono`, `extension`, `celular`, `fax`, `email`, `contacto`, `web`, `empresa`, `empresa_direccion`, `empresa_telefono`, `salario`, `otros_ingresos`, `fecha_nacimiento`, `limite_credito`, `descuento_max`, `dias_credito`, `balance`, `debito`, `estatus`, `creado`) VALUES
(1, 'CLI-0001', 'persona', 'Juan Martínez', 'cedula', '001-1234567-8', 'Calle Duarte #22', 'Santo Domingo', 'Villa Mella', NULL, '809-555-1010', NULL, '829-555-1010', NULL, 'juan.martinez@mail.do', NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, NULL, 50000.00, 0.00, 30, 12500.00, 0.00, 'activo', '2026-06-21 19:41:30'),
(2, 'CLI-0002', 'persona', 'Rosa Jiménez', 'cedula', '002-7654321-9', 'Av. Sarasota #45', 'Santo Domingo', 'Bella Vista', NULL, '809-555-2020', NULL, '829-555-2020', NULL, 'rosa.jimenez@mail.do', NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, NULL, 25000.00, 0.00, 15, 0.00, 0.00, 'activo', '2026-06-21 19:41:30'),
(3, 'CLI-0003', 'persona', 'Pedro Castillo', 'cedula', '003-1112223-4', 'Calle El Sol #7', 'Santiago', 'Centro', NULL, '809-555-3030', NULL, '829-555-3030', NULL, 'pedro.castillo@mail.do', NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, NULL, 0.00, 0.00, 0, 3200.00, 0.00, 'activo', '2026-06-21 19:41:30'),
(4, 'CLI-0004', 'persona', 'Ana Beltré', 'cedula', '004-9998887-6', 'Calle Las Flores #18', 'La Vega', 'Centro', NULL, '809-555-4040', NULL, '829-555-4040', NULL, 'ana.beltre@mail.do', NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, NULL, 15000.00, 0.00, 30, 0.00, 0.00, 'activo', '2026-06-21 19:41:30'),
(5, 'CLI-0005', 'empresa', 'Comercial Hernández SRL', 'rnc', '1-30-12345-6', 'Av. 27 de Febrero #300', 'Santo Domingo', 'Naco', NULL, '809-555-5050', NULL, '829-555-5050', NULL, 'ventas@hernandez.do', NULL, NULL, NULL, NULL, NULL, 0.00, 0.00, NULL, 150000.00, 0.00, 45, 48700.00, 0.00, 'activo', '2026-06-21 19:41:30'),
(6, 'CLI-0006', 'persona', 'Laura Gómez', 'cedula', '001-0000000-1', '', '', '', '', '809-555-5555', '', '809-555-5556', '', '', '', '', '', '', '', 0.00, 0.00, NULL, 0.00, 0.00, 0, 0.00, 0.00, 'activo', '2026-06-24 16:00:38');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cliente_garantes`
--

CREATE TABLE `cliente_garantes` (
  `id` int(10) UNSIGNED NOT NULL,
  `cliente_id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `telefono` varchar(40) DEFAULT NULL,
  `celular` varchar(40) DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `ocupacion` varchar(120) DEFAULT NULL,
  `empresa` varchar(160) DEFAULT NULL,
  `empresa_direccion` varchar(255) DEFAULT NULL,
  `empresa_telefono` varchar(40) DEFAULT NULL,
  `salario` decimal(12,2) DEFAULT 0.00,
  `otros_ingresos` decimal(12,2) DEFAULT 0.00,
  `ref_personal` varchar(160) DEFAULT NULL,
  `ref_comercial` varchar(160) DEFAULT NULL,
  `ref_financiera` varchar(160) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cliente_referencias`
--

CREATE TABLE `cliente_referencias` (
  `id` int(10) UNSIGNED NOT NULL,
  `cliente_id` int(10) UNSIGNED NOT NULL,
  `tipo` enum('personal','comercial','bancaria') NOT NULL,
  `nombre` varchar(160) DEFAULT NULL,
  `entidad` varchar(160) DEFAULT NULL,
  `tipo_cuenta` varchar(40) DEFAULT NULL,
  `numero_cuenta` varchar(60) DEFAULT NULL,
  `telefono` varchar(40) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cobros`
--

CREATE TABLE `cobros` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cuenta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `fecha` date NOT NULL,
  `monto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `metodo_pago` enum('efectivo','tarjeta','transferencia','cheque') NOT NULL DEFAULT 'efectivo',
  `balance_restante` decimal(12,2) NOT NULL DEFAULT 0.00,
  `observaciones` varchar(255) DEFAULT NULL,
  `usuario_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `comisiones`
--

CREATE TABLE `comisiones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empleado_id` int(10) UNSIGNED NOT NULL,
  `venta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `periodo_id` int(10) UNSIGNED DEFAULT NULL,
  `monto_vendido` decimal(12,2) NOT NULL DEFAULT 0.00,
  `porcentaje` decimal(5,2) NOT NULL DEFAULT 0.00,
  `comision` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fecha` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `comisiones`
--

INSERT INTO `comisiones` (`id`, `empleado_id`, `venta_id`, `periodo_id`, `monto_vendido`, `porcentaje`, `comision`, `fecha`) VALUES
(1, 5, 2, 1, 140000.00, 3.00, 4200.00, '2026-06-19');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `compras`
--

CREATE TABLE `compras` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `numero` varchar(20) NOT NULL,
  `proveedor_id` int(10) UNSIGNED DEFAULT NULL,
  `proveedor_nombre` varchar(160) DEFAULT NULL,
  `fecha` date NOT NULL,
  `ncf_proveedor` varchar(20) DEFAULT NULL,
  `tipo_comprobante` varchar(40) DEFAULT NULL,
  `condicion` enum('contado','credito') NOT NULL DEFAULT 'contado',
  `fecha_vencimiento` date DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `itbis` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado_pago` enum('pagada','pendiente','parcial') NOT NULL DEFAULT 'pendiente',
  `usuario_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `compras`
--

INSERT INTO `compras` (`id`, `numero`, `proveedor_id`, `proveedor_nombre`, `fecha`, `ncf_proveedor`, `tipo_comprobante`, `condicion`, `fecha_vencimiento`, `subtotal`, `descuento`, `itbis`, `total`, `balance`, `estado_pago`, `usuario_id`) VALUES
(1, 'COM-0001', 1, 'Distribuidora Electrónica del Este SRL', '2026-06-10', 'B0100000789', NULL, 'credito', '2026-07-10', 72000.00, 0.00, 12960.00, 84960.00, 84960.00, 'pendiente', NULL),
(2, 'COM-0002', 3, 'Repuestos García', '2026-06-12', 'B0100000790', NULL, 'contado', NULL, 10000.00, 0.00, 1800.00, 11800.00, 0.00, 'pagada', NULL),
(3, 'COM-00003', 3, 'Repuestos García', '2026-06-23', '', 'Crédito Fiscal (B01)', 'contado', NULL, 39000.00, 0.00, 7020.00, 46020.00, 0.00, 'pagada', 5);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `compra_detalle`
--

CREATE TABLE `compra_detalle` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `compra_id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED DEFAULT NULL,
  `descripcion` varchar(200) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL DEFAULT 1.00,
  `costo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `compra_detalle`
--

INSERT INTO `compra_detalle` (`id`, `compra_id`, `producto_id`, `descripcion`, `cantidad`, `costo`, `descuento`, `total`) VALUES
(1, 1, 1, 'Televisor Samsung 55\" Crystal UHD', 2.00, 32000.00, 0.00, 64000.00),
(2, 1, 5, 'Bocina JBL Flip 6', 1.00, 5200.00, 0.00, 5200.00),
(3, 2, NULL, 'Repuestos varios de pantalla', 1.00, 10000.00, 0.00, 10000.00),
(4, 3, 4, 'Tablet Lenovo M10', 5.00, 7800.00, 0.00, 39000.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion`
--

CREATE TABLE `configuracion` (
  `clave` varchar(80) NOT NULL,
  `valor` text DEFAULT NULL,
  `grupo` varchar(40) NOT NULL DEFAULT 'general',
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `configuracion`
--

INSERT INTO `configuracion` (`clave`, `valor`, `grupo`, `descripcion`) VALUES
('decimales', '2', 'sistema', 'Decimales en montos'),
('dgii_ambiente', 'pruebas', 'fiscal', 'Ambiente DGII: pruebas o produccion'),
('dgii_ecf_activo', '0', 'fiscal', 'Facturación electrónica e-CF activa'),
('dgii_rnc_emisor', '1-31-99999-1', 'fiscal', 'RNC emisor para e-CF'),
('formato_fecha', 'd/m/Y', 'sistema', 'Formato de fecha'),
('ia_activa', '1', 'ia', 'Activar asistente IA Groq'),
('ia_api_key', '', 'ia', NULL),
('ia_base_url', 'https://api.groq.com/openai/v1', 'ia', 'URL base de la API de Groq'),
('ia_modelo', 'llama-3.3-70b-versatile', 'ia', 'Modelo de GroqCloud'),
('itbis_porcentaje', '18', 'sistema', 'Porcentaje de ITBIS'),
('modo_mantenimiento', '0', 'sistema', 'Modo mantenimiento activo'),
('moneda_simbolo', 'RD$', 'sistema', 'Símbolo de moneda'),
('tema_default', 'claro', 'sistema', 'Tema por defecto');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cotizaciones`
--

CREATE TABLE `cotizaciones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `numero` varchar(20) NOT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `cliente_nombre` varchar(160) DEFAULT NULL,
  `vendedor_id` int(10) UNSIGNED DEFAULT NULL,
  `fecha` date NOT NULL,
  `validez_dias` int(11) NOT NULL DEFAULT 15,
  `condiciones_pago` varchar(160) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `itbis` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado` enum('Borrador','Enviada','Aprobada','Rechazada','Convertida') NOT NULL DEFAULT 'Borrador',
  `venta_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cotizaciones`
--

INSERT INTO `cotizaciones` (`id`, `numero`, `cliente_id`, `cliente_nombre`, `vendedor_id`, `fecha`, `validez_dias`, `condiciones_pago`, `observaciones`, `subtotal`, `descuento`, `itbis`, `total`, `estado`, `venta_id`) VALUES
(1, 'COT-0001', 1, 'Juan Martínez', 3, '2026-06-15', 15, NULL, NULL, 38900.00, 0.00, 7002.00, 45902.00, 'Enviada', NULL),
(2, 'COT-0002', 5, 'Comercial Hernández SRL', 3, '2026-06-16', 30, NULL, NULL, 85000.00, 5000.00, 14400.00, 94400.00, 'Aprobada', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cotizacion_detalle`
--

CREATE TABLE `cotizacion_detalle` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cotizacion_id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED DEFAULT NULL,
  `tipo` enum('Producto','Servicio','Reparación','Repuesto') NOT NULL DEFAULT 'Producto',
  `descripcion` varchar(200) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL DEFAULT 1.00,
  `precio` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cotizacion_detalle`
--

INSERT INTO `cotizacion_detalle` (`id`, `cotizacion_id`, `producto_id`, `tipo`, `descripcion`, `cantidad`, `precio`, `descuento`, `total`) VALUES
(1, 1, 2, 'Producto', 'Laptop HP 15 Core i5', 1.00, 38900.00, 0.00, 38900.00),
(2, 2, 1, 'Producto', 'Televisor Samsung 55\" Crystal UHD', 2.00, 42500.00, 0.00, 85000.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuentas_cobrar`
--

CREATE TABLE `cuentas_cobrar` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `venta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `numero_factura` varchar(20) DEFAULT NULL,
  `ncf` varchar(20) DEFAULT NULL,
  `fecha` date NOT NULL,
  `vencimiento` date DEFAULT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado` enum('al_dia','por_vencer','vencido','saldado') NOT NULL DEFAULT 'al_dia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cuentas_cobrar`
--

INSERT INTO `cuentas_cobrar` (`id`, `cliente_id`, `venta_id`, `numero_factura`, `ncf`, `fecha`, `vencimiento`, `total`, `balance`, `estado`) VALUES
(1, 5, 1, 'FAC-0001', 'B0100000123', '2026-06-18', '2026-07-18', 57820.00, 57820.00, 'por_vencer'),
(2, 1, NULL, 'FAC-0000', 'B0100000100', '2026-05-10', '2026-06-09', 12500.00, 12500.00, 'vencido');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuentas_pagar`
--

CREATE TABLE `cuentas_pagar` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `proveedor_id` int(10) UNSIGNED DEFAULT NULL,
  `compra_id` bigint(20) UNSIGNED DEFAULT NULL,
  `numero_compra` varchar(20) DEFAULT NULL,
  `ncf` varchar(20) DEFAULT NULL,
  `fecha` date NOT NULL,
  `vencimiento` date DEFAULT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado` enum('al_dia','por_vencer','vencido','saldado') NOT NULL DEFAULT 'al_dia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cuentas_pagar`
--

INSERT INTO `cuentas_pagar` (`id`, `proveedor_id`, `compra_id`, `numero_compra`, `ncf`, `fecha`, `vencimiento`, `total`, `balance`, `estado`) VALUES
(1, 1, 1, 'COM-0001', 'B0100000789', '2026-06-10', '2026-07-10', 84960.00, 84960.00, 'por_vencer');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cupones`
--

CREATE TABLE `cupones` (
  `id` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(40) NOT NULL,
  `descripcion` varchar(160) DEFAULT NULL,
  `descuento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `es_porcentaje` tinyint(1) NOT NULL DEFAULT 1,
  `vigencia_inicio` date DEFAULT NULL,
  `vigencia_fin` date DEFAULT NULL,
  `usos` int(11) NOT NULL DEFAULT 0,
  `usos_max` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo','vencido') NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cupones`
--

INSERT INTO `cupones` (`id`, `codigo`, `descripcion`, `descuento`, `es_porcentaje`, `vigencia_inicio`, `vigencia_fin`, `usos`, `usos_max`, `estado`) VALUES
(1, 'PAPA10', '10% Día del Padre', 10.00, 1, '2026-06-10', '2026-06-21', 12, 100, 'activo'),
(2, 'BIENVENIDO', 'RD$500 primera compra', 500.00, 0, '2026-01-01', '2026-12-31', 5, 0, 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ecf_comprobantes`
--

CREATE TABLE `ecf_comprobantes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tipo` varchar(6) NOT NULL,
  `encf` varchar(20) NOT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `venta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `fecha` date NOT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `track_id` varchar(60) DEFAULT NULL,
  `codigo_seguridad` varchar(20) DEFAULT NULL,
  `estado_dgii` enum('aceptado','en_proceso','rechazado') NOT NULL DEFAULT 'en_proceso',
  `xml` mediumtext DEFAULT NULL,
  `respuesta_dgii` text DEFAULT NULL,
  `creado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ecf_comprobantes`
--

INSERT INTO `ecf_comprobantes` (`id`, `tipo`, `encf`, `cliente_id`, `venta_id`, `fecha`, `total`, `track_id`, `codigo_seguridad`, `estado_dgii`, `xml`, `respuesta_dgii`, `creado`) VALUES
(1, 'E31', 'E310000000001', 5, NULL, '2026-06-18', 57820.00, 'TRK-2026-0001', 'A1B2C3', 'aceptado', NULL, NULL, '2026-06-21 19:41:30'),
(2, 'E32', 'E320000000001', 1, NULL, '2026-06-19', 16402.00, 'TRK-2026-0002', 'D4E5F6', 'en_proceso', NULL, NULL, '2026-06-21 19:41:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empleados`
--

CREATE TABLE `empleados` (
  `id` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `cedula` varchar(25) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `telefono` varchar(40) DEFAULT NULL,
  `celular` varchar(40) DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `cargo` enum('Administrador','Gerente','Técnico','Vendedor','Cajero') NOT NULL DEFAULT 'Vendedor',
  `fecha_ingreso` date DEFAULT NULL,
  `tipo_contrato` varchar(60) DEFAULT NULL,
  `sueldo_base` decimal(12,2) NOT NULL DEFAULT 0.00,
  `comision_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  `horario` varchar(120) DEFAULT NULL,
  `banco` varchar(80) DEFAULT NULL,
  `tipo_cuenta` varchar(40) DEFAULT NULL,
  `numero_cuenta` varchar(60) DEFAULT NULL,
  `estatus` enum('activo','inactivo') NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `empleados`
--

INSERT INTO `empleados` (`id`, `codigo`, `nombre`, `cedula`, `fecha_nacimiento`, `direccion`, `telefono`, `celular`, `email`, `foto`, `cargo`, `fecha_ingreso`, `tipo_contrato`, `sueldo_base`, `comision_pct`, `horario`, `banco`, `tipo_cuenta`, `numero_cuenta`, `estatus`) VALUES
(1, 'EMP-0001', 'Luis Fernández', '001-2223334-1', NULL, NULL, NULL, NULL, NULL, NULL, 'Técnico', '2023-01-15', NULL, 35000.00, 0.00, NULL, NULL, NULL, NULL, 'activo'),
(2, 'EMP-0002', 'Carlos Rodríguez', '001-3334445-2', NULL, NULL, NULL, NULL, NULL, NULL, 'Técnico', '2023-03-01', NULL, 32000.00, 0.00, NULL, NULL, NULL, NULL, 'activo'),
(3, 'EMP-0003', 'Wilson Peña', '001-4445556-3', NULL, NULL, NULL, NULL, NULL, NULL, 'Técnico', '2024-02-10', NULL, 30000.00, 0.00, NULL, NULL, NULL, NULL, 'activo'),
(4, 'EMP-0004', 'Yokasta Reyes', '001-5556667-4', NULL, NULL, NULL, NULL, NULL, NULL, 'Cajero', '2024-06-01', NULL, 28000.00, 0.00, NULL, NULL, NULL, NULL, 'activo'),
(5, 'EMP-0005', 'Ramón Díaz', '001-6667778-5', NULL, NULL, NULL, NULL, NULL, NULL, 'Vendedor', '2024-08-20', NULL, 25000.00, 3.00, NULL, NULL, NULL, NULL, 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empresa`
--

CREATE TABLE `empresa` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(160) NOT NULL DEFAULT 'Servinet',
  `eslogan` varchar(160) DEFAULT 'Electrónica · Taller',
  `rnc` varchar(20) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `ciudad` varchar(120) DEFAULT NULL,
  `telefono` varchar(40) DEFAULT NULL,
  `telefono2` varchar(40) DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `web` varchar(160) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `moneda` varchar(10) NOT NULL DEFAULT 'RD$',
  `itbis` decimal(5,2) NOT NULL DEFAULT 18.00,
  `decimales` tinyint(4) NOT NULL DEFAULT 2,
  `formato_fecha` varchar(20) NOT NULL DEFAULT 'd/m/Y',
  `tema_default` enum('claro','oscuro') NOT NULL DEFAULT 'claro',
  `modo_mantenimiento` tinyint(1) NOT NULL DEFAULT 0,
  `creado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `empresa`
--

INSERT INTO `empresa` (`id`, `nombre`, `eslogan`, `rnc`, `direccion`, `ciudad`, `telefono`, `telefono2`, `email`, `web`, `logo`, `moneda`, `itbis`, `decimales`, `formato_fecha`, `tema_default`, `modo_mantenimiento`, `creado`) VALUES
(1, 'Servinet', 'Taller', '1-31-99999-1', 'Calle Ejemplo #100', 'Santo Domingo', '809-555-0100', '', 'info@example.com', 'www.example.com', NULL, 'RD$', 18.00, 2, 'd/m/Y', 'claro', 0, '2026-06-21 19:41:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `gastos`
--

CREATE TABLE `gastos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `concepto` varchar(200) NOT NULL,
  `categoria_id` int(10) UNSIGNED DEFAULT NULL,
  `proveedor_id` int(10) UNSIGNED DEFAULT NULL,
  `ncf` varchar(20) DEFAULT NULL,
  `monto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `itbis` decimal(12,2) NOT NULL DEFAULT 0.00,
  `metodo_pago` enum('efectivo','tarjeta','transferencia','cheque') NOT NULL DEFAULT 'efectivo',
  `observaciones` varchar(255) DEFAULT NULL,
  `usuario_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `gastos`
--

INSERT INTO `gastos` (`id`, `fecha`, `concepto`, `categoria_id`, `proveedor_id`, `ncf`, `monto`, `itbis`, `metodo_pago`, `observaciones`, `usuario_id`) VALUES
(1, '2026-06-01', 'Alquiler del local', 1, NULL, NULL, 35000.00, 0.00, 'transferencia', NULL, NULL),
(2, '2026-06-05', 'Factura de electricidad EDESUR', 2, NULL, NULL, 8500.00, 0.00, 'efectivo', NULL, NULL),
(3, '2026-06-10', 'Compra de suministros de oficina', 4, NULL, NULL, 3200.00, 576.00, 'tarjeta', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `gasto_categorias`
--

CREATE TABLE `gasto_categorias` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `gasto_categorias`
--

INSERT INTO `gasto_categorias` (`id`, `nombre`) VALUES
(1, 'Alquiler'),
(3, 'Nómina'),
(6, 'Otros'),
(2, 'Servicios'),
(4, 'Suministros'),
(5, 'Transporte');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ia_conversaciones`
--

CREATE TABLE `ia_conversaciones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `usuario_id` int(10) UNSIGNED DEFAULT NULL,
  `titulo` varchar(160) DEFAULT NULL,
  `creado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ia_mensajes`
--

CREATE TABLE `ia_mensajes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `conversacion_id` bigint(20) UNSIGNED NOT NULL,
  `rol` enum('system','user','assistant') NOT NULL DEFAULT 'user',
  `contenido` mediumtext NOT NULL,
  `tokens` int(11) DEFAULT 0,
  `creado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inventario_movimientos`
--

CREATE TABLE `inventario_movimientos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `tipo` enum('entrada','salida','ajuste') NOT NULL,
  `cantidad` int(11) NOT NULL,
  `stock_resultante` int(11) NOT NULL,
  `motivo` varchar(160) DEFAULT NULL,
  `referencia` varchar(60) DEFAULT NULL,
  `usuario_id` int(10) UNSIGNED DEFAULT NULL,
  `observaciones` varchar(255) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `inventario_movimientos`
--

INSERT INTO `inventario_movimientos` (`id`, `producto_id`, `tipo`, `cantidad`, `stock_resultante`, `motivo`, `referencia`, `usuario_id`, `observaciones`, `fecha`) VALUES
(1, 1, 'entrada', 10, 10, 'Compra inicial', 'COM-0001', 1, NULL, '2026-06-21 19:41:30'),
(2, 1, 'salida', 2, 8, 'Venta', 'FAC-0001', 2, NULL, '2026-06-21 19:41:30'),
(3, 4, 'salida', 2, 2, 'Venta', 'FAC-0002', 2, NULL, '2026-06-21 19:41:30'),
(4, 3, 'entrada', 12, 12, 'Compra inicial', 'COM-0001', 1, NULL, '2026-06-21 19:41:30'),
(5, 2, 'salida', 1, 4, 'Venta', 'FAC-000003', 5, NULL, '2026-06-22 16:21:18'),
(6, 5, 'salida', 1, 14, 'Venta', 'FAC-000004', 5, NULL, '2026-06-22 16:22:47'),
(7, 4, 'entrada', 5, 7, 'Compra', 'COM-00003', 5, NULL, '2026-06-23 16:49:05'),
(8, 4, 'salida', 5, 2, 'Venta', 'FAC-000005', 5, NULL, '2026-06-23 16:50:08');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `marcas`
--

CREATE TABLE `marcas` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `marcas`
--

INSERT INTO `marcas` (`id`, `nombre`) VALUES
(7, 'Apple'),
(6, 'Dell'),
(2, 'HP'),
(4, 'JBL'),
(3, 'Lenovo'),
(5, 'LG'),
(1, 'Samsung');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modulos`
--

CREATE TABLE `modulos` (
  `id` int(10) UNSIGNED NOT NULL,
  `clave` varchar(40) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `icono` varchar(40) DEFAULT NULL,
  `orden` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `modulos`
--

INSERT INTO `modulos` (`id`, `clave`, `nombre`, `icono`, `orden`) VALUES
(1, 'dashboard', 'Dashboard', 'bi-grid-1x2-fill', 1),
(2, 'pos', 'Ventas / POS', 'bi-bag-check', 2),
(3, 'reparaciones', 'Reparaciones', 'bi-tools', 3),
(4, 'cotizaciones', 'Cotizaciones', 'bi-file-earmark-text', 4),
(5, 'productos', 'Productos', 'bi-box-seam', 5),
(6, 'inventario', 'Inventario', 'bi-boxes', 6),
(7, 'compras', 'Compras', 'bi-cart-plus', 7),
(8, 'proveedores', 'Proveedores', 'bi-truck', 8),
(9, 'facturacion', 'Facturación', 'bi-receipt', 9),
(10, 'caja', 'Caja y Tesorería', 'bi-cash-coin', 10),
(11, 'gastos', 'Gastos Operativos', 'bi-wallet2', 11),
(12, 'cuentas_cobrar', 'Cuentas por Cobrar', 'bi-arrow-down-circle', 12),
(13, 'cuentas_pagar', 'Cuentas por Pagar', 'bi-arrow-up-circle', 13),
(14, 'empleados', 'Empleados', 'bi-people', 14),
(15, 'nomina', 'Nómina', 'bi-cash-stack', 15),
(16, 'clientes', 'Clientes', 'bi-person-vcard', 16),
(17, 'marketing', 'Marketing', 'bi-megaphone', 17),
(18, 'reportes', 'Reportes', 'bi-bar-chart', 18),
(19, 'asistente_ia', 'Asistente IA', 'bi-robot', 19),
(20, 'usuarios', 'Usuarios', 'bi-person-gear', 20),
(21, 'configuracion', 'Configuración', 'bi-gear', 21);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ncf_secuencias`
--

CREATE TABLE `ncf_secuencias` (
  `id` int(10) UNSIGNED NOT NULL,
  `tipo` varchar(40) NOT NULL,
  `prefijo` varchar(4) NOT NULL,
  `desde` bigint(20) UNSIGNED NOT NULL,
  `hasta` bigint(20) UNSIGNED NOT NULL,
  `proximo` bigint(20) UNSIGNED NOT NULL,
  `vencimiento` date DEFAULT NULL,
  `estatus` enum('activa','por_agotar','vencida','inactiva') NOT NULL DEFAULT 'activa'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ncf_secuencias`
--

INSERT INTO `ncf_secuencias` (`id`, `tipo`, `prefijo`, `desde`, `hasta`, `proximo`, `vencimiento`, `estatus`) VALUES
(1, 'Crédito Fiscal', 'B01', 100000124, 100001000, 100000124, '2026-12-31', 'activa'),
(2, 'Consumo', 'B02', 200000457, 200002000, 200000458, '2026-12-31', 'activa'),
(3, 'Régimen Especial', 'B14', 1, 500, 1, '2026-12-31', 'activa'),
(4, 'Gubernamental', 'B15', 1, 500, 1, '2026-12-31', 'activa'),
(5, 'Exportaciones', 'B16', 1, 200, 1, '2026-12-31', 'activa');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `nomina_detalle`
--

CREATE TABLE `nomina_detalle` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `periodo_id` int(10) UNSIGNED NOT NULL,
  `empleado_id` int(10) UNSIGNED NOT NULL,
  `sueldo_base` decimal(12,2) NOT NULL DEFAULT 0.00,
  `comisiones` decimal(12,2) NOT NULL DEFAULT 0.00,
  `horas_extra` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tss` decimal(12,2) NOT NULL DEFAULT 0.00,
  `isr` decimal(12,2) NOT NULL DEFAULT 0.00,
  `otras_deducciones` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_pagar` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `nomina_detalle`
--

INSERT INTO `nomina_detalle` (`id`, `periodo_id`, `empleado_id`, `sueldo_base`, `comisiones`, `horas_extra`, `tss`, `isr`, `otras_deducciones`, `total_pagar`) VALUES
(1, 1, 1, 35000.00, 0.00, 0.00, 1005.50, 0.00, 0.00, 33994.50),
(2, 1, 2, 32000.00, 0.00, 0.00, 919.40, 0.00, 0.00, 31080.60),
(3, 1, 3, 30000.00, 0.00, 0.00, 862.00, 0.00, 0.00, 29138.00),
(4, 1, 4, 28000.00, 0.00, 0.00, 804.40, 0.00, 0.00, 27195.60),
(5, 1, 5, 25000.00, 4200.00, 0.00, 838.40, 0.00, 0.00, 28361.60);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `nomina_periodos`
--

CREATE TABLE `nomina_periodos` (
  `id` int(10) UNSIGNED NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `tipo` enum('quincenal','mensual') NOT NULL DEFAULT 'mensual',
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `total_bruto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_neto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado` enum('abierta','cerrada','pagada') NOT NULL DEFAULT 'abierta'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `nomina_periodos`
--

INSERT INTO `nomina_periodos` (`id`, `descripcion`, `tipo`, `fecha_inicio`, `fecha_fin`, `total_bruto`, `total_neto`, `estado`) VALUES
(1, 'Junio 2026', 'mensual', '2026-06-01', '2026-06-30', 150000.00, 134250.00, 'abierta');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos_proveedor`
--

CREATE TABLE `pagos_proveedor` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cuenta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `proveedor_id` int(10) UNSIGNED DEFAULT NULL,
  `fecha` date NOT NULL,
  `monto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `metodo_pago` enum('efectivo','tarjeta','transferencia','cheque') NOT NULL DEFAULT 'efectivo',
  `balance_restante` decimal(12,2) NOT NULL DEFAULT 0.00,
  `observaciones` varchar(255) DEFAULT NULL,
  `usuario_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `permisos`
--

CREATE TABLE `permisos` (
  `id` int(10) UNSIGNED NOT NULL,
  `rol_id` int(10) UNSIGNED NOT NULL,
  `modulo_id` int(10) UNSIGNED NOT NULL,
  `ver` tinyint(1) NOT NULL DEFAULT 0,
  `crear` tinyint(1) NOT NULL DEFAULT 0,
  `editar` tinyint(1) NOT NULL DEFAULT 0,
  `eliminar` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `permisos`
--

INSERT INTO `permisos` (`id`, `rol_id`, `modulo_id`, `ver`, `crear`, `editar`, `eliminar`) VALUES
(1, 1, 19, 1, 1, 1, 1),
(2, 1, 10, 1, 1, 1, 1),
(3, 1, 16, 1, 1, 1, 1),
(4, 1, 7, 1, 1, 1, 1),
(5, 1, 21, 1, 1, 1, 1),
(6, 1, 4, 1, 1, 1, 1),
(7, 1, 12, 1, 1, 1, 1),
(8, 1, 13, 1, 1, 1, 1),
(9, 1, 1, 1, 1, 1, 1),
(10, 1, 14, 1, 1, 1, 1),
(11, 1, 9, 1, 1, 1, 1),
(12, 1, 11, 1, 1, 1, 1),
(13, 1, 6, 1, 1, 1, 1),
(14, 1, 17, 1, 1, 1, 1),
(15, 1, 15, 1, 1, 1, 1),
(16, 1, 2, 1, 1, 1, 1),
(17, 1, 5, 1, 1, 1, 1),
(18, 1, 8, 1, 1, 1, 1),
(19, 1, 3, 1, 1, 1, 1),
(20, 1, 18, 1, 1, 1, 1),
(21, 1, 20, 1, 1, 1, 1),
(32, 5, 1, 1, 0, 0, 0),
(33, 5, 2, 1, 1, 0, 0),
(34, 5, 3, 0, 0, 0, 0),
(35, 5, 4, 0, 0, 0, 0),
(36, 5, 5, 0, 0, 0, 0),
(37, 5, 6, 0, 0, 0, 0),
(38, 5, 7, 0, 0, 0, 0),
(39, 5, 8, 0, 0, 0, 0),
(40, 5, 9, 0, 0, 0, 0),
(41, 5, 10, 0, 0, 0, 0),
(42, 5, 11, 0, 0, 0, 0),
(43, 5, 12, 0, 0, 0, 0),
(44, 5, 13, 0, 0, 0, 0),
(45, 5, 14, 0, 0, 0, 0),
(46, 5, 15, 0, 0, 0, 0),
(47, 5, 16, 0, 0, 0, 0),
(48, 5, 17, 0, 0, 0, 0),
(49, 5, 18, 0, 0, 0, 0),
(50, 5, 19, 1, 0, 0, 0),
(51, 5, 20, 0, 0, 0, 0),
(52, 5, 21, 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(30) NOT NULL,
  `nombre` varchar(200) NOT NULL,
  `categoria_id` int(10) UNSIGNED DEFAULT NULL,
  `marca_id` int(10) UNSIGNED DEFAULT NULL,
  `modelo` varchar(120) DEFAULT NULL,
  `proveedor_id` int(10) UNSIGNED DEFAULT NULL,
  `precio_compra` decimal(12,2) NOT NULL DEFAULT 0.00,
  `precio_venta` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` int(11) NOT NULL DEFAULT 0,
  `ubicacion` varchar(80) DEFAULT NULL,
  `garantia_meses` int(11) NOT NULL DEFAULT 0,
  `imagen` varchar(255) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `estatus` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `creado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id`, `codigo`, `nombre`, `categoria_id`, `marca_id`, `modelo`, `proveedor_id`, `precio_compra`, `precio_venta`, `stock`, `stock_minimo`, `ubicacion`, `garantia_meses`, `imagen`, `descripcion`, `estatus`, `creado`) VALUES
(1, 'PRD-0001', 'Televisor Samsung 55\" Crystal UHD', 1, 1, 'UN55CU7000', 1, 32000.00, 42500.00, 8, 3, NULL, 12, NULL, NULL, 'activo', '2026-06-21 19:41:30'),
(2, 'PRD-0002', 'Laptop HP 15 Core i5', 2, 2, '15-fd0001', 2, 28000.00, 38900.00, 4, 2, NULL, 12, NULL, NULL, 'activo', '2026-06-21 19:41:30'),
(3, 'PRD-0003', 'Celular Samsung Galaxy A15', 3, 1, 'SM-A155', 1, 9500.00, 13900.00, 12, 5, NULL, 12, NULL, NULL, 'activo', '2026-06-21 19:41:30'),
(4, 'PRD-0004', 'Tablet Lenovo M10', 4, 3, 'TB-328', 2, 7800.00, 11500.00, 2, 4, NULL, 6, NULL, NULL, 'activo', '2026-06-21 19:41:30'),
(5, 'PRD-0005', 'Bocina JBL Flip 6', 5, 4, 'Flip 6', 3, 5200.00, 7900.00, 14, 5, NULL, 6, NULL, NULL, 'activo', '2026-06-21 19:41:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedores`
--

CREATE TABLE `proveedores` (
  `id` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `rnc` varchar(25) DEFAULT NULL,
  `contacto` varchar(120) DEFAULT NULL,
  `telefono` varchar(40) DEFAULT NULL,
  `celular` varchar(40) DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `ciudad` varchar(120) DEFAULT NULL,
  `dias_credito` int(11) NOT NULL DEFAULT 0,
  `balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estatus` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `observaciones` text DEFAULT NULL,
  `creado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `proveedores`
--

INSERT INTO `proveedores` (`id`, `codigo`, `nombre`, `rnc`, `contacto`, `telefono`, `celular`, `email`, `direccion`, `ciudad`, `dias_credito`, `balance`, `estatus`, `observaciones`, `creado`) VALUES
(1, 'PRV-0001', 'Distribuidora Electrónica del Este SRL', '1-31-54321-9', 'José Ramírez', '809-555-6060', NULL, 'ventas@deeste.do', NULL, 'Santo Domingo', 30, 85400.00, 'activo', NULL, '2026-06-21 19:41:30'),
(2, 'PRV-0002', 'TecnoImport Caribe', '1-31-22334-5', 'María Polanco', '809-555-7070', NULL, 'compras@tecnoimport.do', NULL, 'Santiago', 45, 0.00, 'activo', NULL, '2026-06-21 19:41:30'),
(3, 'PRV-0003', 'Repuestos García', '1-30-88776-3', 'Manuel García', '809-555-8080', NULL, 'info@repuestosgarcia.do', NULL, 'Santo Domingo', 15, 12300.00, 'activo', NULL, '2026-06-21 19:41:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reparaciones`
--

CREATE TABLE `reparaciones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `orden` varchar(20) NOT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `cliente_nombre` varchar(160) DEFAULT NULL,
  `cliente_telefono` varchar(40) DEFAULT NULL,
  `equipo_codigo` varchar(30) DEFAULT NULL,
  `equipo_tipo` enum('Televisor','Laptop','Monitor','Tablet','Celular','Audio','Consola','Otro') NOT NULL DEFAULT 'Otro',
  `marca` varchar(80) DEFAULT NULL,
  `modelo` varchar(120) DEFAULT NULL,
  `serie` varchar(120) DEFAULT NULL,
  `color` varchar(60) DEFAULT NULL,
  `accesorios` varchar(255) DEFAULT NULL,
  `problema` varchar(255) DEFAULT NULL,
  `descripcion_tecnica` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `tecnico_id` int(10) UNSIGNED DEFAULT NULL,
  `prioridad` enum('Baja','Normal','Alta','Urgente') NOT NULL DEFAULT 'Normal',
  `ubicacion` varchar(80) DEFAULT NULL,
  `costo_estimado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `costo_final` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado` enum('Recibido','En diagnóstico','En reparación','Esperando repuestos','Reparado','Entregado','Cancelado') NOT NULL DEFAULT 'Recibido',
  `fecha_ingreso` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_estimada` date DEFAULT NULL,
  `fecha_entrega` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `reparaciones`
--

INSERT INTO `reparaciones` (`id`, `orden`, `cliente_id`, `cliente_nombre`, `cliente_telefono`, `equipo_codigo`, `equipo_tipo`, `marca`, `modelo`, `serie`, `color`, `accesorios`, `problema`, `descripcion_tecnica`, `observaciones`, `tecnico_id`, `prioridad`, `ubicacion`, `costo_estimado`, `costo_final`, `estado`, `fecha_ingreso`, `fecha_estimada`, `fecha_entrega`) VALUES
(1, 'REP-0001', 2, 'Rosa Jiménez', '809-555-2020', NULL, 'Televisor', 'LG', '50UP7000', 'LG50-2023-001', NULL, NULL, 'No enciende', NULL, NULL, 1, 'Normal', NULL, 3500.00, 0.00, 'En reparación', '2026-06-17 09:00:00', '2026-06-22', NULL),
(2, 'REP-0002', 3, 'Pedro Castillo', '809-555-3030', NULL, 'Laptop', 'Dell', 'Inspiron 15', 'DL-INS-2022-77', NULL, NULL, 'Pantalla rota', NULL, NULL, 1, 'Alta', NULL, 6800.00, 0.00, 'Reparado', '2026-06-18 11:30:00', '2026-06-25', NULL),
(3, 'REP-0003', 4, 'Ana Beltré', '809-555-4040', NULL, 'Celular', 'Apple', 'iPhone 12', 'APL12-2021-55', NULL, NULL, 'No carga', NULL, NULL, 1, 'Normal', NULL, 2200.00, 0.00, 'Recibido', '2026-06-20 15:10:00', '2026-06-23', NULL),
(4, 'REP-0004', NULL, 'CLIENTE DEMO', '809-555-6060', 'REP-0004', 'Televisor', 'SAMSUNG', 'QLED', '22222', 'NEGRO', 'BASE Y CABLE', 'NO ENCIENDE', 'CONFIRMADO, NO ENCIEDEN', 'TIENE UN ESQUINA ROTA', 2, 'Normal', 'ALMACEN 1', 2500.00, 0.00, 'Reparado', '2026-06-22 12:25:18', '2026-06-30', NULL),
(5, 'REP-0005', 3, 'Pedro Castillo', '809-555-3030', 'REP-0005', 'Televisor', 'LG', '999', '1234', 'NEGRO', 'BASE', 'NO ENCIENDE', 'NO ENCIENDE', '', 2, 'Baja', 'ALMACEN', 2500.00, 0.00, 'Entregado', '2026-06-22 15:36:28', '2026-06-29', '2026-06-22 15:38:19');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reparacion_historial`
--

CREATE TABLE `reparacion_historial` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reparacion_id` bigint(20) UNSIGNED NOT NULL,
  `estado` varchar(40) NOT NULL,
  `nota` varchar(255) DEFAULT NULL,
  `usuario_id` int(10) UNSIGNED DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `reparacion_historial`
--

INSERT INTO `reparacion_historial` (`id`, `reparacion_id`, `estado`, `nota`, `usuario_id`, `fecha`) VALUES
(1, 1, 'Recibido', 'Equipo recibido en recepción', 1, '2026-06-21 19:41:30'),
(2, 1, 'En diagnóstico', 'Se revisa fuente de poder', 4, '2026-06-21 19:41:30'),
(3, 1, 'En reparación', 'Reemplazo de capacitores', 4, '2026-06-21 19:41:30'),
(4, 2, 'Recibido', 'Equipo recibido', 1, '2026-06-21 19:41:30'),
(5, 2, 'Esperando repuestos', 'Se ordena pantalla LCD', 4, '2026-06-21 19:41:30'),
(6, 4, 'Recibido', 'Equipo recibido', 5, '2026-06-22 16:25:18'),
(7, 4, 'En diagnóstico', 'JUNIOR LE HICE UNA CHEQUEO Y TIENE  LA TARJETA QUEMADA', 5, '2026-06-22 16:26:27'),
(8, 4, 'En reparación', 'SE LE CAMBIO LA TARJETA POR UNA NUEVA', 5, '2026-06-22 16:27:09'),
(9, 4, 'Reparado', 'EL EQUIPO ESTA LISTO PARA ENTREGA', 5, '2026-06-22 16:28:02'),
(10, 5, 'Recibido', 'Equipo recibido', 5, '2026-06-22 19:36:28'),
(11, 5, 'En diagnóstico', 'NO ENCIENDE', 5, '2026-06-22 19:36:50'),
(12, 5, 'En reparación', 'CAMBIO DE TARJETA', 5, '2026-06-22 19:37:16'),
(13, 5, 'Reparado', 'LISTO PARA ENTREGA AL CLIENTE', 5, '2026-06-22 19:37:58'),
(14, 5, 'Entregado', 'ENTRAGADO A JUAN EL HIJO DEL DUEÑO', 5, '2026-06-22 19:38:19'),
(15, 2, 'Reparado', 'Reparación Completada', 5, '2026-06-24 16:01:44');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(60) NOT NULL,
  `descripcion` varchar(160) DEFAULT NULL,
  `es_sistema` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `nombre`, `descripcion`, `es_sistema`) VALUES
(1, 'Administrador', 'Acceso total al sistema', 1),
(2, 'Gerente', 'Supervisión y reportes', 1),
(3, 'Vendedor', 'Ventas, clientes y cotizaciones', 1),
(4, 'Técnico', 'Reparaciones y servicio', 1),
(5, 'Cajero', 'Caja, cobros y facturación', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `usuario` varchar(60) NOT NULL,
  `email` varchar(160) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol_id` int(10) UNSIGNED NOT NULL,
  `empleado_id` int(10) UNSIGNED DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `estatus` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `ultimo_acceso` datetime DEFAULT NULL,
  `token_reset` varchar(120) DEFAULT NULL,
  `creado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `usuario`, `email`, `password_hash`, `rol_id`, `empleado_id`, `foto`, `estatus`, `ultimo_acceso`, `token_reset`, `creado`) VALUES
(1, 'Admin Servinet', 'admin', 'admin@servinet.do', '$2y$10$paSf8YABELGAzgJIDiW4deYiEhG8m7YBxtLw2FdlxU108uo3K2qDq', 1, NULL, NULL, 'activo', '2026-06-21 08:15:00', NULL, '2026-06-21 19:41:30'),
(2, 'Yokasta Reyes', 'yreyes', 'yokasta@servinet.do', '$2y$10$paSf8YABELGAzgJIDiW4deYiEhG8m7YBxtLw2FdlxU108uo3K2qDq', 5, NULL, NULL, 'activo', '2026-06-21 20:26:14', NULL, '2026-06-21 19:41:30'),
(3, 'Ramón Díaz', 'rdiaz', 'ramon@servinet.do', '$2y$10$paSf8YABELGAzgJIDiW4deYiEhG8m7YBxtLw2FdlxU108uo3K2qDq', 3, NULL, NULL, 'activo', '2026-06-20 16:05:00', NULL, '2026-06-21 19:41:30'),
(4, 'Luis Fernández', 'lfernandez', 'luis@servinet.do', '$2y$10$paSf8YABELGAzgJIDiW4deYiEhG8m7YBxtLw2FdlxU108uo3K2qDq', 4, NULL, NULL, 'activo', '2026-06-19 11:20:00', NULL, '2026-06-21 19:41:30'),
(5, 'Usuario Demo', 'demo', 'demo@example.com', '$2y$10$paSf8YABELGAzgJIDiW4deYiEhG8m7YBxtLw2FdlxU108uo3K2qDq', 1, NULL, NULL, 'activo', '2026-07-06 19:49:30', NULL, '2026-06-21 20:19:53'),
(6, 'Usuario Prueba', 'prueba', 'prueba@example.com', '$2y$10$paSf8YABELGAzgJIDiW4deYiEhG8m7YBxtLw2FdlxU108uo3K2qDq', 1, NULL, NULL, 'activo', NULL, NULL, '2026-06-25 01:49:59');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `numero` varchar(20) NOT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `cliente_nombre` varchar(160) DEFAULT NULL,
  `usuario_id` int(10) UNSIGNED DEFAULT NULL,
  `vendedor_id` int(10) UNSIGNED DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `tipo_pago` enum('contado','credito') NOT NULL DEFAULT 'contado',
  `ncf_tipo` varchar(40) DEFAULT NULL,
  `ncf` varchar(20) DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `itbis` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `monto_recibido` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cambio` decimal(12,2) NOT NULL DEFAULT 0.00,
  `adelanto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fecha_vencimiento` date DEFAULT NULL,
  `metodo_pago` enum('efectivo','tarjeta','transferencia','cheque','mixto') NOT NULL DEFAULT 'efectivo',
  `estado` enum('pagada','pendiente','parcial','anulada') NOT NULL DEFAULT 'pagada',
  `motivo_anulacion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id`, `numero`, `cliente_id`, `cliente_nombre`, `usuario_id`, `vendedor_id`, `fecha`, `tipo_pago`, `ncf_tipo`, `ncf`, `subtotal`, `descuento`, `itbis`, `total`, `monto_recibido`, `cambio`, `adelanto`, `balance`, `fecha_vencimiento`, `metodo_pago`, `estado`, `motivo_anulacion`) VALUES
(1, 'FAC-0001', 5, 'Comercial Hernández SRL', 2, 3, '2026-06-18 10:30:00', 'credito', 'Crédito Fiscal', 'B0100000123', 49000.00, 0.00, 8820.00, 57820.00, 0.00, 0.00, 0.00, 0.00, NULL, 'transferencia', 'pendiente', NULL),
(2, 'FAC-0002', 1, 'Juan Martínez', 2, 3, '2026-06-19 14:05:00', 'contado', 'Consumo', 'B0200000456', 13900.00, 0.00, 2502.00, 16402.00, 17000.00, 598.00, 0.00, 0.00, NULL, 'efectivo', 'pagada', NULL),
(3, 'FAC-000003', NULL, 'Cliente de paso', 5, 5, '2026-06-22 12:21:18', 'contado', 'Consumo', 'B0200000457', 38900.00, 0.00, 7002.00, 45902.00, 45902.00, 0.00, 0.00, 0.00, NULL, 'efectivo', 'pagada', NULL),
(4, 'FAC-000004', 1, 'Juan Martínez', 5, 5, '2026-06-22 12:22:47', 'contado', NULL, NULL, 7900.00, 0.00, 1422.00, 9322.00, 9322.00, 0.00, 0.00, 0.00, NULL, 'tarjeta', 'pagada', NULL),
(5, 'FAC-000005', NULL, 'Cliente de paso', 5, 5, '2026-06-23 12:50:08', 'contado', NULL, NULL, 57500.00, 0.00, 10350.00, 67850.00, 67850.00, 0.00, 0.00, 0.00, NULL, 'efectivo', 'pagada', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `venta_detalle`
--

CREATE TABLE `venta_detalle` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `venta_id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED DEFAULT NULL,
  `descripcion` varchar(200) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL DEFAULT 1.00,
  `precio` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `venta_detalle`
--

INSERT INTO `venta_detalle` (`id`, `venta_id`, `producto_id`, `descripcion`, `cantidad`, `precio`, `descuento`, `total`) VALUES
(1, 1, 1, 'Televisor Samsung 55\" Crystal UHD', 1.00, 42500.00, 0.00, 42500.00),
(2, 1, 5, 'Bocina JBL Flip 6', 1.00, 7900.00, 1400.00, 6500.00),
(3, 2, 3, 'Celular Samsung Galaxy A15', 1.00, 13900.00, 0.00, 13900.00),
(4, 3, 2, 'Laptop HP 15 Core i5', 1.00, 38900.00, 0.00, 38900.00),
(5, 4, 5, 'Bocina JBL Flip 6', 1.00, 7900.00, 0.00, 7900.00),
(6, 5, 4, 'Tablet Lenovo M10', 5.00, 11500.00, 0.00, 57500.00);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `bitacora`
--
ALTER TABLE `bitacora`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bitacora_user` (`usuario_id`),
  ADD KEY `idx_bitacora_fecha` (`fecha`);

--
-- Indices de la tabla `caja_movimientos`
--
ALTER TABLE `caja_movimientos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cm_sesion` (`sesion_id`);

--
-- Indices de la tabla `caja_sesiones`
--
ALTER TABLE `caja_sesiones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_caja_fecha` (`fecha`);

--
-- Indices de la tabla `campanas`
--
ALTER TABLE `campanas`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_categoria` (`nombre`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cliente_codigo` (`codigo`),
  ADD KEY `idx_cliente_nombre` (`nombre`);

--
-- Indices de la tabla `cliente_garantes`
--
ALTER TABLE `cliente_garantes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_gar_cliente` (`cliente_id`);

--
-- Indices de la tabla `cliente_referencias`
--
ALTER TABLE `cliente_referencias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_ref_cliente` (`cliente_id`);

--
-- Indices de la tabla `cobros`
--
ALTER TABLE `cobros`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cobro_cuenta` (`cuenta_id`);

--
-- Indices de la tabla `comisiones`
--
ALTER TABLE `comisiones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_com_emp` (`empleado_id`);

--
-- Indices de la tabla `compras`
--
ALTER TABLE `compras`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_compra_numero` (`numero`),
  ADD KEY `fk_compra_prov` (`proveedor_id`);

--
-- Indices de la tabla `compra_detalle`
--
ALTER TABLE `compra_detalle`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cpd_compra` (`compra_id`);

--
-- Indices de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  ADD PRIMARY KEY (`clave`);

--
-- Indices de la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cot_numero` (`numero`),
  ADD KEY `fk_cot_cliente` (`cliente_id`);

--
-- Indices de la tabla `cotizacion_detalle`
--
ALTER TABLE `cotizacion_detalle`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cd_cot` (`cotizacion_id`);

--
-- Indices de la tabla `cuentas_cobrar`
--
ALTER TABLE `cuentas_cobrar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cxc_cliente` (`cliente_id`);

--
-- Indices de la tabla `cuentas_pagar`
--
ALTER TABLE `cuentas_pagar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cxp_prov` (`proveedor_id`);

--
-- Indices de la tabla `cupones`
--
ALTER TABLE `cupones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cupon` (`codigo`);

--
-- Indices de la tabla `ecf_comprobantes`
--
ALTER TABLE `ecf_comprobantes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_encf` (`encf`),
  ADD KEY `fk_ecf_cliente` (`cliente_id`);

--
-- Indices de la tabla `empleados`
--
ALTER TABLE `empleados`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_emp_codigo` (`codigo`);

--
-- Indices de la tabla `empresa`
--
ALTER TABLE `empresa`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `gastos`
--
ALTER TABLE `gastos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_gasto_cat` (`categoria_id`);

--
-- Indices de la tabla `gasto_categorias`
--
ALTER TABLE `gasto_categorias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_gasto_cat` (`nombre`);

--
-- Indices de la tabla `ia_conversaciones`
--
ALTER TABLE `ia_conversaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_iac_user` (`usuario_id`);

--
-- Indices de la tabla `ia_mensajes`
--
ALTER TABLE `ia_mensajes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_iam_conv` (`conversacion_id`);

--
-- Indices de la tabla `inventario_movimientos`
--
ALTER TABLE `inventario_movimientos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_mov_prod` (`producto_id`);

--
-- Indices de la tabla `marcas`
--
ALTER TABLE `marcas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_marca` (`nombre`);

--
-- Indices de la tabla `modulos`
--
ALTER TABLE `modulos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_modulo` (`clave`);

--
-- Indices de la tabla `ncf_secuencias`
--
ALTER TABLE `ncf_secuencias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ncf_prefijo` (`prefijo`);

--
-- Indices de la tabla `nomina_detalle`
--
ALTER TABLE `nomina_detalle`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_nd_periodo` (`periodo_id`),
  ADD KEY `fk_nd_empleado` (`empleado_id`);

--
-- Indices de la tabla `nomina_periodos`
--
ALTER TABLE `nomina_periodos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `pagos_proveedor`
--
ALTER TABLE `pagos_proveedor`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pp_cuenta` (`cuenta_id`);

--
-- Indices de la tabla `permisos`
--
ALTER TABLE `permisos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rol_modulo` (`rol_id`,`modulo_id`),
  ADD KEY `fk_perm_rol` (`rol_id`),
  ADD KEY `fk_perm_modulo` (`modulo_id`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_prod_codigo` (`codigo`),
  ADD KEY `fk_prod_cat` (`categoria_id`),
  ADD KEY `fk_prod_marca` (`marca_id`),
  ADD KEY `fk_prod_prov` (`proveedor_id`);

--
-- Indices de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_prov_codigo` (`codigo`);

--
-- Indices de la tabla `reparaciones`
--
ALTER TABLE `reparaciones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rep_orden` (`orden`),
  ADD KEY `fk_rep_cliente` (`cliente_id`);

--
-- Indices de la tabla `reparacion_historial`
--
ALTER TABLE `reparacion_historial`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rh_rep` (`reparacion_id`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rol_nombre` (`nombre`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_usuario` (`usuario`),
  ADD KEY `fk_user_rol` (`rol_id`);

--
-- Indices de la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_venta_numero` (`numero`),
  ADD KEY `fk_venta_cliente` (`cliente_id`);

--
-- Indices de la tabla `venta_detalle`
--
ALTER TABLE `venta_detalle`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_vd_venta` (`venta_id`),
  ADD KEY `fk_vd_prod` (`producto_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `bitacora`
--
ALTER TABLE `bitacora`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT de la tabla `caja_movimientos`
--
ALTER TABLE `caja_movimientos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `caja_sesiones`
--
ALTER TABLE `caja_sesiones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `campanas`
--
ALTER TABLE `campanas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `cliente_garantes`
--
ALTER TABLE `cliente_garantes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cliente_referencias`
--
ALTER TABLE `cliente_referencias`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cobros`
--
ALTER TABLE `cobros`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `comisiones`
--
ALTER TABLE `comisiones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `compras`
--
ALTER TABLE `compras`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `compra_detalle`
--
ALTER TABLE `compra_detalle`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `cotizacion_detalle`
--
ALTER TABLE `cotizacion_detalle`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `cuentas_cobrar`
--
ALTER TABLE `cuentas_cobrar`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `cuentas_pagar`
--
ALTER TABLE `cuentas_pagar`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `cupones`
--
ALTER TABLE `cupones`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `ecf_comprobantes`
--
ALTER TABLE `ecf_comprobantes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `empleados`
--
ALTER TABLE `empleados`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `empresa`
--
ALTER TABLE `empresa`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `gastos`
--
ALTER TABLE `gastos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `gasto_categorias`
--
ALTER TABLE `gasto_categorias`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `ia_conversaciones`
--
ALTER TABLE `ia_conversaciones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `ia_mensajes`
--
ALTER TABLE `ia_mensajes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `inventario_movimientos`
--
ALTER TABLE `inventario_movimientos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `marcas`
--
ALTER TABLE `marcas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `modulos`
--
ALTER TABLE `modulos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT de la tabla `ncf_secuencias`
--
ALTER TABLE `ncf_secuencias`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `nomina_detalle`
--
ALTER TABLE `nomina_detalle`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `nomina_periodos`
--
ALTER TABLE `nomina_periodos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `pagos_proveedor`
--
ALTER TABLE `pagos_proveedor`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `permisos`
--
ALTER TABLE `permisos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `reparaciones`
--
ALTER TABLE `reparaciones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `reparacion_historial`
--
ALTER TABLE `reparacion_historial`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `venta_detalle`
--
ALTER TABLE `venta_detalle`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `caja_movimientos`
--
ALTER TABLE `caja_movimientos`
  ADD CONSTRAINT `fk_cm_sesion` FOREIGN KEY (`sesion_id`) REFERENCES `caja_sesiones` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `cliente_garantes`
--
ALTER TABLE `cliente_garantes`
  ADD CONSTRAINT `fk_gar_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `cliente_referencias`
--
ALTER TABLE `cliente_referencias`
  ADD CONSTRAINT `fk_ref_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `cobros`
--
ALTER TABLE `cobros`
  ADD CONSTRAINT `fk_cobro_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas_cobrar` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `comisiones`
--
ALTER TABLE `comisiones`
  ADD CONSTRAINT `fk_com_emp` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `compras`
--
ALTER TABLE `compras`
  ADD CONSTRAINT `fk_compra_prov` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `compra_detalle`
--
ALTER TABLE `compra_detalle`
  ADD CONSTRAINT `fk_cpd_compra` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD CONSTRAINT `fk_cot_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `cotizacion_detalle`
--
ALTER TABLE `cotizacion_detalle`
  ADD CONSTRAINT `fk_cd_cot` FOREIGN KEY (`cotizacion_id`) REFERENCES `cotizaciones` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `cuentas_cobrar`
--
ALTER TABLE `cuentas_cobrar`
  ADD CONSTRAINT `fk_cxc_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `cuentas_pagar`
--
ALTER TABLE `cuentas_pagar`
  ADD CONSTRAINT `fk_cxp_prov` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `ecf_comprobantes`
--
ALTER TABLE `ecf_comprobantes`
  ADD CONSTRAINT `fk_ecf_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `gastos`
--
ALTER TABLE `gastos`
  ADD CONSTRAINT `fk_gasto_cat` FOREIGN KEY (`categoria_id`) REFERENCES `gasto_categorias` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `ia_conversaciones`
--
ALTER TABLE `ia_conversaciones`
  ADD CONSTRAINT `fk_iac_user` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `ia_mensajes`
--
ALTER TABLE `ia_mensajes`
  ADD CONSTRAINT `fk_iam_conv` FOREIGN KEY (`conversacion_id`) REFERENCES `ia_conversaciones` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `inventario_movimientos`
--
ALTER TABLE `inventario_movimientos`
  ADD CONSTRAINT `fk_mov_prod` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `nomina_detalle`
--
ALTER TABLE `nomina_detalle`
  ADD CONSTRAINT `fk_nd_empleado` FOREIGN KEY (`empleado_id`) REFERENCES `empleados` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_nd_periodo` FOREIGN KEY (`periodo_id`) REFERENCES `nomina_periodos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `pagos_proveedor`
--
ALTER TABLE `pagos_proveedor`
  ADD CONSTRAINT `fk_pp_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas_pagar` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `permisos`
--
ALTER TABLE `permisos`
  ADD CONSTRAINT `fk_perm_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_perm_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `productos`
--
ALTER TABLE `productos`
  ADD CONSTRAINT `fk_prod_cat` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_prod_marca` FOREIGN KEY (`marca_id`) REFERENCES `marcas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_prod_prov` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `reparaciones`
--
ALTER TABLE `reparaciones`
  ADD CONSTRAINT `fk_rep_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `reparacion_historial`
--
ALTER TABLE `reparacion_historial`
  ADD CONSTRAINT `fk_rh_rep` FOREIGN KEY (`reparacion_id`) REFERENCES `reparaciones` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_user_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`);

--
-- Filtros para la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `fk_venta_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `venta_detalle`
--
ALTER TABLE `venta_detalle`
  ADD CONSTRAINT `fk_vd_prod` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_vd_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
