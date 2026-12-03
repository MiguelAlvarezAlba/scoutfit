<?php
require "includes/sesion.php";
requerirLogin();

$id     = idDeGet();
$cuenta = cuentaActual();

// Datos del club (solo si pertenece a mi cuenta)
$stmt = $conexion->prepare("SELECT * FROM equipos WHERE id_equipo = ? AND id_cuenta = ?");
$stmt->bind_param("ii", $id, $cuenta);
$stmt->execute();
$equipo = $stmt->get_result()->fetch_assoc();
if (!$equipo) {
    http_response_code(404);
    die("Equipo no encontrado");
}

// Estadísticas globales de la plantilla
$stmt = $conexion->prepare(
    "SELECT COUNT(*) AS num, IFNULL(SUM(valor_mercado), 0) AS total,
            AVG(TIMESTAMPDIFF(YEAR, fecha_nac, CURDATE())) AS edad_media
     FROM jugadores WHERE id_equipo = ? AND id_cuenta = ?"
);
$stmt->bind_param("ii", $id, $cuenta);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Plantilla
$stmt = $conexion->prepare(
    "SELECT id_jugador, nombre, posicion,
            TIMESTAMPDIFF(YEAR, fecha_nac, CURDATE()) AS edad, valor_mercado
     FROM jugadores WHERE id_equipo = ? AND id_cuenta = ? ORDER BY nombre"
);
$stmt->bind_param("ii", $id, $cuenta);
$stmt->execute();
$plantilla = $stmt->get_result();

// Análisis por posición
$stmt = $conexion->prepare(
    "SELECT posicion, COUNT(*) AS num, AVG(valor_mercado) AS valor_medio,
            AVG(TIMESTAMPDIFF(YEAR, fecha_nac, CURDATE())) AS edad_media
     FROM jugadores WHERE id_equipo = ? AND id_cuenta = ? GROUP BY posicion"
);
$stmt->bind_param("ii", $id, $cuenta);
$stmt->execute();
$porPosicion = $stmt->get_result();

$partes = explode(" ", $equipo["nombre"]);
$iniciales = mb_substr($partes[0], 0, 1) . (isset($partes[1]) ? mb_substr($partes[1], 0, 1) : "");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($equipo["nombre"]) ?> - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>

    <div class="acciones-ficha">
        <a href="equipos.php">← Volver al listado</a>
        <a href="equipo_editar.php?id=<?= (int) $equipo["id_equipo"] ?>">✏️ Editar</a>
        <?php if (esAdmin()): ?>
        <form method="post" action="borrar_equipo.php"
              onsubmit="return confirm('¿Seguro que quieres borrar este equipo? Sus jugadores pasarán a agentes libres.')">
            <?= campoCsrf() ?>
            <input type="hidden" name="id" value="<?= (int) $equipo["id_equipo"] ?>">
            <button type="submit" class="boton-peligro">🗑️ Borrar</button>
        </form>
        <?php endif; ?>
    </div>

    <div class="ficha-cabecera">
        <span class="avatar avatar-grande"><?= e($iniciales) ?></span>
        <div>
            <h1><?= e($equipo["nombre"]) ?></h1>
            <p class="subtitulo"><?= e($equipo["division"]) ?> · <?= e($equipo["ciudad"]) ?></p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card"><span><?= (int) $stats["num"] ?></span><label>Jugadores</label></div>
        <div class="stat-card"><span><?= number_format($stats["total"], 0, ',', '.') ?> €</span><label>Valor plantilla</label></div>
        <div class="stat-card"><span><?= $stats["edad_media"] ? number_format($stats["edad_media"], 1, ',', '.') : "-" ?></span><label>Edad media</label></div>
        <div class="stat-card"><span><?= number_format($equipo["presupuesto"], 0, ',', '.') ?> €</span><label>Presupuesto</label></div>
    </div>

    <div class="ficha-cuerpo">
        <div class="ficha-datos">
            <div class="dato"><span>Estilo de juego</span><strong><?= e($equipo["estilo_juego"]) ?></strong></div>
            <div class="dato"><span>Objetivo</span><strong><?= e($equipo["objetivo"]) ?></strong></div>
            <div class="dato"><span>Política de edad</span><strong><?= e($equipo["politica_edad"]) ?></strong></div>
            <div class="dato"><span>Carácter</span><strong><?= e($equipo["caracter"]) ?></strong></div>
            <div class="dato"><span>Valores</span><strong><?= e($equipo["valores"]) ?></strong></div>
            <div class="dato"><span>Busca reforzar</span><strong><?= e($equipo["posicion_buscada"]) ?></strong></div>
        </div>

        <div class="ficha-radar">
            <h3 style="margin-top: 0;">Análisis por posición</h3>
            <div class="tabla-scroll">
            <table>
                <tr><th>Posición</th><th>Nº</th><th>Valor medio</th><th>Edad media</th></tr>
                <?php while ($p = $porPosicion->fetch_assoc()): ?>
                <tr>
                    <td><?= e($p["posicion"]) ?></td>
                    <td><?= (int) $p["num"] ?></td>
                    <td><?= number_format($p["valor_medio"], 0, ',', '.') ?> €</td>
                    <td><?= number_format($p["edad_media"], 1, ',', '.') ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
            </div>
        </div>
    </div>

    <div class="ficha-seccion">
        <h2>Plantilla</h2>
        <div class="tabla-scroll">
        <table>
            <tr><th>Jugador</th><th>Posición</th><th>Edad</th><th>Valor</th></tr>
            <?php while ($j = $plantilla->fetch_assoc()): ?>
            <tr>
                <td><a href="jugador.php?id=<?= (int) $j["id_jugador"] ?>"><?= e($j["nombre"]) ?></a></td>
                <td><?= e($j["posicion"]) ?></td>
                <td><?= (int) $j["edad"] ?></td>
                <td><?= number_format($j["valor_mercado"], 0, ',', '.') ?> €</td>
            </tr>
            <?php endwhile; ?>
        </table>
        </div>
    </div>
</body>
</html>
