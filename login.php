<?php
require "includes/sesion.php";

if (estaLogueado()) {
    header("Location: index.php");
    exit;
}

const MAX_INTENTOS   = 5;
const MINUTOS_BLOQUEO = 15;

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    comprobarCsrf();

    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $error    = "Email o contraseña incorrectos.";

    $stmt = $conexion->prepare(
        "SELECT u.*, c.nombre AS cuenta_nombre, c.activa, c.plan, c.pagado_hasta
         FROM usuarios u JOIN cuentas c ON c.id_cuenta = u.id_cuenta
         WHERE u.email = ?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();

    if ($usuario && $usuario["bloqueado_hasta"] && strtotime($usuario["bloqueado_hasta"]) > time()) {
        $mensaje = "Demasiados intentos. Prueba de nuevo dentro de unos minutos.";
    } elseif ($usuario && password_verify($password, $usuario["password"])) {

        $caducada = $usuario["plan"] !== "licencia"
                 && $usuario["pagado_hasta"]
                 && $usuario["pagado_hasta"] < date("Y-m-d");

        if (!$usuario["activa"]) {
            $mensaje = "La cuenta de tu club está desactivada. Contacta con ScoutFit.";
        } elseif ($caducada) {
            $mensaje = "La suscripción de tu club ha caducado. Contacta con ScoutFit para renovarla.";
        } else {
            $stmt = $conexion->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_usuario = ?");
            $stmt->bind_param("i", $usuario["id_usuario"]);
            $stmt->execute();

            iniciarSesion($usuario, ["id_cuenta" => $usuario["id_cuenta"], "nombre" => $usuario["cuenta_nombre"]]);
            header("Location: index.php");
            exit;
        }
    } else {
        if ($usuario) {
            // Contar el fallo y bloquear tras demasiados intentos (fuerza bruta)
            $stmt = $conexion->prepare(
                "UPDATE usuarios SET
                    intentos_fallidos = intentos_fallidos + 1,
                    bloqueado_hasta = IF(intentos_fallidos + 1 >= ?, NOW() + INTERVAL ? MINUTE, NULL)
                 WHERE id_usuario = ?"
            );
            $max = MAX_INTENTOS; $min = MINUTOS_BLOQUEO;
            $stmt->bind_param("iii", $max, $min, $usuario["id_usuario"]);
            $stmt->execute();
        } else {
            // Hash de relleno: tarda lo mismo exista o no el email (no se puede adivinar qué emails existen)
            password_verify($password, '$2y$10$7xd3PEEmqQLXxHSme7mAD.4qDlo.Sb0LCB3AXOMNNTfu6rlxfaVGW');
        }
        $mensaje = $error;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Iniciar sesión</h1>

    <?php if ($mensaje): ?><p class="aviso"><?= e($mensaje) ?></p><?php endif; ?>

    <form method="post" class="formulario formulario-estrecho">
        <?= campoCsrf() ?>
        <div class="campo">
            <label>Email</label>
            <input type="email" name="email" autocomplete="username" required>
        </div>
        <div class="campo">
            <label>Contraseña</label>
            <input type="password" name="password" autocomplete="current-password" required>
        </div>
        <button type="submit">Entrar</button>
    </form>

    <p>¿Tu club todavía no usa ScoutFit? <a href="registro.php">Crea una cuenta de prueba</a></p>
</body>
</html>
