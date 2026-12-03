<?php
/**
 * =====================================================================
 *  SERVINET · reportes/pdf.php
 *  Exportación a PDF reutilizable.
 * ---------------------------------------------------------------------
 *  Usa Dompdf si está instalado (Composer). Si NO lo está, envía el
 *  mismo HTML con estilos de impresión y un auto-print, de modo que el
 *  usuario pueda "Guardar como PDF" desde el diálogo de impresión. Así
 *  la exportación funciona siempre, con o sin librerías externas.
 *
 *  Uso como función:
 *      require_once __DIR__ . '/reportes/pdf.php';
 *      exportar_pdf('reporte_606', '<h1>...</h1>...');
 * =====================================================================
 */

if (!defined('MONEDA')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

if (!function_exists('exportar_pdf')) {
    /**
     * Genera y envía un PDF (o HTML imprimible) al navegador. Corta la
     * ejecución.
     * @param string $archivo Nombre base (sin extensión)
     * @param string $html    Contenido HTML del documento (sin <html>)
     * @param string $titulo  Título del documento
     */
    function exportar_pdf(string $archivo, string $html, string $titulo = 'Reporte'): void
    {
        $nombre = preg_replace('/[^A-Za-z0-9_\-]/', '_', $archivo) . '_' . date('Ymd');

        $doc = '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>' . htmlspecialchars($titulo) . '</title>'
             . '<style>body{font-family:Arial,Helvetica,sans-serif;color:#1F2937;font-size:12px;margin:24px;}'
             . 'h1{color:#0DCAA8;font-size:20px;margin:0 0 4px;} h2{font-size:15px;margin:0;}'
             . 'table{width:100%;border-collapse:collapse;margin-top:12px;} th,td{border:1px solid #ddd;padding:6px 8px;font-size:11px;text-align:left;} th{background:#F4F6FA;}'
             . '.tot{font-weight:bold;} .right{text-align:right;} @media print{.noprint{display:none;}}</style></head><body>'
             . $html . '</body></html>';

        // ---- 1) Dompdf si está disponible ----
        if (class_exists('Dompdf\\Dompdf')) {
            try {
                $cls = 'Dompdf\\Dompdf';
                $dompdf = new $cls();
                $dompdf->loadHtml($doc);
                $dompdf->setPaper('letter', 'portrait');
                $dompdf->render();
                while (ob_get_level() > 0) { @ob_end_clean(); }
                $dompdf->stream($nombre . '.pdf', ['Attachment' => true]);
                exit;
            } catch (Throwable $e) {
                // caemos al HTML imprimible
            }
        }

        // ---- 2) Respaldo: HTML imprimible (Guardar como PDF) ----
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: text/html; charset=utf-8');
        $auto = '<div class="noprint" style="position:fixed;top:10px;right:10px;">'
              . '<button onclick="window.print()" style="background:#0DCAA8;color:#fff;border:none;padding:9px 16px;border-radius:8px;font-weight:700;cursor:pointer;">Imprimir / Guardar PDF</button></div>'
              . '<script>window.onload=function(){setTimeout(function(){window.print();},300);}</script>';
        // Insertar el botón+auto-print justo después de <body>
        echo str_replace('<body>', '<body>' . $auto, $doc);
        exit;
    }
}
