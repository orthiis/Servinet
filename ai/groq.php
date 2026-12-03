<?php
/**
 * =====================================================================
 *  SERVINET · ai/groq.php
 *  Clase GroqAI — envoltorio de la API de GroqCloud (groq.com).
 * ---------------------------------------------------------------------
 *  IMPORTANTE: es Groq con Q (compatible con OpenAI), NO el Grok de xAI.
 *  La llave NUNCA va en el código: se lee de GROQ_API_KEY (.env).
 *
 *  Uso:
 *      require_once __DIR__ . '/ai/groq.php';
 *      $ia = new GroqAI();
 *      $respuesta = $ia->chat([
 *          ['role'=>'system','content'=>'Eres el asistente de Servinet.'],
 *          ['role'=>'user','content'=>'¿Cuánto vendí hoy?'],
 *      ]);
 * =====================================================================
 */

if (!defined('GROQ_BASE_URL')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

class GroqAI
{
    private string $apiKey;
    private string $baseUrl;
    private string $modelo;

    public function __construct(?string $apiKey = null, ?string $modelo = null)
    {
        // Preferir lo guardado en la tabla configuracion; si no, el .env
        $this->apiKey  = $apiKey  ?? (function_exists('config') ? (string) config('ia_api_key', GROQ_API_KEY) : GROQ_API_KEY);
        if ($this->apiKey === '') $this->apiKey = (string) GROQ_API_KEY;
        $this->modelo  = $modelo  ?? (function_exists('config') ? (string) config('ia_modelo', GROQ_MODEL) : GROQ_MODEL);
        $this->baseUrl = function_exists('config') ? (string) config('ia_base_url', GROQ_BASE_URL) : GROQ_BASE_URL;
        if ($this->baseUrl === '') $this->baseUrl = GROQ_BASE_URL;
    }

    /** ¿Está configurada la llave? */
    public function configurada(): bool
    {
        return trim($this->apiKey) !== '';
    }

    /**
     * Envía una conversación a Groq y devuelve el texto de la respuesta.
     * @param array $mensajes Lista de { role, content }
     * @param array $opciones temperature, max_tokens, etc.
     * @return string Respuesta del modelo
     * @throws RuntimeException si la API falla o no hay llave
     */
    public function chat(array $mensajes, array $opciones = []): string
    {
        if (!$this->configurada()) {
            throw new RuntimeException('La inteligencia artificial no está configurada. Agrega tu GROQ_API_KEY en Configuración → IA o en el archivo .env.');
        }

        $payload = array_merge([
            'model'       => $this->modelo,
            'messages'    => $mensajes,
            'temperature' => 0.4,
            'max_tokens'  => 1024,
        ], $opciones);

        $url = rtrim($this->baseUrl, '/') . '/chat/completions';

        if (!function_exists('curl_init')) {
            throw new RuntimeException('La extensión cURL de PHP no está disponible en el servidor.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT        => 45,
            CURLOPT_CONNECTTIMEOUT => 12,
        ]);

        $resp = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($resp === false) {
            throw new RuntimeException('No se pudo conectar con GroqCloud: ' . $err);
        }
        $data = json_decode($resp, true);
        if ($http >= 400) {
            $msg = $data['error']['message'] ?? ('Error HTTP ' . $http . ' de GroqCloud');
            throw new RuntimeException($msg);
        }
        $texto = $data['choices'][0]['message']['content'] ?? '';
        if ($texto === '') {
            throw new RuntimeException('GroqCloud no devolvió una respuesta.');
        }
        return trim($texto);
    }

    /** Modelo en uso (para mostrarlo en la interfaz). */
    public function modelo(): string { return $this->modelo; }
}
