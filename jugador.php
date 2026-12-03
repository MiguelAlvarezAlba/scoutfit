<?php
require "includes/sesion.php";
requerirLogin();

$id     = idDeGet();
$cuenta = cuentaActual();

$stmt = $conexion->prepare(
    "SELECT j.*,
            TIMESTAMPDIFF(YEAR, j.fecha_nac, CURDATE()) AS edad,
            IFNULL(e.nombre, 'Agente libre') AS equipo
     FROM jugadores j
     LEFT JOIN equipos e ON j.id_equipo = e.id_equipo AND e.id_cuenta = j.id_cuenta
     WHERE j.id_jugador = ? AND j.id_cuenta = ?"
);
$stmt->bind_param("ii", $id, $cuenta);
$stmt->execute();
$jugador = $stmt->get_result()->fetch_assoc();
if (!$jugador) {
    http_response_code(404);
    die("Jugador no encontrado");
}

// Trayectoria (el jugador ya está comprobado que es de mi cuenta)
$stmt = $conexion->prepare("SELECT * FROM stats_jugador WHERE id_jugador = ? ORDER BY temporada DESC");
$stmt->bind_param("i", $id);
$stmt->execute();
$trayectoria = $stmt->get_result();

$partes = explode(" ", trim($jugador["nombre"]));
$iniciales = mb_substr($partes[0], 0, 1) . (count($partes) > 1 ? mb_substr(end($partes), 0, 1) : "");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($jugador["nombre"]) ?> - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>

    <div class="acciones-ficha">
        <a href="jugadores.php">← Volver al listado</a>
        <a href="jugador_editar.php?id=<?= (int) $jugador["id_jugador"] ?>">✏️ Editar jugador</a>
    </div>

    <div class="ficha-cabecera">
        <span class="avatar avatar-grande"><?= e($iniciales) ?></span>
        <div>
            <h1><?= e($jugador["nombre"]) ?></h1>
            <p class="subtitulo"><?= e($jugador["posicion"]) ?> · <?= e($jugador["equipo"]) ?></p>
        </div>
    </div>

    <div class="ficha-cuerpo">
        <div class="ficha-datos">
            <div class="dato"><span>Edad</span><strong><?= (int) $jugador["edad"] ?> años</strong></div>
            <div class="dato"><span>Nacionalidad</span><strong><?= e($jugador["nacionalidad"]) ?></strong></div>
            <div class="dato"><span>Altura</span><strong><?= (int) $jugador["altura"] ?> cm</strong></div>
            <div class="dato"><span>Pie bueno</span><strong><?= e($jugador["pie_bueno"]) ?></strong></div>
            <div class="dato"><span>Estilo</span><strong><?= e($jugador["estilo"]) ?></strong></div>
            <div class="dato"><span>Rol</span><strong><?= $jugador["rol"] ? e($jugador["rol"]) : "—" ?></strong></div>
            <div class="dato"><span>Posiciones secundarias</span><strong><?= $jugador["posiciones_sec"] ? e($jugador["posiciones_sec"]) : "—" ?></strong></div>
            <div class="dato"><span>Valor de mercado</span><strong><?= number_format($jugador["valor_mercado"], 0, ',', '.') ?> €</strong></div>
            <div class="dato"><span>Salario</span><strong><?= number_format($jugador["salario"], 0, ',', '.') ?> €</strong></div>
            <div class="dato"><span>Fin de contrato</span><strong><?= $jugador["fin_contrato"] ? e($jugador["fin_contrato"]) : "—" ?></strong></div>
        </div>

        <div class="ficha-radar">
            <canvas id="radar"></canvas>
        </div>
    </div>

    <div class="ficha-seccion">
        <h2>Trayectoria</h2>
        <?php if ($trayectoria->num_rows > 0): ?>
        <div class="tabla-scroll">
        <table>
            <tr><th>Temporada</th><th>Club</th><th>Partidos</th><th>Goles</th><th>Asist.</th><th>Nota</th></tr>
            <?php while ($t = $trayectoria->fetch_assoc()): ?>
            <tr>
                <td><?= e($t["temporada"]) ?></td>
                <td><?= e($t["club"]) ?></td>
                <td><?= (int) $t["partidos"] ?></td>
                <td><?= (int) $t["goles"] ?></td>
                <td><?= (int) $t["asistencias"] ?></td>
                <td><?= e($t["nota_media"]) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
        </div>
        <?php else: ?>
        <p class="sin-datos">Todavía no hay datos de trayectoria para este jugador.</p>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
    // json_encode: los datos llegan a JavaScript ya escapados (antes el nombre iba "a pelo" -> XSS)
    const datosJugador = <?= json_encode([
        "nombre" => $jugador["nombre"],
        "notas"  => [(int) $jugador["liderazgo"], (int) $jugador["disciplina"], (int) $jugador["compromiso"]],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    new Chart(document.getElementById("radar"), {
        type: "radar",
        data: {
            labels: ["Liderazgo", "Disciplina", "Compromiso"],
            datasets: [{
                label: datosJugador.nombre,
                data: datosJugador.notas,
                backgroundColor: "rgba(45, 212, 134, 0.3)",
                borderColor: "#2dd486",
                pointBackgroundColor: "#2dd486"
            }]
        },
        options: {
            scales: {
                r: {
                    min: 0, max: 10,
                    grid: { color: "#2a3247" },
                    angleLines: { color: "#2a3247" },
                    pointLabels: { color: "#e8e8e8", font: { size: 14 } },
                    ticks: { display: false }
                }
            },
            plugins: { legend: { labels: { color: "#e8e8e8" } } }
        }
    });
    </script>
</body>
</html>
