<?php
// Llamada a API-Football con la clave de la configuración.
// OJO (comercial): para vender ScoutFit hace falta un plan de API-Football que permita uso comercial.

function llamarApiFootball($ruta) {
    $cfg = configuracion();
    if (empty($cfg["api_football_key"])) {
        return [null, "Falta la clave de API-Football en la configuración."];
    }

    $ch = curl_init("https://" . $cfg["api_football_host"] . $ruta);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => ["x-apisports-key: " . $cfg["api_football_key"]],
    ]);
    $respuesta = curl_exec($ch);
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($respuesta === false || $codigo !== 200) {
        return [null, "No se pudo conectar con API-Football (código $codigo)."];
    }
    $datos = json_decode($respuesta, true);
    if (!empty($datos["errors"])) {
        return [null, "API-Football ha devuelto un error: " . implode(" ", (array) $datos["errors"])];
    }
    return [$datos, null];
}
