<?php
require "includes/conexion_central.php";
require_once "includes/sesion.php";


$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = $_POST["email"];

    // Buscar al usuario por su email
    $stmt = $central->prepare(
    "SELECT u.id_usuario, u.id_club, u.email, u.password, u.rol, c.bd_nombre, c.activo
     FROM usuarios u
     JOIN clubes c ON u.id_club = c.id_club
     WHERE u.email = ?"
);
        $stmt->bind_param("s", $email);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();

    // password_verify compara la contraseña escrita con el hash guardado
   if ($usuario && password_verify($_POST["password"], $usuario["password"])) {

    if ($usuario["activo"] == 0) {
        $mensaje = "⚠️ El acceso de tu club está desactivado. Contacta con ScoutFit.";
    } else {
        session_regenerate_id(true);
        $_SESSION["usuario_id"]    = $usuario["id_usuario"];
        $_SESSION["usuario_email"] = $usuario["email"];
        $_SESSION["usuario_rol"]   = $usuario["rol"];
        $_SESSION["bd"]            = $usuario["bd_nombre"];
        $_SESSION["id_club"] = $usuario["id_club"];
        header("Location: index.php");
        exit;
    }

} else {
    $mensaje = "⚠️ Email o contraseña incorrectos.";
}
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar sesión - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Iniciar sesión</h1>

    <?php if ($mensaje): ?><p><?= $mensaje ?></p><?php endif; ?>

    <form method="post" class="formulario" style="max-width: 400px; grid-template-columns: 1fr;">
        <div class="campo">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>
        <div class="campo">
            <label>Contraseña</label>
            <input type="password" name="password" required>
        </div>
        <label style="font-weight: normal">
            <input type="checkbox" onclick="verClave(this)"> Mostrar contraseña
        </label>
        <button type="submit">Entrar</button>
    </form>

    <p>¿No tienes cuenta o has olvidado tu contraseña? Pídesela al administrador de tu club.</p>

    <script>
        // Cambia el campo de contraseña entre oculto (password) y visible (text)
        function verClave(casilla) {
            const campo = document.querySelector('input[name="password"]');
            campo.type = casilla.checked ? "text" : "password";
        }
    </script>
</body>
</html>
