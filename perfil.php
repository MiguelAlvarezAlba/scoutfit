<?php
require_once "includes/sesion.php";
requerirLogin();
require "includes/conexion_central.php";

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    comprobarCsrf();

    $actual = $_POST["actual"];
    $nueva  = $_POST["nueva"];
    $repite = $_POST["repite"];

    // Sacamos la contraseña guardada (cifrada) del usuario que ha iniciado sesión
    $stmt = $central->prepare("SELECT password FROM usuarios WHERE id_usuario = ?");
    $stmt->bind_param("i", $_SESSION["usuario_id"]);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();

    if (!$usuario || !password_verify($actual, $usuario["password"])) {
        $mensaje = "⚠️ La contraseña actual no es correcta.";
    } elseif (strlen($nueva) < 8) {
        $mensaje = "⚠️ La nueva contraseña debe tener al menos 8 caracteres.";
    } elseif ($nueva !== $repite) {
        $mensaje = "⚠️ Las dos contraseñas nuevas no coinciden.";
    } else {
        $hash = password_hash($nueva, PASSWORD_DEFAULT);
        $stmt = $central->prepare("UPDATE usuarios SET password = ? WHERE id_usuario = ?");
        $stmt->bind_param("si", $hash, $_SESSION["usuario_id"]);
        $stmt->execute();
        $mensaje = "✅ Contraseña cambiada.";
    }
}

// Nombre del club del usuario, para mostrarlo en el perfil
$stmt = $central->prepare("SELECT nombre FROM clubes WHERE id_club = ?");
$stmt->bind_param("i", $_SESSION["id_club"]);
$stmt->execute();
$club = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mi perfil - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Mi perfil</h1>

    <?php if ($mensaje): ?><p><?= $mensaje ?></p><?php endif; ?>

    <p><strong>Email:</strong> <?= htmlspecialchars($_SESSION["usuario_email"]) ?></p>
    <p><strong>Club:</strong> <?= htmlspecialchars($club["nombre"] ?? "") ?></p>
    <p><strong>Rol:</strong> <?= htmlspecialchars($_SESSION["usuario_rol"]) ?></p>

    <h2>Cambiar contraseña</h2>
    <form method="post" class="formulario" style="max-width: 400px; grid-template-columns: 1fr;">
        <input type="hidden" name="csrf" value="<?= tokenCsrf() ?>">
        <div class="campo">
            <label>Contraseña actual</label>
            <input type="password" name="actual" required>
        </div>
        <div class="campo">
            <label>Nueva contraseña (mínimo 8 caracteres)</label>
            <input type="password" name="nueva" required minlength="8">
        </div>
        <div class="campo">
            <label>Repite la nueva contraseña</label>
            <input type="password" name="repite" required minlength="8">
        </div>
        <button type="submit">Guardar</button>
    </form>

    <h2>Sesión</h2>
    <p><a href="logout.php">🚪 Cerrar sesión</a></p>
</body>
</html>
