<?php
require "includes/sesion.php";
require "includes/api_football.php";
requerirAdmin();

$cuenta = cuentaActual();

// Ligas que podemos importar: id en la API => [nombre visible, división en nuestra BD]
$ligas = [
    140 => ["LaLiga (Primera)", "Primera"],
    141 => ["LaLiga 2 (Segunda)", "Segunda"],
    435 => ["Primera RFEF", "Primera RFEF"],   // <- comprueba el id real en la API
];
$temporada = (int) date("n") >= 7 ? (int) date("Y") : (int) date("Y") - 1;   // la temporada en curso

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    comprobarCsrf();

    $idLiga = (int) ($_POST["liga"] ?? 0);
    if (!isset($ligas[$idLiga])) {
        $mensaje = "⚠️ Liga no válida.";
    } else {
        $division = $ligas[$idLiga][1];
        [$datos, $error] = llamarApiFootball("/teams?league=$idLiga&season=$temporada");

        if ($error) {
            $mensaje = "⚠️ " . $error;
        } else {
            $comprobar = $conexion->prepare("SELECT 1 FROM equipos WHERE id_cuenta = ? AND nombre = ?");
            $insertar  = $conexion->prepare(
                "INSERT INTO equipos (id_cuenta, nombre, ciudad, division) VALUES (?, ?, ?, ?)"
            );

            $nuevos = 0;
            $saltados = 0;
            foreach ($datos["response"] ?? [] as $item) {
                $nombre = mb_substr(trim($item["team"]["name"] ?? ""), 0, 120);
                $ciudad = mb_substr(trim($item["venue"]["city"] ?? ""), 0, 120);
                if ($nombre === "") continue;

                $comprobar->bind_param("is", $cuenta, $nombre);
                $comprobar->execute();
                if ($comprobar->get_result()->fetch_row()) {
                    $saltados++;
                } else {
                    $insertar->bind_param("isss", $cuenta, $nombre, $ciudad, $division);
                    $insertar->execute();
                    $nuevos++;
                }
            }
            $mensaje = "✅ $nuevos equipos nuevos importados · $saltados ya existían.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Importar liga - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Importar equipos de una liga</h1>

    <?php if ($mensaje): ?><p class="aviso"><?= e($mensaje) ?></p><?php endif; ?>

    <form method="post" class="formulario formulario-estrecho">
        <?= campoCsrf() ?>
        <div class="campo">
            <label>Liga (temporada <?= $temporada ?>/<?= $temporada + 1 ?>):</label>
            <select name="liga" required>
                <?php foreach ($ligas as $idLiga => $info): ?>
                <option value="<?= $idLiga ?>"><?= e($info[0]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Importar equipos</button>
    </form>
</body>
</html>
