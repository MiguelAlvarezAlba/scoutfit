<?php
require_once "includes/sesion.php";
requerirAdmin();
require "includes/conexion_central.php";

$mensaje = "";
$idClub = $_SESSION["id_club"];

// Acciones del formulario: alta, baja o cambio de rol.
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    comprobarCsrf();
    $accion = $_POST["accion"];

    if ($accion == "alta") {
        $email = $_POST["email"];
        $hash  = password_hash($_POST["password"], PASSWORD_DEFAULT);
        $rol   = $_POST["rol"] == "admin" ? "admin" : "ojeador";

        $stmt = $central->prepare(
            "INSERT INTO usuarios (id_club, email, password, rol) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("isss", $idClub, $email, $hash, $rol);

        try {
            $stmt->execute();
            $mensaje = "✅ Usuario creado.";
        } catch (mysqli_sql_exception $e) {
            $mensaje = "⚠️ Ese email ya está registrado.";
        }

    } elseif ($accion == "clave") {
        // El admin pone una contraseña nueva a un usuario de SU club (si la ha olvidado)
        $idUsuario = $_POST["id_usuario"];
        $nueva     = $_POST["nueva"];

        if (strlen($nueva) < 8) {
            $mensaje = "⚠️ La contraseña debe tener al menos 8 caracteres.";
        } else {
            $hash = password_hash($nueva, PASSWORD_DEFAULT);
            $stmt = $central->prepare("UPDATE usuarios SET password = ? WHERE id_usuario = ? AND id_club = ?");
            $stmt->bind_param("sii", $hash, $idUsuario, $idClub);
            $stmt->execute();
            $mensaje = "✅ Contraseña cambiada. Pásasela al usuario y dile que la cambie en «Mi perfil».";
        }

    } elseif ($accion == "baja" || $accion == "rol") {
        $idUsuario = $_POST["id_usuario"];

        // No puedes tocarte a ti mismo (te quedarías sin admin)
        if ($idUsuario == $_SESSION["usuario_id"]) {
            $mensaje = "⚠️ No puedes borrarte ni cambiarte el rol a ti mismo.";

        } elseif ($accion == "baja") {
            $stmt = $central->prepare("DELETE FROM usuarios WHERE id_usuario = ? AND id_club = ?");
            $stmt->bind_param("ii", $idUsuario, $idClub);
            $stmt->execute();
            $mensaje = "🗑️ Usuario eliminado.";

        } else {
            $nuevoRol = $_POST["rol"] == "admin" ? "admin" : "ojeador";
            $stmt = $central->prepare("UPDATE usuarios SET rol = ? WHERE id_usuario = ? AND id_club = ?");
            $stmt->bind_param("sii", $nuevoRol, $idUsuario, $idClub);
            $stmt->execute();
            $mensaje = "✅ Rol actualizado.";
        }
    }
}

// LISTADO: solo los usuarios de MI club
$stmt = $central->prepare("SELECT id_usuario, email, rol FROM usuarios WHERE id_club = ? ORDER BY email");
$stmt->bind_param("i", $idClub);
$stmt->execute();
$usuarios = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Usuarios - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Usuarios del club</h1>

    <?php if ($mensaje): ?><p><?= $mensaje ?></p><?php endif; ?>

   <table>
    <tr><th>Email</th><th>Rol</th><th>Acciones</th></tr>
    <?php while ($u = $usuarios->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($u["email"]) ?></td>
            <td><?= htmlspecialchars($u["rol"]) ?></td>
            <td>
                <?php if ($u["id_usuario"] != $_SESSION["usuario_id"]): ?>
                    
                    <form method="post" style="display:inline">
                        <input type="hidden" name="csrf" value="<?= tokenCsrf() ?>">
                        <input type="hidden" name="accion" value="rol">
                        <input type="hidden" name="id_usuario" value="<?= $u["id_usuario"] ?>">
                        <input type="hidden" name="rol" value="<?= $u["rol"] == "admin" ? "ojeador" : "admin" ?>">
                        <button type="submit">Hacer <?= $u["rol"] == "admin" ? "ojeador" : "admin" ?></button>
                    </form>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="csrf" value="<?= tokenCsrf() ?>">
                        <input type="hidden" name="accion" value="clave">
                        <input type="hidden" name="id_usuario" value="<?= $u["id_usuario"] ?>">
                        <input type="text" name="nueva" placeholder="Nueva contraseña" required minlength="8">
                        <button type="submit">Poner contraseña</button>
                    </form>
                    <form method="post" style="display:inline" onsubmit="return confirm('¿Seguro que quieres borrar este usuario?')">
                        <input type="hidden" name="csrf" value="<?= tokenCsrf() ?>">
                        <input type="hidden" name="accion" value="baja">
                        <input type="hidden" name="id_usuario" value="<?= $u["id_usuario"] ?>">
                        <button type="submit">Borrar</button>
                    </form>
                <?php else: ?>
                    (tú)
                <?php endif; ?>
            </td>
        </tr>
    <?php endwhile; ?>
</table>
    <h2>Dar de alta</h2>
    <form method="post" class="formulario" style="max-width: 400px; grid-template-columns: 1fr;">
        <input type="hidden" name="csrf" value="<?= tokenCsrf() ?>">
        <input type="hidden" name="accion" value="alta">
        <div class="campo">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>
        <div class="campo">
            <label>Contraseña</label>
            <input type="password" name="password" required minlength="8">
        </div>
        <label style="font-weight: normal">
            <input type="checkbox" onclick="verClave(this)"> Mostrar contraseña
        </label>
        <div class="campo">
            <label>Rol</label>
            <select name="rol">
                <option value="ojeador">Ojeador</option>
                <option value="admin">Admin</option>
            </select>
        </div>
        <button type="submit">Crear usuario</button>
    </form>

    <script>
        // Cambia el campo de contraseña entre oculto (password) y visible (text)
        function verClave(casilla) {
            const campo = document.querySelector('input[name="password"]');
            campo.type = casilla.checked ? "text" : "password";
        }
    </script>
</body>
</html>