<div align="center">

# Servinet

**Plataforma de gestión empresarial con inteligencia artificial para talleres de reparación de electrónica y tiendas minoristas.**

*AI-powered business management platform for electronics repair shops and retailers.*

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![Groq](https://img.shields.io/badge/IA-Groq%20%C2%B7%20Llama%203.3-F55036)
![Versión](https://img.shields.io/github/v/release/orthiis/Servinet?label=versi%C3%B3n)
![Licencia](https://img.shields.io/badge/licencia-MIT-green)

</div>

---

## Descripción

**Servinet** es un sistema web tipo ERP pensado para negocios de electrónica en América Latina, comenzando por República Dominicana: talleres que reparan televisores, laptops y celulares, y que además venden productos y repuestos.

Reúne en un solo lugar el punto de venta, las órdenes de reparación, el inventario, la facturación con comprobantes fiscales (NCF / e-CF de la DGII), las finanzas y los empleados. Incluye un **asistente con IA** que responde preguntas sobre el negocio en lenguaje natural, por ejemplo: *"¿Cuánto he vendido este mes?"* o *"¿Qué equipos están en reparación?"*.

## Funcionalidades

| Área | Módulos |
|---|---|
| **Ventas** | Punto de venta (POS), facturación, cotizaciones, cupones y campañas de marketing |
| **Taller** | Órdenes de reparación con estados (recibido → diagnóstico → reparación → entregado), historial, técnico asignado e impresión de órdenes |
| **Inventario** | Productos, categorías, marcas, movimientos de stock, alertas de stock bajo, compras y proveedores |
| **Clientes** | Fichas de clientes (personas y empresas), límite de crédito, garantes y referencias |
| **Finanzas** | Caja (apertura/cierre), cuentas por cobrar, cuentas por pagar y gastos por categoría |
| **Fiscal (RD)** | Secuencias NCF, ITBIS configurable y estructura para facturación electrónica e-CF |
| **Personal** | Empleados, nómina por periodos y comisiones |
| **Administración** | Usuarios, roles y permisos por módulo, bitácora de actividad y configuración de la empresa |
| **Reportes** | Panel con gráficos y exportación a PDF y Excel |
| **Inteligencia artificial** | Asistente conversacional que consulta los datos reales del negocio (ventas, stock, reparaciones, cuentas por cobrar) |

Además: tema claro/oscuro, búsqueda global y notificaciones.

## Tecnologías

- **Backend:** PHP 8 (PDO, consultas preparadas), arquitectura de páginas con endpoints AJAX
- **Base de datos:** MySQL / MariaDB (utf8mb4)
- **Frontend:** HTML, CSS y JavaScript sin framework; [ApexCharts](https://apexcharts.com/), [SweetAlert2](https://sweetalert2.github.io/) y [Bootstrap Icons](https://icons.getbootstrap.com/)
- **IA:** [Groq](https://groq.com/) con el modelo `llama-3.3-70b-versatile` (API compatible con OpenAI)
- **Entorno:** XAMPP para desarrollo local y cPanel para producción

## Estructura del proyecto

```
servinet/
├── ai/              # Cliente de Groq, armado del contexto y prompts del asistente
├── ajax/            # Endpoints JSON de cada módulo
├── assets/          # CSS, JS e imágenes
├── config/          # config.php (lee .env) y conexion.php (PDO singleton)
├── database/        # servinet_demo.sql: estructura + datos de demostración
├── includes/        # Autenticación, layout (header/sidebar/footer) y funciones
├── reportes/        # Exportación a PDF y Excel
└── *.php            # Páginas de cada módulo (pos, reparaciones, inventario...)
```

## Instalación local

1. Clona el repositorio dentro de `htdocs` de XAMPP:
   ```bash
   git clone https://github.com/orthiis/Servinet.git servinet
   ```
2. Crea una base de datos llamada `servinet` e importa `database/servinet_demo.sql` (por phpMyAdmin o con `mysql -u root servinet < database/servinet_demo.sql`).
3. Copia `.env.example` como `.env` y ajusta los datos de conexión. Para el asistente de IA, crea una llave gratis en [console.groq.com](https://console.groq.com) y colócala en `GROQ_API_KEY`.
4. Abre `http://localhost/servinet` en el navegador.

**Acceso de demostración:** usuario `admin` · contraseña `demo1234`. Cámbiala después de entrar.

> Todos los datos incluidos en `servinet_demo.sql` son ficticios.

## Capturas de pantalla

> Capturas tomadas con la base de datos de demostración (datos ficticios).

| Inicio de sesión | Panel principal |
|---|---|
| ![Login](docs/screenshots/login.png) | ![Dashboard](docs/screenshots/dashboard.png) |

| Punto de venta | Reparaciones |
|---|---|
| ![POS](docs/screenshots/pos.png) | ![Reparaciones](docs/screenshots/reparaciones.png) |

| Inventario | Asistente IA |
|---|---|
| ![Inventario](docs/screenshots/inventario.png) | ![Asistente IA](docs/screenshots/asistente-ia.png) |

## Objetivos futuros

Resumen de los próximos pasos. El plan detallado por versiones está en el [ROADMAP](ROADMAP.md).

- [ ] Facturación electrónica e-CF completa con la DGII (firma digital y envío)
- [ ] Portal del cliente para consultar el estado de su reparación
- [ ] Notificaciones por WhatsApp y correo al cambiar el estado de una orden
- [ ] Soporte multi-sucursal y multi-moneda
- [ ] Adaptación fiscal para otros países de América Latina
- [ ] IA predictiva: pronóstico de ventas y sugerencias de reabastecimiento
- [ ] Aplicación móvil para técnicos
- [ ] API REST para integraciones externas

## Seguridad

- Las credenciales (base de datos y API de IA) se leen únicamente del archivo `.env`, que está excluido del repositorio.
- Contraseñas almacenadas con `password_hash` (bcrypt) y consultas con PDO preparadas.
- Si encuentras un problema de seguridad, repórtalo de forma privada siguiendo [SECURITY.md](SECURITY.md).

## Contribuir

¡Las contribuciones son bienvenidas! Lee [CONTRIBUTING.md](CONTRIBUTING.md) para preparar tu entorno y enviar cambios.

## Licencia

Distribuido bajo la [licencia MIT](LICENSE).

## Autor

Desarrollado por **Orthiis** · República Dominicana 🇩🇴
