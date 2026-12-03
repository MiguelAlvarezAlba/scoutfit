<?php
require "includes/sesion.php";
require "includes/api_football.php";
require "includes/consultas.php";
requerirAdmin();                 // importar ESCRIBE mucho en la BD -> solo el admin

$cuenta = cuentaActual();

// Mapa: posición de la API (inglés) -> nuestras categorías
$mapaPosiciones = [
    "Goalkeeper" => "Portero",
    "Defender"   => "Defensa",
    "Midfielder" => "Centrocampista",
    "Attacker"   => "Delantero",
];

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    comprobarCsrf();

    $idEquipoApi   = (int) ($_POST["team_api"] ?? 0);   // id del equipo EN LA API (ej. 531)
    $idEquipoLocal = (int) ($_POST["equipo"] ?? 0);     // id del equipo EN NUESTRA BD

    if ($idEquipoApi <= 0 || !equipoDeMiCuenta($conexion, $idEquipoLocal)) {
        $mensaje = "⚠️ Datos no válidos.";
    } else {
        [$datos, $error] = llamarApiFootball("/players/squads?team=" . $idEquipoApi);
        $jugadoresApi = $datos["response"][0]["players"] ?? [];

        if ($error) {
            $mensaje = "⚠️ " . $error;
        } else {
            // Para no duplicar: ¿ya existe ese nombre en ese equipo de mi cuenta?
            $existe = $conexion->prepare("SELECT 1 FROM jugadores WHERE id_cuenta = ? AND id_equipo = ? AND nombre = ?");
            $insertar = $conexion->prepare(
                "INSERT INTO jugadores (id_cuenta, id_equipo, nombre, fecha_nac, nacionalidad, posicion, pie_bueno, altura,
                                        valor_mercado, salario, fin_contrato, estilo, liderazgo, disciplina, compromiso)
                 VALUES (?, ?, ?, ?, 'Por definir', ?, 'derecho', 180, 0, 0, NULL, 'posesion', 5, 5, 5)"
            );

            $importados = 0;
            $saltados = 0;
            foreach ($jugadoresApi as $jug) {
                $nombre = mb_substr(trim($jug["name"] ?? ""), 0, 120);
                if ($nombre === "") continue;

                $existe->bind_param("iis", $cuenta, $idEquipoLocal, $nombre);
                $existe->execute();
                if ($existe->get_result()->fetch_row()) { $saltados++; continue; }

                $edad     = (int) ($jug["age"] ?? 0);
                $fechaNac = $edad ? date("Y-m-d", strtotime("-$edad years")) : "2000-01-01";   // aproximada
                $posicion = $mapaPosiciones[$jug["position"] ?? ""] ?? "Centrocampista";

                $insertar->bind_param("iisss", $cuenta, $idEquipoLocal, $nombre, $fechaNac, $posicion);
                $insertar->execute();
                $importados++;
            }
            $mensaje = "✅ Importados $importados jugadores · $saltados ya existían. Revisa sus valoraciones: van con valores por defecto.";
        }
    }
}

$listaEquipos = listaSimple($conexion, "equipos", $cuenta);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Importar plantilla - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Importar plantilla desde API-Football</h1>

    <?php if ($mensaje): ?><p class="aviso"><?= e($mensaje) ?></p><?php endif; ?>

    <form method="post" class="formulario formulario-estrecho">
        <?= campoCsrf() ?>
        <div class="campo">
            <label>ID del equipo en la API (ej. 531 = Athletic)</label>
            <input type="number" name="team_api" min="1" required>
        </div>
        <div class="campo">
            <label>Asignar a tu equipo:</label>
            <select name="equipo" required>
                <?php foreach ($listaEquipos as $eq): ?>
                <option value="<?= (int) $eq["id"] ?>"><?= e($eq["nombre"]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Importar</button>
    </form>
</body>
</html>
