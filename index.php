<?php
require "includes/sesion.php";
requerirLogin();

$cuenta = cuentaActual();

$stmt = $conexion->prepare(
    "SELECT (SELECT COUNT(*) FROM equipos   WHERE id_cuenta = ?) AS equipos,
            (SELECT COUNT(*) FROM jugadores WHERE id_cuenta = ?) AS jugadores"
);
$stmt->bind_param("ii", $cuenta, $cuenta);
$stmt->execute();
$totales = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ScoutFit ⚽ - Inicio</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>

    <h1>ScoutFit ⚽</h1>
    <p>Antes de fichar a un jugador, ScoutFit te dice en un % si encaja con el estilo de juego del club,
    su presupuesto y sus valores, y te explica por qué.</p>

    <p><strong><?= (int) $totales["equipos"] ?></strong> clubes ·
       <strong><?= (int) $totales["jugadores"] ?></strong> jugadores en la base de datos de <?= e($_SESSION["cuenta_nombre"]) ?></p>

    <ul class="tarjetas">
        <li><a href="equipos.php">Explorar equipos</a></li>
        <li><a href="jugadores.php">Explorar jugadores</a></li>
        <li><a href="compatibilidad.php">Calcular compatibilidad</a></li>
        <li><a href="top.php">Mejores fichajes</a></li>
    </ul>
</body>
</html>
