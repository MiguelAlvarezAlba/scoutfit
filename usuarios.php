<?php
// Gestión de usuarios del club. Solo el admin de la cuenta puede entrar.
// Sustituye al antiguo registro.php (que estaba abierto a cualquiera).
require "includes/sesion.php";
requerirAdmin();

$cuenta  = cuentaActual();
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    comprobarCsrf();
    $accion = $_POST["accion"] ?? "";

    if ($accion === "crear") {
        $email    = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $rol      = enLista($_POST["rol"] ?? "", ["admin", "ojeador"], "ojeador");

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensaje = "⚠️ El email no es válido.";
        } elseif (strlen($password) < 10) {
            $mensaje = "⚠️ La contraseña debe tener al menos 10 caracteres.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conexion->prepare("INSERT INTO usuarios (id_cuenta, email, password, rol) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $cuenta, $email, $hash, $rol);
            try {
                $stmt->execute();
                $mensaje = "✅ Usuario creado.";
            } catch (mysqli_sql_exception $ex) {
                $mensaje = "⚠️ Ese email ya está registrado.";
            }
        }
    }

    if ($accion === "borrar") {
        $idUsuario = (int) ($_POST["id_usuario"] ?? 0);
        if ($idUsuario === (int) $_SESSION["usuario_id"]) {
            $mensaje = "⚠️ No puedes borrar tu propio usuario.";
        } else {
            $stmt = $conexion->prepare("DELETE FROM usuarios WHERE id_usuario = ? AND id_cuenta = ?");
            $stmt->bind_param("ii", $idUsuario, $cuenta);
            $stmt->execute();
            $mensaje = $stmt->affected_rows ? "✅ Usuario borrado." : "⚠️ Usuario no encontrado.";
        }
    }
}

$stmt = $conexion->prepare("SELECT id_usuario, email, rol, creado_en FROM usuarios WHERE id_cuenta = ? ORDER BY email");
$stmt->bind_param("i", $cuenta);
$stmt->execute();
$usuarios = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Usuarios - ScoutFit</title>
    <link rel="stylesheet" href="css/estilos.css?v=9">
</head>
<body>
    <?php require "includes/menu.php"; ?>
    <h1>Usuarios de <?= e($_SESSION["cuenta_nombre"]) ?></h1>

    <?php if ($mensaje): ?><p class="aviso"><?= e($mensaje) ?></p><?php endif; ?>

    <div class="tabla-scroll">
    <table>
        <tr><th>Email</th><th>Rol</th><th>Alta</th><th></th></tr>
        <?php while ($u = $usuarios->fetch_assoc()): ?>
        <tr>
            <td><?= e($u["email"]) ?></td>
            <td><?= $u["rol"] === "admin" ? "Administrador" : "Ojeador" ?></td>
            <td><?= e(substr($u["creado_en"], 0, 10)) ?></td>
            <td>
                <?php if ((int) $u["id_usuario"] !== (int) $_SESSION["usuario_id"]): ?>
                <form method="post" onsubmit="return confirm('¿Borrar este usuario?')">
                    <?= campoCsrf() ?>
                    <input type="hidden" name="accion" value="borrar">
                    <input type="hidden" name="id_usuario" value="<?= (int) $u["id_usuario"] ?>">
                    <button type="submit" class="boton-peligro">Borrar</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>

    <h2>Añadir usuario</h2>
    <form method="post" class="formulario formulario-estrecho">
        <?= campoCsrf() ?>
        <input type="hidden" name="accion" value="crear">
        <div class="campo">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>
        <div class="campo">
            <label>Contraseña (mín. 10 caracteres)</label>
            <input type="password" name="password" minlength="10" autocomplete="new-password" required>
        </div>
        <div class="campo">
            <label>Rol</label>
            <select name="rol">
                <option value="ojeador">Ojeador (consulta y edita jugadores)</option>
                <option value="admin">Administrador (además gestiona usuarios, borra e importa)</option>
            </select>
        </div>
        <button type="submit">Crear usuario</button>
    </form>
</body>
</html>
