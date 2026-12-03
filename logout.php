<?php
require "includes/sesion.php";

// Cerrar sesión por POST con token: un enlace de otra web no puede echarte
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    comprobarCsrf();
    cerrarSesion();
}
header("Location: login.php");
exit;
