<?php
/**
 * =====================================================================
 *  SERVINET · ajax/asistente-ia.php
 *  Endpoint del Asistente IA (chatbot con Groq). Usa la lógica de
 *  ai/chat.php y guarda el historial en ia_conversaciones/ia_mensajes.
 * ---------------------------------------------------------------------
 *  Acciones: enviar | conversaciones | historial | eliminar | info
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/ai/chat.php';

ob_start();
requerir_login();
requerir_permiso('asistente_ia', 'ver');

$accion = post('accion', get('accion', 'info'));
$uid = usuario_id() ?: null;

switch ($accion) {
    case 'info':
        $ia = new GroqAI();
        json_ok([
            'configurada' => $ia->configurada(),
            'modelo'      => $ia->modelo(),
            'sugerencias' => ia_sugerencias(),
        ], 'Info IA');
        break;

    case 'conversaciones':
        json_ok(['conversaciones' => ia_conversaciones($uid)], 'Conversaciones');
        break;

    case 'historial':
        json_ok(['mensajes' => ia_historial(a_entero(post('id', get('id', 0))))], 'Historial');
        break;

    case 'enviar':
        requerir_permiso('asistente_ia', 'crear');
        try {
            $r = ia_responder(a_entero(post('conversacion_id', 0)), (string) post('mensaje', ''), $uid);
            json_ok($r, 'Respuesta');
        } catch (InvalidArgumentException $e) {
            json_error($e->getMessage(), 422);
        } catch (Throwable $e) {
            json_error($e->getMessage(), 502);
        }
        break;

    case 'eliminar':
        try { ia_eliminar_conversacion(a_entero(post('id', 0))); json_ok([], 'Conversación eliminada.'); }
        catch (Throwable $e) { json_error($e->getMessage(), 409); }
        break;

    default:
        json_error('Acción no reconocida.', 400);
}
