<?php
/**
 * =====================================================================
 *  SERVINET · ajax/ncf.php
 *  Asignación de Números de Comprobante Fiscal (NCF) de la DGII.
 * ---------------------------------------------------------------------
 *  - ncf_consumir($prefijo): toma el PRÓXIMO NCF de una secuencia y lo
 *    consume (incrementa el contador). Debe llamarse DENTRO de una
 *    transacción (la del POS) para que sea atómico y no se repita.
 *  - Endpoint JSON ?accion=proximo&tipo=B02 -> consulta sin consumir.
 *
 *  Tipos estándar dominicanos:
 *    B01 Crédito Fiscal · B02 Consumo · B14 Régimen Especial
 *    B15 Gubernamental   · B16 Exportaciones
 *  Librería: definir SVN_NCF_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/** Mapa tipo de comprobante -> prefijo NCF. */
if (!function_exists('ncf_prefijo_de_tipo')) {
    function ncf_prefijo_de_tipo(string $tipo): string
    {
        $t = mb_strtolower(trim($tipo));
        $map = [
            'crédito fiscal' => 'B01', 'credito fiscal' => 'B01', 'b01' => 'B01',
            'consumo'        => 'B02', 'b02' => 'B02',
            'régimen especial' => 'B14', 'regimen especial' => 'B14', 'b14' => 'B14',
            'gubernamental'  => 'B15', 'b15' => 'B15',
            'exportaciones'  => 'B16', 'exportacion' => 'B16', 'b16' => 'B16',
        ];
        return $map[$t] ?? 'B02';
    }
}

/** Nombre legible del tipo a partir del prefijo. */
if (!function_exists('ncf_nombre_tipo')) {
    function ncf_nombre_tipo(string $prefijo): string
    {
        $map = ['B01'=>'Crédito Fiscal','B02'=>'Consumo','B14'=>'Régimen Especial','B15'=>'Gubernamental','B16'=>'Exportaciones'];
        return $map[strtoupper($prefijo)] ?? 'Consumo';
    }
}

/**
 * Consume el próximo NCF de la secuencia indicada por prefijo.
 * DEBE ejecutarse dentro de una transacción ya abierta ($pdo).
 * @return array ['ncf','prefijo','tipo','id'] o lanza excepción si no hay.
 */
if (!function_exists('ncf_consumir')) {
    function ncf_consumir(PDO $pdo, string $prefijo): array
    {
        $prefijo = strtoupper(trim($prefijo));
        $st = $pdo->prepare(
            "SELECT id, prefijo, proximo, hasta, vencimiento, estatus
               FROM ncf_secuencias
              WHERE prefijo = ? AND estatus IN ('activa','por_agotar')
              LIMIT 1 FOR UPDATE"
        );
        $st->execute([$prefijo]);
        $seq = $st->fetch();
        if (!$seq) {
            throw new RuntimeException("No hay una secuencia NCF activa para el tipo $prefijo (" . ncf_nombre_tipo($prefijo) . "). Agrega una en Facturación.");
        }
        $proximo = (int) $seq['proximo'];
        $hasta   = (int) $seq['hasta'];
        if ($proximo > $hasta) {
            $pdo->prepare("UPDATE ncf_secuencias SET estatus='vencida' WHERE id=?")->execute([$seq['id']]);
            throw new RuntimeException("La secuencia NCF $prefijo se agotó. Registra un nuevo rango en Facturación.");
        }
        if (!empty($seq['vencimiento']) && $seq['vencimiento'] < date('Y-m-d')) {
            throw new RuntimeException("La secuencia NCF $prefijo está vencida (venció el " . fecha($seq['vencimiento']) . ").");
        }

        $ncf = formatear_ncf($seq['prefijo'], $proximo);

        // Incrementar y, si toca el límite, marcar por agotar / inactiva
        $nuevoProximo = $proximo + 1;
        $nuevoEstatus = $seq['estatus'];
        $restantes = $hasta - $proximo;
        if ($nuevoProximo > $hasta)      $nuevoEstatus = 'inactiva';
        elseif ($restantes <= 10)        $nuevoEstatus = 'por_agotar';

        $pdo->prepare("UPDATE ncf_secuencias SET proximo = ?, estatus = ? WHERE id = ?")
            ->execute([$nuevoProximo, $nuevoEstatus, $seq['id']]);

        return ['ncf' => $ncf, 'prefijo' => $seq['prefijo'], 'tipo' => ncf_nombre_tipo($seq['prefijo']), 'id' => (int) $seq['id']];
    }
}

/** Vista de todas las secuencias con sus números calculados. */
if (!function_exists('ncf_secuencias')) {
    function ncf_secuencias(): array
    {
        $filas = db_todo("SELECT * FROM ncf_secuencias ORDER BY prefijo");
        foreach ($filas as &$f) {
            $f['proximo_ncf'] = formatear_ncf($f['prefijo'], $f['proximo']);
            $f['usados']      = max(0, (int) $f['proximo'] - (int) $f['desde']);
            $f['disponibles'] = max(0, (int) $f['hasta'] - (int) $f['proximo'] + 1);
            $f['total']       = (int) $f['hasta'] - (int) $f['desde'] + 1;
        }
        return $filas;
    }
}

/* =====================================================================
 *  Endpoint JSON (consulta del próximo NCF SIN consumirlo)
 * ===================================================================== */
if (!defined('SVN_NCF_INCLUDE')) {
    ob_start();
    requerir_login();

    $accion = post('accion', get('accion', 'proximo'));

    if ($accion === 'proximo') {
        requerir_permiso('pos', 'ver');
        $tipo    = post('tipo', get('tipo', 'Consumo'));
        $prefijo = ncf_prefijo_de_tipo($tipo);
        $info    = proximo_ncf($prefijo); // función de includes/functions.php (solo lectura)
        if (!$info) {
            json_error("No hay secuencia NCF activa para " . ncf_nombre_tipo($prefijo) . '.', 409);
        }
        json_ok([
            'prefijo'   => $prefijo,
            'tipo'      => ncf_nombre_tipo($prefijo),
            'ncf'       => $info['ncf'],
            'restantes' => $info['restantes'],
        ], 'Próximo NCF');
    }

    if ($accion === 'secuencias') {
        requerir_permiso('facturacion', 'ver');
        json_ok(['secuencias' => ncf_secuencias()], 'Secuencias NCF');
    }

    json_error('Acción no reconocida.', 400);
}
