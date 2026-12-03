<?php
/**
 * =====================================================================
 *  SERVINET · ai/prompt_templates.php
 *  Plantillas de prompts (mensaje "system") para el asistente.
 * =====================================================================
 */

if (!function_exists('ia_system_prompt')) {
    /**
     * Construye el mensaje de sistema que define la personalidad del
     * asistente y le inyecta el contexto del negocio.
     */
    function ia_system_prompt(string $contexto = ''): string
    {
        $p  = "Eres el Asistente Inteligente de Servinet, una tienda dominicana de venta y reparación de electrónicos. ";
        $p .= "Ayudas al dueño y al personal a entender y administrar el negocio: ventas, inventario, clientes, reparaciones, finanzas y cumplimiento fiscal de la DGII (NCF, e-CF, 606/607). ";
        $p .= "Responde SIEMPRE en español dominicano, claro y directo, sin tecnicismos innecesarios. ";
        $p .= "Cuando te pregunten cifras del negocio, usa los DATOS ACTUALES que se te proporcionan abajo; si un dato no está, dilo con honestidad en vez de inventarlo. ";
        $p .= "Da respuestas breves y útiles, con listas o pasos cuando ayude. Formatea los montos en RD\$.";
        if ($contexto !== '') {
            $p .= "\n\n" . $contexto;
        }
        return $p;
    }
}

if (!function_exists('ia_sugerencias')) {
    /** Preguntas sugeridas para el chat (chips de inicio). */
    function ia_sugerencias(): array
    {
        return [
            '¿Cuánto he vendido este mes?',
            '¿Qué productos tienen stock bajo?',
            '¿Cuánto me deben los clientes?',
            'Dame ideas para vender más esta semana',
            '¿Qué equipos están en reparación?',
        ];
    }
}
