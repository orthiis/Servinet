# Política de seguridad

## Versiones con soporte

| Versión | Soporte de seguridad |
|---|---|
| 1.x | ✅ Sí |
| < 1.0 | ❌ No |

## Cómo reportar una vulnerabilidad

**No publiques vulnerabilidades en issues, discusiones ni pull requests públicos.**

Repórtalas de forma privada por GitHub:

1. Entra a la pestaña [**Security**](https://github.com/orthiis/Servinet/security) del repositorio.
2. Haz clic en **Report a vulnerability**.
3. Incluye en tu reporte:
   - Descripción del problema y su posible impacto
   - Archivo o módulo afectado (por ejemplo `ajax/pos.php`)
   - Pasos para reproducirlo o una prueba de concepto
   - Versión de Servinet, PHP y MySQL/MariaDB que usaste

## Qué esperar

- Confirmación de recibido en un plazo de **5 días hábiles**.
- Una evaluación inicial y un plan de corrección en un plazo de **15 días hábiles**.
- Te avisaremos cuando se publique la corrección y, si lo deseas, te daremos crédito en las notas de la versión.

Te pedimos no divulgar la vulnerabilidad públicamente hasta que exista una corrección publicada.

## Buenas prácticas para quienes instalan Servinet

- Guarda las credenciales solo en el archivo `.env` y nunca lo subas a un repositorio.
- En producción usa `APP_ENV=production` y `APP_DEBUG=false`.
- Cambia la contraseña del usuario demo (`admin` / `demo1234`) o elimínalo antes de usar el sistema con datos reales.
- Usa HTTPS y mantén PHP y MySQL/MariaDB actualizados.
- Haz copias de seguridad periódicas de la base de datos.
