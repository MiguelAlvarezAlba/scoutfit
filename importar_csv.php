<?php
require "includes/conexion.php";   // ya obliga a iniciar sesión y conecta a la BD del club

$listaEquipos = $conexion->query("SELECT id_equipo, nombre FROM equipos ORDER BY nombre");
$posicionesValidas = ["Portero", "Defensa", "Centrocampista", "Delantero"];

$mensaje = "";
$errores = [];

// "15/03/2001" o "2001-03-15" -> "2001-03-15". Si no es una fecha válida -> null
function fechaSql($texto) {
    $texto = trim($texto);
    if ($texto == "") {
        return null;
    }
    if (strpos($texto, "/") !== false) {
        $p = explode("/", $texto);                       // [día, mes, año]
        if (count($p) == 3 && checkdate((int)$p[1], (int)$p[0], (int)$p[2])) {
            return sprintf("%04d-%02d-%02d", $p[2], $p[1], $p[0]);
        }
        return null;
    }
    $p = explode("-", $texto);                           // [año, mes, día]
    if (count($p) == 3 && checkdate((int)$p[1], (int)$p[2], (int)$p[0])) {
        return $texto;
    }
    return null;
}

// "1.250.000,50" (formato español) o "1250000.50" -> 1250000.50
function numero($texto) {
    $texto = trim($texto);
    if (strpos($texto, ",") !== false) {
        $texto = str_replace(".", "", $texto);   // quita los puntos de miles
        $texto = str_replace(",", ".", $texto);  // la coma decimal pasa a punto
    }
    return (float)$texto;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    comprobarCsrf();
    $idEquipo  = $_POST["equipo"] ?: null;   // vacío = agente libre
    $extension = strtolower(pathinfo($_FILES["archivo"]["name"], PATHINFO_EXTENSION));

    if ($_FILES["archivo"]["error"] != UPLOAD_ERR_OK) {
        $mensaje = "⚠️ No se ha podido subir el archivo.";
    } elseif ($extension != "csv") {
        $mensaje = "⚠️ El archivo tiene que ser .csv";
    } else {
        $f = fopen($_FILES["archivo"]["tmp_name"], "r");
        fgetcsv($f, 0, ";");   // la primera línea es la cabecera: la saltamos

        // Preparadas UNA vez, fuera del bucle (como en los importadores de la API)
        $comprobar = $conexion->prepare("SELECT id_jugador FROM jugadores WHERE nombre = ?");
        $insertar  = $conexion->prepare(
            "INSERT INTO jugadores (id_equipo, nombre, fecha_nac, nacionalidad, posicion, pie_bueno, altura, valor_mercado, salario, fin_contrato, estilo, liderazgo, disciplina, compromiso)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'posesion', 5, 5, 5)"
        );

        $importados = 0;
        $linea = 1;

        while (($fila = fgetcsv($f, 0, ";")) !== false) {
            $linea++;

            // Línea vacía (por ejemplo, al final del archivo): la ignoramos
            if (count($fila) == 1 && trim($fila[0]) == "") {
                continue;
            }
            if (count($fila) < 9) {
                $errores[] = "Línea $linea: faltan columnas (hay " . count($fila) . " de 9).";
                continue;
            }

            // Excel a veces guarda en Windows-1252 en vez de UTF-8 -> las tildes y eñes salen rotas
            foreach ($fila as $i => $valor) {
                if (!mb_check_encoding($valor, "UTF-8")) {
                    $fila[$i] = mb_convert_encoding($valor, "UTF-8", "Windows-1252");
                }
            }

            $nombre       = trim($fila[0]);
            $fechaNac     = fechaSql($fila[1]);
            $nacionalidad = trim($fila[2]);
            $posicion     = ucfirst(strtolower(trim($fila[3])));   // "defensa" -> "Defensa"
            $pie          = strtolower(trim($fila[4]));
            $altura       = (int)$fila[5];
            $valor        = numero($fila[6]);
            $salario      = numero($fila[7]);
            $finContrato  = fechaSql($fila[8]);

            if ($nombre == "") {
                $errores[] = "Línea $linea: falta el nombre.";
                continue;
            }
            if (!in_array($posicion, $posicionesValidas)) {
                $errores[] = "Línea $linea ($nombre): la posición «{$fila[3]}» no es válida.";
                continue;
            }
            if ($pie != "derecho" && $pie != "izquierdo") {
                $pie = "derecho";
            }

            // ¿Ya existe? No lo duplicamos (por si suben el mismo archivo dos veces)
            $comprobar->bind_param("s", $nombre);
            $comprobar->execute();
            if ($comprobar->get_result()->fetch_assoc()) {
                $errores[] = "Línea $linea ($nombre): ya existe, no se ha importado.";
                continue;
            }

            $insertar->bind_param("isssssidds",
                $idEquipo, $nombre, $fechaNac, $nacionalidad, $posicion,
                $pie, $altura, $valor, $salario, $finContrato
            );
            $insertar->execute();
            $importados++;
        }
        fclose($f);

        $mensaje = "✅ Importados $importados jugadores.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Importar CSV - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Importar jugadores desde CSV</h1>

    <p>Descarga la <a href="plantillas/plantilla_jugadores.csv">plantilla de ejemplo</a>,
       rellénala en Excel y guárdala como <strong>CSV (delimitado por punto y coma)</strong>.</p>

    <?php if ($mensaje): ?><p><?= $mensaje ?></p><?php endif; ?>

    <?php if ($errores): ?>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="formulario" style="max-width: 400px; grid-template-columns: 1fr;">
        <input type="hidden" name="csrf" value="<?= tokenCsrf() ?>">
        <div class="campo">
            <label>Archivo CSV</label>
            <input type="file" name="archivo" accept=".csv" required>
        </div>
        <div class="campo">
            <label>Equipo</label>
            <select name="equipo">
                <option value="">Agente libre</option>
                <?php while ($e = $listaEquipos->fetch_assoc()): ?>
                    <option value="<?= $e["id_equipo"] ?>"><?= htmlspecialchars($e["nombre"]) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <button type="submit">Importar</button>
    </form>
</body>
</html>
