<?php
require_once "includes/sesion.php";
requerirLogin();   // sin login no sabemos de qué club eres -> al login

$conexion = new mysqli("localhost", "root", "", $_SESSION["bd"]);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
$conexion->set_charset("utf8mb4");