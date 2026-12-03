<?php
require "includes/sesion.php";
require "includes/motor.php";
require "includes/consultas.php";
requerirLogin();

$cuenta = cuentaActual();
$listaEquipos = listaSimple($conexion, "equipos", $cuenta);

$ranking = [];
$equipo = null;
$idE = idDeGet("equipo");

if ($idE) {
    // 1. El club elegido (solo si es de mi cuenta)
    $equipo = cargarClub($conexion, $idE, $cuenta);
}

if ($equipo) {
    // 2. Todos los jugadores de MI cuenta (menos los que ya están en ese club)
    $stmt = $conexion->prepare(
        "SELECT j.*, TIMESTAMPDIFF(YEAR, j.fecha_nac, CURDATE()) AS edad,
                IFNULL(e.nombre, 'Agente libre') AS equipo_actual
         FROM jugadores j
         LEFT JOIN equipos e ON j.id_equipo = e.id_equipo AND e.id_cuenta = j.id_cuenta
         WHERE j.id_cuenta = ? AND (j.id_equipo IS NULL OR j.id_equipo <> ?)"
    );
    $stmt->bind_param("ii", $cuenta, $idE);
    $stmt->execute();
    $jugadores = $stmt->get_result();

    // 3. Pasar cada jugador por el motor
    while ($j = $jugadores->fetch_assoc()) {
        $j["fit"] = calcularFit($j, $equipo)["fit"];
        $ranking[] = $j;
    }

    // 4. Ordenar de mayor a menor fit
    usort($ranking, fn($a, $b) => $b["fit"] <=> $a["fit"]);

    // 5. Paginación
    $porPagina = 10;
    $totalPaginas = max(1, (int) ceil(count($ranking) / $porPagina));
    $paginaActual = max(1, min($totalPaginas, idDeGet("pagina") ?: 1));
    $inicio = ($paginaActual - 1) * $porPagina;
    $rankingPagina = array_slice($ranking, $inicio, $porPagina);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mejores fichajes - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Mejores fichajes para un club</h1>

    <form method="get" class="filtros">
        <select name="equipo" required>
            <option value="">-- Elige club --</option>
            <?php foreach ($listaEquipos as $eq): ?>
            <option value="<?= (int) $eq["id"] ?>" <?= $idE == $eq["id"] ? "selected" : "" ?>><?= e($eq["nombre"]) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Buscar fichajes</button>
    </form>

    <?php if ($equipo): ?>
        <h2>Jugadores que mejor encajan en <?= e($equipo["nombre"]) ?></h2>
        <div class="tabla-scroll">
        <table>
            <tr><th>#</th><th>Jugador</th><th>Pos.</th><th>Club actual</th><th>Valor</th><th>Fit</th></tr>
            <?php $pos = $inicio + 1; foreach ($rankingPagina as $j): ?>
            <?php
                $partes = explode(" ", trim($j["nombre"]));
                $ini = mb_substr($partes[0], 0, 1) . (count($partes) > 1 ? mb_substr(end($partes), 0, 1) : "");
                $clase = $j["fit"] >= 70 ? "fit-alto" : ($j["fit"] >= 40 ? "fit-medio" : "fit-bajo");
            ?>
            <tr>
                <td><?= $pos++ ?></td>
                <td>
                    <span class="avatar"><?= e($ini) ?></span>
                    <a href="compatibilidad.php?jugador=<?= (int) $j["id_jugador"] ?>&amp;equipo=<?= (int) $equipo["id_equipo"] ?>"><?= e($j["nombre"]) ?></a>
                </td>
                <td><?= e($j["posicion"]) ?></td>
                <td><?= e($j["equipo_actual"]) ?></td>
                <td><?= number_format($j["valor_mercado"], 0, ',', '.') ?> €</td>
                <td><strong class="<?= $clase ?>"><?= (int) $j["fit"] ?>%</strong></td>
            </tr>
            <?php endforeach; ?>
        </table>
        </div>

        <div class="paginacion">
            <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
                <?php if ($p == $paginaActual): ?>
                    <span class="pagina-actual"><?= $p ?></span>
                <?php else: ?>
                    <a href="top.php?equipo=<?= (int) $equipo["id_equipo"] ?>&amp;pagina=<?= $p ?>"><?= $p ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
    <?php elseif ($idE): ?>
        <p class="aviso">Club no encontrado.</p>
    <?php endif; ?>
</body>
</html>
