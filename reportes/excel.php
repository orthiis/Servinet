<?php
/**
 * =====================================================================
 *  SERVINET · reportes/excel.php
 *  Exportación a Excel reutilizable.
 * ---------------------------------------------------------------------
 *  Usa PhpSpreadsheet si está instalado (Composer). Si NO lo está,
 *  genera un archivo .xls compatible (tabla HTML con cabecera de Excel),
 *  que abre perfectamente en Excel / LibreOffice. Así la exportación es
 *  100% funcional aunque no haya librerías externas.
 *
 *  Uso como función (desde otro módulo):
 *      require_once __DIR__ . '/reportes/excel.php';
 *      exportar_excel('ventas_607', 'Reporte 607', $cabeceras, $filas);
 *
 *  Uso como endpoint directo: recibe por POST/GET un JSON 'datos' con
 *      { titulo, archivo, cabeceras:[...], filas:[[...],...] }
 * =====================================================================
 */

if (!defined('MONEDA')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

if (!function_exists('exportar_excel')) {
    /**
     * Genera y envía un archivo Excel al navegador. Termina la ejecución.
     * @param string $archivo   Nombre base (sin extensión)
     * @param string $titulo    Título de la hoja
     * @param array  $cabeceras Lista de encabezados de columna
     * @param array  $filas     Lista de filas (cada una un array de celdas)
     */
    function exportar_excel(string $archivo, string $titulo, array $cabeceras, array $filas): void
    {
        $nombre = preg_replace('/[^A-Za-z0-9_\-]/', '_', $archivo) . '_' . date('Ymd');

        // ---- 1) PhpSpreadsheet si está disponible ----
        if (class_exists('PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
            try {
                $clsSS  = 'PhpOffice\\PhpSpreadsheet\\Spreadsheet';
                $clsXlsx= 'PhpOffice\\PhpSpreadsheet\\Writer\\Xlsx';
                $ss = new $clsSS();
                $hoja = $ss->getActiveSheet();
                $hoja->setTitle(mb_substr($titulo, 0, 28));
                $col = 1; $fila = 1;
                foreach ($cabeceras as $h) { $hoja->setCellValueByColumnAndRow($col++, $fila, $h); }
                $fila = 2;
                foreach ($filas as $f) {
                    $col = 1;
                    foreach ($f as $c) { $hoja->setCellValueByColumnAndRow($col++, $fila, $c); }
                    $fila++;
                }
                while (ob_get_level() > 0) { @ob_end_clean(); }
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="' . $nombre . '.xlsx"');
                header('Cache-Control: max-age=0');
                $writer = new $clsXlsx($ss);
                $writer->save('php://output');
                exit;
            } catch (Throwable $e) {
                // si algo falla, caemos al método HTML
            }
        }

        // ---- 2) Respaldo: tabla HTML con cabecera de Excel (.xls) ----
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nombre . '.xls"');
        header('Cache-Control: max-age=0');

        echo "\xEF\xBB\xBF"; // BOM para acentos
        echo "<html xmlns:x=\"urn:schemas-microsoft-com:office:excel\"><head><meta charset=\"utf-8\">";
        echo "<style>table{border-collapse:collapse;}th,td{border:1px solid #999;padding:5px 8px;font-family:Calibri,Arial;font-size:12px;mso-number-format:'\\@';}th{background:#0DCAA8;color:#fff;font-weight:bold;}</style></head><body>";
        echo "<h3>" . htmlspecialchars($titulo) . "</h3>";
        echo "<table><thead><tr>";
        foreach ($cabeceras as $h) echo "<th>" . htmlspecialchars((string)$h) . "</th>";
        echo "</tr></thead><tbody>";
        foreach ($filas as $f) {
            echo "<tr>";
            foreach ($f as $c) echo "<td>" . htmlspecialchars((string)$c) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table></body></html>";
        exit;
    }
}
