<?php
require "includes/sesion.php";
require "includes/motor.php";       // el motor vive AQUÍ y solo aquí (DRY)
require "includes/consultas.php";
requerirLogin();

$cuenta = cuentaActual();
$listaJugadores = listaSimple($conexion, "jugadores", $cuenta);
$listaEquipos   = listaSimple($conexion, "equipos", $cuenta);

$idJ = idDeGet("jugador");
$idE = idDeGet("equipo");

$resultado = null;
$vetado = false;

if ($idJ && $idE) {
    $jugador = cargarJugador($conexion, $idJ, $cuenta);
    $equipo  = cargarClub($conexion, $idE, $cuenta);

    if ($jugador && $equipo) {
        $r = calcularFit($jugador, $equipo);
        $notas     = $r["notas"];
        $resultado = $r["fit"];
        $vetado    = $r["vetado"];

        if ($resultado >= 75)      $veredicto = "Fichaje muy recomendado";
        elseif ($resultado >= 50)  $veredicto = "Fichaje viable, con matices";
        elseif ($resultado >= 30)  $veredicto = "Poco recomendable";
        else                       $veredicto = "Descartado";
        if ($vetado)               $veredicto = "Descartado";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Compatibilidad - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Motor de compatibilidad</h1>

    <form method="get" class="filtros">
        <select name="jugador" required>
            <option value="">-- Elige jugador --</option>
            <?php foreach ($listaJugadores as $j): ?>
            <option value="<?= (int) $j["id"] ?>" <?= $idJ == $j["id"] ? "selected" : "" ?>><?= e($j["nombre"]) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="equipo" required>
            <option value="">-- Elige club --</option>
            <?php foreach ($listaEquipos as $eq): ?>
            <option value="<?= (int) $eq["id"] ?>" <?= $idE == $eq["id"] ? "selected" : "" ?>><?= e($eq["nombre"]) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Calcular encaje</button>
    </form>

    <?php if ($resultado !== null): ?>
        <h2><?= e($jugador["nombre"]) ?> → <?= e($equipo["nombre"]) ?></h2>
        <p class="fit-grande"><strong><?= (int) $resultado ?>%</strong></p>
        <p><strong><?= e($veredicto) ?></strong></p>

        <?php if ($vetado): ?>
            <p>⚠️ Operación inviable económicamente</p>
        <?php endif; ?>

        <div class="desglose">
            <table>
                <tr><th>Dimensión</th><th>Nota</th></tr>
                <?php foreach ($notas as $nombre => $n): ?>
                <tr>
                    <td><?= e($nombre) ?></td>
                    <td><?= round($n["nota"]) ?> / 100</td>
                </tr>
                <?php endforeach; ?>
            </table>

            <div class="grafico">
                <canvas id="desglose"></canvas>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
        const notas = <?= json_encode(array_map(fn($n) => round($n["nota"]), array_values($notas))) ?>;
        const dimensiones = <?= json_encode(array_keys($notas), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        const colores = notas.map(n => n >= 70 ? "#2dd486" : (n >= 40 ? "#f0c040" : "#e05252"));

        new Chart(document.getElementById("desglose"), {
            type: "bar",
            data: {
                labels: dimensiones,
                datasets: [{ data: notas, backgroundColor: colores, borderRadius: 8, barThickness: 38 }]
            },
            options: {
                maintainAspectRatio: false,
                indexAxis: "y",
                scales: {
                    x: { min: 0, max: 100, grid: { color: "#2a3247" }, ticks: { color: "#e8e8e8" } },
                    y: { grid: { display: false }, ticks: { color: "#e8e8e8", font: { size: 14, weight: "bold" } } }
                },
                plugins: { legend: { display: false } }
            }
        });
        </script>
    <?php endif; ?>
</body>
</html>
