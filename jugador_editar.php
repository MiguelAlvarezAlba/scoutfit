<?php
// Crear (sin ?id) o editar (con ?id=) un jugador de mi cuenta.
// Antes había dos archivos casi iguales (jugador_nuevo / jugador_editar): ahora es uno (DRY).
require "includes/sesion.php";
require_once "includes/roles.php";
require_once "includes/catalogos.php";
requerirLogin();

$id      = idDeGet();
$cuenta  = cuentaActual();
$nuevo   = ($id === 0);
$mensaje = "";

// Lista plana de roles válidos (para validar lo que llega)
$rolesValidos = array_merge(...array_values($ROLES));

$jugador = [
    "id_equipo" => null, "nombre" => "", "fecha_nac" => "", "nacionalidad" => "",
    "posicion" => "Centrocampista", "rol" => "", "posiciones_sec" => "", "pie_bueno" => "derecho",
    "altura" => 180, "valor_mercado" => 0, "salario" => 0, "fin_contrato" => "",
    "estilo" => "posesion", "liderazgo" => 5, "disciplina" => 5, "compromiso" => 5,
];

if (!$nuevo) {
    $stmt = $conexion->prepare("SELECT * FROM jugadores WHERE id_jugador = ? AND id_cuenta = ?");
    $stmt->bind_param("ii", $id, $cuenta);
    $stmt->execute();
    $jugador = $stmt->get_result()->fetch_assoc();
    if (!$jugador) {
        http_response_code(404);
        die("Jugador no encontrado");
    }
}

// Convierte "AAAA-MM-DD" en fecha válida o null
function fechaValida($texto) {
    $f = DateTime::createFromFormat("Y-m-d", (string) $texto);
    return ($f && $f->format("Y-m-d") === $texto) ? $texto : null;
}

// Nota de 0 a 10
function nota010($valor) {
    return max(0, min(10, (int) $valor));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    comprobarCsrf();

    $idEquipo = (int) ($_POST["equipo"] ?? 0) ?: null;   // vacío = agente libre

    $datos = [
        "id_equipo"     => $idEquipo,
        "nombre"        => trim($_POST["nombre"] ?? ""),
        "fecha_nac"     => fechaValida($_POST["fecha_nac"] ?? ""),
        "nacionalidad"  => trim($_POST["nacionalidad"] ?? ""),
        "posicion"      => enLista($_POST["posicion"] ?? "", POSICIONES, "Centrocampista"),
        "rol"           => enLista($_POST["rol"] ?? "", $rolesValidos, null),
        "posiciones_sec"=> trim($_POST["posiciones_sec"] ?? ""),
        "pie_bueno"     => enLista($_POST["pie_bueno"] ?? "", PIES, "derecho"),
        "altura"        => max(140, min(220, (int) ($_POST["altura"] ?? 180))),
        "valor_mercado" => max(0, (float) ($_POST["valor_mercado"] ?? 0)),
        "salario"       => max(0, (float) ($_POST["salario"] ?? 0)),
        "fin_contrato"  => fechaValida($_POST["fin_contrato"] ?? ""),
        "estilo"        => enLista($_POST["estilo"] ?? "", ESTILOS, "posesion"),
        "liderazgo"     => nota010($_POST["liderazgo"] ?? 5),
        "disciplina"    => nota010($_POST["disciplina"] ?? 5),
        "compromiso"    => nota010($_POST["compromiso"] ?? 5),
    ];

    if ($datos["nombre"] === "" || mb_strlen($datos["nombre"]) > 120) {
        $mensaje = "⚠️ El nombre es obligatorio (máx. 120 caracteres).";
    } elseif (!$datos["fecha_nac"]) {
        $mensaje = "⚠️ La fecha de nacimiento no es válida.";
    } elseif ($idEquipo && !equipoDeMiCuenta($conexion, $idEquipo)) {
        // Evita que alguien manipule el formulario para meter el jugador en un equipo de OTRO club
        $mensaje = "⚠️ Ese equipo no existe.";
    } elseif ($nuevo) {
        $stmt = $conexion->prepare(
            "INSERT INTO jugadores (id_cuenta, id_equipo, nombre, fecha_nac, nacionalidad, posicion, rol, posiciones_sec,
                                    pie_bueno, altura, valor_mercado, salario, fin_contrato, estilo,
                                    liderazgo, disciplina, compromiso)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("iisssssssiddssiii", $cuenta,
            $datos["id_equipo"], $datos["nombre"], $datos["fecha_nac"], $datos["nacionalidad"],
            $datos["posicion"], $datos["rol"], $datos["posiciones_sec"], $datos["pie_bueno"],
            $datos["altura"], $datos["valor_mercado"], $datos["salario"], $datos["fin_contrato"],
            $datos["estilo"], $datos["liderazgo"], $datos["disciplina"], $datos["compromiso"]);
        $stmt->execute();
        header("Location: jugador.php?id=" . $conexion->insert_id);
        exit;
    } else {
        $stmt = $conexion->prepare(
            "UPDATE jugadores SET
                id_equipo = ?, nombre = ?, fecha_nac = ?, nacionalidad = ?, posicion = ?, rol = ?, posiciones_sec = ?,
                pie_bueno = ?, altura = ?, valor_mercado = ?, salario = ?, fin_contrato = ?,
                estilo = ?, liderazgo = ?, disciplina = ?, compromiso = ?
             WHERE id_jugador = ? AND id_cuenta = ?"
        );
        $stmt->bind_param("isssssssiddssiiiii",
            $datos["id_equipo"], $datos["nombre"], $datos["fecha_nac"], $datos["nacionalidad"],
            $datos["posicion"], $datos["rol"], $datos["posiciones_sec"], $datos["pie_bueno"],
            $datos["altura"], $datos["valor_mercado"], $datos["salario"], $datos["fin_contrato"],
            $datos["estilo"], $datos["liderazgo"], $datos["disciplina"], $datos["compromiso"],
            $id, $cuenta);
        $stmt->execute();
        $mensaje = "✅ Cambios guardados";
    }
    $jugador = array_merge($jugador, $datos);
}

// Equipos de MI cuenta para el desplegable
$stmt = $conexion->prepare("SELECT id_equipo, nombre FROM equipos WHERE id_cuenta = ? ORDER BY nombre");
$stmt->bind_param("i", $cuenta);
$stmt->execute();
$listaEquipos = $stmt->get_result();

function sel($valor, $actual) {
    return (string) $valor === (string) $actual ? "selected" : "";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $nuevo ? "Añadir jugador" : "Editar jugador" ?> - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1><?= $nuevo ? "Añadir jugador" : "Editar: " . e($jugador["nombre"]) ?></h1>

    <?php if ($mensaje): ?>
        <p class="aviso"><?= e($mensaje) ?>
        <?php if (!$nuevo): ?> &mdash; <a href="jugador.php?id=<?= $id ?>">ver ficha</a><?php endif; ?></p>
    <?php endif; ?>

    <form method="post" class="formulario">
        <?= campoCsrf() ?>
        <div class="campo">
            <label>Nombre</label>
            <input type="text" name="nombre" maxlength="120" value="<?= e($jugador["nombre"]) ?>" required>
        </div>
        <div class="campo">
            <label>Fecha de nacimiento</label>
            <input type="date" name="fecha_nac" value="<?= e($jugador["fecha_nac"]) ?>" required>
        </div>
        <div class="campo">
            <label>Nacionalidad</label>
            <input type="text" name="nacionalidad" maxlength="80" value="<?= e($jugador["nacionalidad"]) ?>" required>
        </div>
        <div class="campo">
            <label>Posición</label>
            <select name="posicion" required>
                <?php foreach (POSICIONES as $p): ?>
                <option value="<?= e($p) ?>" <?= sel($p, $jugador["posicion"]) ?>><?= e($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label>Rol</label>
            <select name="rol">
                <option value="">-- Sin rol --</option>
                <?php foreach ($ROLES as $grupo => $roles): ?>
                <optgroup label="<?= e($grupo) ?>">
                    <?php foreach ($roles as $rol): ?>
                    <option value="<?= e($rol) ?>" <?= sel($rol, $jugador["rol"] ?? "") ?>><?= e($rol) ?></option>
                    <?php endforeach; ?>
                </optgroup>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label>Posiciones secundarias</label>
            <input type="text" name="posiciones_sec" maxlength="255" value="<?= e($jugador["posiciones_sec"]) ?>" placeholder="Ej. Defensa, Delantero">
        </div>
        <div class="campo">
            <label>Pie bueno</label>
            <select name="pie_bueno" required>
                <option value="derecho" <?= sel("derecho", $jugador["pie_bueno"]) ?>>Derecho</option>
                <option value="izquierdo" <?= sel("izquierdo", $jugador["pie_bueno"]) ?>>Izquierdo</option>
            </select>
        </div>
        <div class="campo">
            <label>Altura (cm)</label>
            <input type="number" name="altura" min="140" max="220" value="<?= (int) $jugador["altura"] ?>" required>
        </div>
        <div class="campo">
            <label>Equipo</label>
            <select name="equipo">
                <option value="">Agente libre</option>
                <?php while ($eq = $listaEquipos->fetch_assoc()): ?>
                <option value="<?= (int) $eq["id_equipo"] ?>" <?= sel($eq["id_equipo"], $jugador["id_equipo"]) ?>><?= e($eq["nombre"]) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="campo">
            <label>Valor de mercado (€)</label>
            <!-- step="any": acepta cualquier cifra (el step fijo daba el fallo de validación de antes) -->
            <input type="number" name="valor_mercado" min="0" step="any" value="<?= e($jugador["valor_mercado"]) ?>" required>
        </div>
        <div class="campo">
            <label>Salario (€)</label>
            <input type="number" name="salario" min="0" step="any" value="<?= e($jugador["salario"]) ?>" required>
        </div>
        <div class="campo">
            <label>Fin de contrato</label>
            <input type="date" name="fin_contrato" value="<?= e($jugador["fin_contrato"]) ?>">
        </div>
        <div class="campo">
            <label>Estilo de juego</label>
            <select name="estilo" required>
                <?php foreach (ESTILOS as $est): ?>
                <option value="<?= e($est) ?>" <?= sel($est, $jugador["estilo"]) ?>><?= e(ucfirst($est)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label>Liderazgo (0-10)</label>
            <input type="number" name="liderazgo" min="0" max="10" value="<?= (int) $jugador["liderazgo"] ?>" required>
        </div>
        <div class="campo">
            <label>Disciplina (0-10)</label>
            <input type="number" name="disciplina" min="0" max="10" value="<?= (int) $jugador["disciplina"] ?>" required>
        </div>
        <div class="campo">
            <label>Compromiso (0-10)</label>
            <input type="number" name="compromiso" min="0" max="10" value="<?= (int) $jugador["compromiso"] ?>" required>
        </div>
        <button type="submit"><?= $nuevo ? "Guardar jugador" : "Guardar cambios" ?></button>
    </form>
</body>
</html>
