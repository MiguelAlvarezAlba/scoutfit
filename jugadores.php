<?php
require "includes/sesion.php";
requerirLogin();

$cuenta    = cuentaActual();
$buscarRaw = (string) ($_GET["buscar"] ?? "");
$busqueda  = "%" . $buscarRaw . "%";

$stmt = $conexion->prepare(
    "SELECT j.*, TIMESTAMPDIFF(YEAR, j.fecha_nac, CURDATE()) AS edad,
            IFNULL(e.nombre, 'Agente libre') AS equipo
     FROM jugadores j
     LEFT JOIN equipos e ON j.id_equipo = e.id_equipo AND e.id_cuenta = j.id_cuenta
     WHERE j.id_cuenta = ? AND j.nombre LIKE ?
     ORDER BY j.nombre"
);
$stmt->bind_param("is", $cuenta, $busqueda);
$stmt->execute();
$resultado = $stmt->get_result();

function iniciales($nombre) {
    $partes = explode(" ", trim($nombre));
    return mb_substr($partes[0], 0, 1) . (count($partes) > 1 ? mb_substr(end($partes), 0, 1) : "");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jugadores - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Jugadores</h1>
    <p class="acciones-ficha">
        <a href="jugador_editar.php">➕ Añadir jugador</a>
        <?php if (esAdmin()): ?><a href="importar.php">⬇️ Importar plantilla</a><?php endif; ?>
    </p>

    <form method="get" class="filtros">
        <input type="text" name="buscar" placeholder="Buscar jugador..." value="<?= e($buscarRaw) ?>">
        <button type="submit">Buscar</button>
    </form>

    <div class="tabla-scroll">
    <table>
        <tr><th>Nombre</th><th>Edad</th><th>Posición</th><th>Equipo</th><th>Valor de mercado</th></tr>
        <?php while ($jugador = $resultado->fetch_assoc()): ?>
        <tr>
            <td>
                <span class="avatar"><?= e(iniciales($jugador["nombre"])) ?></span>
                <a href="jugador.php?id=<?= (int) $jugador["id_jugador"] ?>"><?= e($jugador["nombre"]) ?></a>
            </td>
            <td><?= (int) $jugador["edad"] ?></td>
            <td><?= e($jugador["posicion"]) ?></td>
            <td><?= e($jugador["equipo"]) ?></td>
            <td><?= number_format($jugador["valor_mercado"], 0, ',', '.') ?> €</td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</body>
</html>
