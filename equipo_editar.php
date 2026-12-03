<?php
// Crear (sin ?id) o editar (con ?id=) un equipo de mi cuenta.
require "includes/sesion.php";
require_once "includes/catalogos.php";
requerirLogin();

$id     = idDeGet();
$cuenta = cuentaActual();
$nuevo  = ($id === 0);
$mensaje = "";

// Valores por defecto para un equipo nuevo
$equipo = [
    "nombre" => "", "ciudad" => "", "division" => "Primera RFEF", "presupuesto" => 0,
    "estilo_juego" => "posesion", "objetivo" => "media tabla", "politica_edad" => "mixta",
    "caracter" => "equilibrado", "valores" => "", "posicion_buscada" => "cualquiera",
];

if (!$nuevo) {
    $stmt = $conexion->prepare("SELECT * FROM equipos WHERE id_equipo = ? AND id_cuenta = ?");
    $stmt->bind_param("ii", $id, $cuenta);
    $stmt->execute();
    $equipo = $stmt->get_result()->fetch_assoc();
    if (!$equipo) {
        http_response_code(404);
        die("Equipo no encontrado");
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    comprobarCsrf();

    // Validación: texto recortado y valores de desplegable dentro de la lista blanca
    $datos = [
        "nombre"        => trim($_POST["nombre"] ?? ""),
        "ciudad"        => trim($_POST["ciudad"] ?? ""),
        "division"      => enLista($_POST["division"] ?? "", DIVISIONES, "Primera RFEF"),
        "presupuesto"   => max(0, (float) ($_POST["presupuesto"] ?? 0)),
        "estilo_juego"  => enLista($_POST["estilo_juego"] ?? "", ESTILOS, "posesion"),
        "objetivo"      => enLista($_POST["objetivo"] ?? "", OBJETIVOS, "media tabla"),
        "politica_edad" => enLista($_POST["politica_edad"] ?? "", POLITICAS_EDAD, "mixta"),
        "caracter"      => enLista($_POST["caracter"] ?? "", CARACTERES, "equilibrado"),
        "valores"       => trim($_POST["valores"] ?? ""),
        "posicion_buscada" => enLista($_POST["posicion_buscada"] ?? "", POSICIONES_BUSCADAS, "cualquiera"),
    ];

    if ($datos["nombre"] === "" || mb_strlen($datos["nombre"]) > 120) {
        $mensaje = "⚠️ El nombre es obligatorio (máx. 120 caracteres).";
    } elseif ($nuevo) {
        $stmt = $conexion->prepare(
            "INSERT INTO equipos (id_cuenta, nombre, ciudad, division, presupuesto, estilo_juego,
                                  objetivo, politica_edad, caracter, valores, posicion_buscada)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("isssdssssss", $cuenta,
            $datos["nombre"], $datos["ciudad"], $datos["division"], $datos["presupuesto"],
            $datos["estilo_juego"], $datos["objetivo"], $datos["politica_edad"],
            $datos["caracter"], $datos["valores"], $datos["posicion_buscada"]);
        $stmt->execute();
        header("Location: equipo.php?id=" . $conexion->insert_id);
        exit;
    } else {
        $stmt = $conexion->prepare(
            "UPDATE equipos SET
                nombre = ?, ciudad = ?, division = ?, presupuesto = ?,
                estilo_juego = ?, objetivo = ?, politica_edad = ?, caracter = ?, valores = ?, posicion_buscada = ?
             WHERE id_equipo = ? AND id_cuenta = ?"
        );
        $stmt->bind_param("sssdssssssii",
            $datos["nombre"], $datos["ciudad"], $datos["division"], $datos["presupuesto"],
            $datos["estilo_juego"], $datos["objetivo"], $datos["politica_edad"],
            $datos["caracter"], $datos["valores"], $datos["posicion_buscada"],
            $id, $cuenta);
        $stmt->execute();
        $mensaje = "✅ Cambios guardados";
    }
    $equipo = array_merge($equipo, $datos);
}

// Pinta las <option> de un desplegable marcando la actual
function opciones(array $valores, $actual) {
    foreach ($valores as $v) {
        $sel = ($v === $actual) ? " selected" : "";
        echo "<option value=\"" . e($v) . "\"$sel>" . e(ucfirst($v)) . "</option>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $nuevo ? "Nuevo equipo" : "Editar: " . e($equipo["nombre"]) ?> - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1><?= $nuevo ? "Nuevo equipo" : "Editar: " . e($equipo["nombre"]) ?></h1>

    <?php if ($mensaje): ?>
        <p class="aviso"><?= e($mensaje) ?>
        <?php if (!$nuevo): ?> &mdash; <a href="equipo.php?id=<?= $id ?>">ver ficha</a><?php endif; ?></p>
    <?php endif; ?>

    <form method="post" class="formulario">
        <?= campoCsrf() ?>
        <div class="campo">
            <label>Nombre</label>
            <input type="text" name="nombre" maxlength="120" value="<?= e($equipo["nombre"]) ?>" required>
        </div>
        <div class="campo">
            <label>Ciudad</label>
            <input type="text" name="ciudad" maxlength="120" value="<?= e($equipo["ciudad"]) ?>">
        </div>
        <div class="campo">
            <label>División</label>
            <select name="division"><?php opciones(DIVISIONES, $equipo["division"]); ?></select>
        </div>
        <div class="campo">
            <label>Presupuesto (€)</label>
            <input type="number" name="presupuesto" min="0" step="any" value="<?= e($equipo["presupuesto"]) ?>">
        </div>
        <div class="campo">
            <label>Estilo de juego</label>
            <select name="estilo_juego"><?php opciones(ESTILOS, $equipo["estilo_juego"]); ?></select>
        </div>
        <div class="campo">
            <label>Objetivo</label>
            <select name="objetivo"><?php opciones(OBJETIVOS, $equipo["objetivo"]); ?></select>
        </div>
        <div class="campo">
            <label>Política de edad</label>
            <select name="politica_edad"><?php opciones(POLITICAS_EDAD, $equipo["politica_edad"]); ?></select>
        </div>
        <div class="campo">
            <label>Carácter</label>
            <select name="caracter"><?php opciones(CARACTERES, $equipo["caracter"]); ?></select>
        </div>
        <div class="campo">
            <label>Valores</label>
            <input type="text" name="valores" maxlength="255" value="<?= e($equipo["valores"]) ?>">
        </div>
        <div class="campo">
            <label>Posición que busca reforzar</label>
            <select name="posicion_buscada"><?php opciones(POSICIONES_BUSCADAS, $equipo["posicion_buscada"]); ?></select>
        </div>
        <button type="submit"><?= $nuevo ? "Crear equipo" : "Guardar cambios" ?></button>
    </form>
</body>
</html>
