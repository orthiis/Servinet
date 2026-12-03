# Cómo contribuir a Servinet

¡Gracias por tu interés en mejorar Servinet! Esta guía explica cómo preparar tu entorno y enviar cambios.

## Antes de empezar

- Revisa los [issues abiertos](https://github.com/orthiis/Servinet/issues) y el [ROADMAP](ROADMAP.md) para ver en qué se está trabajando.
- Si quieres proponer algo grande (un módulo nuevo, un cambio en la base de datos), abre primero un issue para conversarlo.
- Para reportar una vulnerabilidad **no abras un issue público**: sigue las instrucciones de [SECURITY.md](SECURITY.md).

## Preparar el entorno local

1. Instala [XAMPP](https://www.apachefriends.org/) (PHP 8.1 o superior y MySQL/MariaDB).
2. Haz un *fork* del repositorio y clónalo dentro de `htdocs`:
   ```bash
   git clone https://github.com/<tu-usuario>/Servinet.git servinet
   ```
3. Crea la base de datos `servinet` e importa `database/servinet_demo.sql`.
4. Copia `.env.example` como `.env` y ajusta tus datos locales.
5. Abre `http://localhost/servinet` e ingresa con `admin` / `demo1234`.

## Flujo de trabajo

1. Crea una rama a partir de `main` con un nombre descriptivo:
   `feature/portal-clientes`, `fix/calculo-itbis`, `docs/instalacion`.
2. Haz commits pequeños y con mensajes claros, en español o inglés:
   `Agregar filtro por técnico en reparaciones`.
3. Prueba tu cambio en el navegador, en modo claro y oscuro, antes de enviarlo.
4. Abre un *Pull Request* hacia `main` explicando **qué** cambia, **por qué** y cómo probarlo. Incluye capturas si cambias la interfaz.

## Estilo de código

- **PHP:** usa siempre consultas preparadas con PDO (`db_uno`, `db_todo`, `db_ejecutar`). Nunca concatenes datos del usuario en SQL.
- **Salida HTML:** escapa los valores con la función `e()`.
- **Estructura:** cada módulo tiene su página (`modulo.php`) y su endpoint (`ajax/modulo.php`) que responde JSON.
- **Nombres:** variables y funciones en español, siguiendo el estilo existente.
- **Base de datos:** si cambias la estructura, actualiza también `database/servinet_demo.sql`.

## Reglas importantes

- **Nunca** subas credenciales, archivos `.env`, volcados de bases de datos reales ni datos de clientes.
- Usa únicamente datos ficticios en ejemplos, pruebas y capturas de pantalla.
- Al contribuir aceptas que tu código se publique bajo la [licencia MIT](LICENSE) del proyecto.
