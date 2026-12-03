<?php
require "includes/sesion.php";
requerirAdmin();               // borrar es destructivo -> solo el admin del club

// Solo por POST y con token CSRF: un simple enlace (GET) ya no puede borrar nada
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    die("Método no permitido");
}
comprobarCsrf();

$id     = (int) ($_POST["id"] ?? 0);
$cuenta = cuentaActual();

// "AND id_cuenta = ?" -> solo puedes borrar equipos de TU club
$stmt = $conexion->prepare("DELETE FROM equipos WHERE id_equipo = ? AND id_cuenta = ?");
$stmt->bind_param("ii", $id, $cuenta);
$stmt->execute();

header("Location: equipos.php");
exit;
