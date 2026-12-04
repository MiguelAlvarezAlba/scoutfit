<?php
require_once "includes/sesion.php";
requerirAdmin();               // borrar es destructivo -> solo logueado
require "includes/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: equipos.php");
    exit;
}
$id = (int) ($_POST["id"] ?? 0);

$stmt = $conexion->prepare("SELECT COUNT(*) AS num FROM jugadores WHERE id_equipo = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$num = $stmt->get_result()->fetch_assoc()["num"];

if ($num > 0) {
    header("Location: equipo.php?id=$id&error=jugadores");
    exit;
}
$stmt = $conexion->prepare("DELETE FROM equipos WHERE id_equipo = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: equipos.php");   // vuelve al listado
exit;