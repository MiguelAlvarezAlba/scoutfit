<?php
require_once __DIR__ . "/config.php";

$central = new mysqli(BD_HOST, BD_USUARIO, BD_CLAVE, "scoutfit_central");

if ($central->connect_error) {
    die("Error de conexión: " . $central->connect_error);
}
$central->set_charset("utf8mb4");