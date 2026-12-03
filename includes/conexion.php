<?php
// Carga la configuración y abre la conexión a la base de datos.
// Las variables de entorno SCOUTFIT_* tienen prioridad sobre includes/config.php.

function configuracion() {
    static $config = null;
    if ($config !== null) return $config;

    $archivo = __DIR__ . "/config.php";
    $config = file_exists($archivo) ? require $archivo : [];

    $env = [
        "db_host" => "SCOUTFIT_DB_HOST",
        "db_user" => "SCOUTFIT_DB_USER",
        "db_pass" => "SCOUTFIT_DB_PASS",
        "db_name" => "SCOUTFIT_DB_NAME",
        "api_football_key" => "SCOUTFIT_API_FOOTBALL_KEY",
        "entorno" => "SCOUTFIT_ENTORNO",
        "https"   => "SCOUTFIT_HTTPS",
    ];
    foreach ($env as $clave => $variable) {
        $valor = getenv($variable);
        if ($valor !== false) {
            $config[$clave] = ($clave === "https") ? filter_var($valor, FILTER_VALIDATE_BOOLEAN) : $valor;
        }
    }

    $config += [
        "db_host" => "localhost",
        "db_user" => "root",
        "db_pass" => "",
        "db_name" => "scouting_db",
        "api_football_key"  => "",
        "api_football_host" => "v3.football.api-sports.io",
        "entorno" => "produccion",
        "https"   => false,
    ];
    return $config;
}

$cfg = configuracion();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conexion = new mysqli($cfg["db_host"], $cfg["db_user"], $cfg["db_pass"], $cfg["db_name"]);
    $conexion->set_charset("utf8mb4");
} catch (mysqli_sql_exception $ex) {
    error_log("ScoutFit - error de conexión: " . $ex->getMessage());
    http_response_code(500);
    die($cfg["entorno"] === "produccion"
        ? "El servicio no está disponible en este momento. Inténtalo más tarde."
        : "Error de conexión: " . htmlspecialchars($ex->getMessage()));
}
