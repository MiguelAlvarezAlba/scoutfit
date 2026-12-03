<?php require_once __DIR__ . "/sesion.php"; ?>
<nav>
    <a href="index.php" class="logo">⚽ ScoutFit</a>
    <?php if (estaLogueado()): ?>
        <a href="equipos.php">Equipos</a>
        <a href="jugadores.php">Jugadores</a>
        <a href="compatibilidad.php">Compatibilidad</a>
        <a href="top.php">Mejores fichajes</a>
        <?php if (esAdmin()): ?>
            <a href="usuarios.php">Usuarios</a>
        <?php endif; ?>
        <span class="nav-cuenta"><?= e($_SESSION["cuenta_nombre"] ?? "") ?></span>
        <form method="post" action="logout.php" class="nav-salir">
            <?= campoCsrf() ?>
            <button type="submit">Salir (<?= e($_SESSION["usuario_email"]) ?>)</button>
        </form>
    <?php else: ?>
        <a href="login.php">Entrar</a>
        <a href="registro.php">Crear cuenta</a>
    <?php endif; ?>
</nav>
