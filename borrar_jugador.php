<?php
require_once "includes/sesion.php";
requerirAdmin();            // solo el admin puede borrar
require "includes/conexion.php";

// Solo aceptamos POST (un enlace no puede borrar)
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: jugadores.php");
    exit;
}
comprobarCsrf();            // el formulario trae el token bueno

$id = (int) ($_POST["id"] ?? 0);

$stmt = $conexion->prepare("DELETE FROM jugadores WHERE id_jugador = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$volver = $_POST["volver"] ?? "";
if (strpos($volver, "equipo_editar.php?id=") !== 0) {
    $volver = "jugadores.php";
}
header("Location: $volver");
exit;