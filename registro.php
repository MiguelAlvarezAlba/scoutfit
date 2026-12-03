<?php
// Alta de un club nuevo (cuenta de prueba) con su primer usuario administrador.
// Es SEGURO dejarlo público porque crea una cuenta NUEVA y vacía:
// quien se registra solo ve sus propios datos, nunca los de otro club.
require "includes/sesion.php";

const DIAS_PRUEBA = 30;

if (estaLogueado()) {
    header("Location: index.php");
    exit;
}

$mensaje = "";
$club  = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    comprobarCsrf();

    $club     = trim($_POST["club"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $repetir  = $_POST["password2"] ?? "";

    if ($club === "" || mb_strlen($club) > 120) {
        $mensaje = "⚠️ Escribe el nombre del club (máx. 120 caracteres).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "⚠️ El email no es válido.";
    } elseif (strlen($password) < 10) {
        $mensaje = "⚠️ La contraseña debe tener al menos 10 caracteres.";
    } elseif ($password !== $repetir) {
        $mensaje = "⚠️ Las contraseñas no coinciden.";
    } else {
        // Transacción: o se crean la cuenta Y el usuario, o ninguno de los dos
        $conexion->begin_transaction();
        try {
            $hasta = date("Y-m-d", strtotime("+" . DIAS_PRUEBA . " days"));
            $stmt = $conexion->prepare("INSERT INTO cuentas (nombre, plan, pagado_hasta) VALUES (?, 'prueba', ?)");
            $stmt->bind_param("ss", $club, $hasta);
            $stmt->execute();
            $idCuenta = $conexion->insert_id;

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conexion->prepare("INSERT INTO usuarios (id_cuenta, email, password, rol) VALUES (?, ?, ?, 'admin')");
            $stmt->bind_param("iss", $idCuenta, $email, $hash);
            $stmt->execute();
            $idUsuario = $conexion->insert_id;

            $conexion->commit();

            iniciarSesion(
                ["id_usuario" => $idUsuario, "email" => $email, "rol" => "admin"],
                ["id_cuenta" => $idCuenta, "nombre" => $club]
            );
            header("Location: index.php");
            exit;
        } catch (mysqli_sql_exception $ex) {
            $conexion->rollback();
            $mensaje = "⚠️ Ese email ya está registrado.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Crear cuenta de club - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Crear cuenta de club</h1>
    <p>Prueba ScoutFit gratis durante <?= DIAS_PRUEBA ?> días. Serás el administrador de tu club
       y podrás dar de alta a tus ojeadores.</p>

    <?php if ($mensaje): ?><p class="aviso"><?= e($mensaje) ?></p><?php endif; ?>

    <form method="post" class="formulario formulario-estrecho">
        <?= campoCsrf() ?>
        <div class="campo">
            <label>Nombre del club</label>
            <input type="text" name="club" maxlength="120" value="<?= e($club) ?>" required>
        </div>
        <div class="campo">
            <label>Email</label>
            <input type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required>
        </div>
        <div class="campo">
            <label>Contraseña (mín. 10 caracteres)</label>
            <input type="password" name="password" minlength="10" autocomplete="new-password" required>
        </div>
        <div class="campo">
            <label>Repite la contraseña</label>
            <input type="password" name="password2" minlength="10" autocomplete="new-password" required>
        </div>
        <button type="submit">Crear cuenta</button>
    </form>

    <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
</body>
</html>
