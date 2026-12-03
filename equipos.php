<?php
require "includes/sesion.php";
require_once "includes/catalogos.php";
requerirLogin();

$cuenta    = cuentaActual();
$buscarRaw = (string) ($_GET["buscar"] ?? "");
$buscar    = "%" . $buscarRaw . "%";
$division  = enLista($_GET["division"] ?? "", DIVISIONES, "");

// El ORDER BY no admite ? (prepared statement), así que usamos LISTA BLANCA
$columnasValidas = ["nombre", "division", "objetivo", "politica_edad", "estilo_juego"];
$orden = enLista($_GET["orden"] ?? "", $columnasValidas, "nombre");
$dir   = (($_GET["dir"] ?? "asc") === "desc") ? "desc" : "asc";

$stmt = $conexion->prepare(
    "SELECT * FROM equipos
     WHERE id_cuenta = ? AND nombre LIKE ? AND (division = ? OR ? = '')
     ORDER BY $orden $dir"
);
$stmt->bind_param("isss", $cuenta, $buscar, $division, $division);
$stmt->execute();
$resultado = $stmt->get_result();

// Pinta una cabecera con enlace para ordenar (conservando los filtros)
function cabecera($col, $texto) {
    global $orden, $dir, $buscarRaw, $division;
    $nuevaDir = ($orden === $col && $dir === "asc") ? "desc" : "asc";
    $flecha   = $orden === $col ? ($dir === "asc" ? " ▲" : " ▼") : "";
    $params = http_build_query([
        "buscar"   => $buscarRaw,
        "division" => $division,
        "orden"    => $col,
        "dir"      => $nuevaDir,
    ]);
    echo "<th><a href='equipos.php?" . e($params) . "'>" . e($texto) . $flecha . "</a></th>";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Equipos - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Equipos</h1>
    <p class="acciones-ficha">
        <a href="equipo_editar.php">➕ Añadir equipo</a>
        <?php if (esAdmin()): ?><a href="importar_equipos.php">⬇️ Importar liga</a><?php endif; ?>
    </p>

    <form method="get" class="filtros">
        <input type="text" name="buscar" placeholder="Buscar equipo..." value="<?= e($buscarRaw) ?>">
        <select name="division">
            <option value="">Todas las divisiones</option>
            <?php foreach (DIVISIONES as $d): ?>
            <option value="<?= e($d) ?>" <?= $division === $d ? "selected" : "" ?>><?= e($d) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Buscar</button>
    </form>

    <div class="tabla-scroll">
    <table>
        <tr>
            <?php
            cabecera("nombre", "Nombre");
            cabecera("division", "División");
            cabecera("objetivo", "Objetivo");
            cabecera("politica_edad", "Política de edad");
            cabecera("estilo_juego", "Estilo de juego");
            ?>
        </tr>
        <?php while ($equipo = $resultado->fetch_assoc()): ?>
        <tr>
            <td><a href="equipo.php?id=<?= (int) $equipo["id_equipo"] ?>"><?= e($equipo["nombre"]) ?></a></td>
            <td><?= e($equipo["division"]) ?></td>
            <td><?= e($equipo["objetivo"]) ?></td>
            <td><?= e($equipo["politica_edad"]) ?></td>
            <td><?= e($equipo["estilo_juego"]) ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</body>
</html>
