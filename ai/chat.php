<?php
/**
 * =====================================================================
 *  SERVINET · ai/chat.php
 *  Lógica del chatbot: arma el contexto, llama a Groq y guarda el
 *  historial en ia_conversaciones + ia_mensajes.
 * ---------------------------------------------------------------------
 *  Se usa como librería desde ajax/asistente-ia.php.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/groq.php';
require_once __DIR__ . '/context_builder.php';
require_once __DIR__ . '/prompt_templates.php';

if (!function_exists('ia_nueva_conversacion')) {
    function ia_nueva_conversacion(string $titulo, ?int $usuarioId): int
    {
        $titulo = mb_substr(trim($titulo) ?: 'Nueva conversación', 0, 150);
        return (int) db_ejecutar("INSERT INTO ia_conversaciones (usuario_id,titulo) VALUES (?,?)", [$usuarioId, $titulo]);
    }
}

if (!function_exists('ia_conversaciones')) {
    function ia_conversaciones(?int $usuarioId, int $limite = 30): array
    {
        return db_todo("SELECT id, titulo, creado FROM ia_conversaciones WHERE usuario_id <=> ? OR ? IS NULL ORDER BY id DESC LIMIT $limite", [$usuarioId, $usuarioId]);
    }
}

if (!function_exists('ia_historial')) {
    function ia_historial(int $convId): array
    {
        return db_todo("SELECT rol, contenido, creado FROM ia_mensajes WHERE conversacion_id=? AND rol<>'system' ORDER BY id ASC", [$convId]);
    }
}

if (!function_exists('ia_eliminar_conversacion')) {
    function ia_eliminar_conversacion(int $convId): void
    {
        db_ejecutar("DELETE FROM ia_mensajes WHERE conversacion_id=?", [$convId]);
        db_ejecutar("DELETE FROM ia_conversaciones WHERE id=?", [$convId]);
    }
}

if (!function_exists('ia_responder')) {
    /**
     * Procesa un mensaje del usuario y devuelve la respuesta del asistente.
     * @return array ['conversacion_id'=>int, 'respuesta'=>string]
     */
    function ia_responder(int $convId, string $mensajeUsuario, ?int $usuarioId): array
    {
        $mensajeUsuario = trim($mensajeUsuario);
        if ($mensajeUsuario === '') {
            throw new InvalidArgumentException('Escribe un mensaje para el asistente.');
        }

        // Crear conversación si no existe
        if ($convId <= 0) {
            $convId = ia_nueva_conversacion($mensajeUsuario, $usuarioId);
        }

        // Guardar el mensaje del usuario
        db_ejecutar("INSERT INTO ia_mensajes (conversacion_id,rol,contenido) VALUES (?,?,?)", [$convId, 'user', $mensajeUsuario]);

        // Construir la conversación para el modelo
        $contexto = ia_contexto_negocio();
        $mensajes = [['role' => 'system', 'content' => ia_system_prompt($contexto)]];
        // Historial reciente (últimos 12 turnos) para mantener contexto
        $hist = db_todo("SELECT rol, contenido FROM ia_mensajes WHERE conversacion_id=? AND rol<>'system' ORDER BY id DESC LIMIT 12", [$convId]);
        $hist = array_reverse($hist);
        foreach ($hist as $m) {
            $mensajes[] = ['role' => ($m['rol'] === 'assistant' ? 'assistant' : 'user'), 'content' => $m['contenido']];
        }

        // Llamar a Groq
        $ia = new GroqAI();
        $respuesta = $ia->chat($mensajes);

        // Guardar la respuesta
        db_ejecutar("INSERT INTO ia_mensajes (conversacion_id,rol,contenido) VALUES (?,?,?)", [$convId, 'assistant', $respuesta]);

        if (function_exists('registrar_bitacora')) {
            registrar_bitacora('Consultó al asistente IA', 'asistente_ia', mb_substr($mensajeUsuario, 0, 80));
        }

        return ['conversacion_id' => $convId, 'respuesta' => $respuesta];
    }
}
