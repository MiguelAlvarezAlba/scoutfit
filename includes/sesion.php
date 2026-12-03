<?php
// Sesión segura, protección CSRF y datos del usuario/cuenta actual.
// Se incluye en TODAS las páginas antes de imprimir nada.

require_once __DIR__ . "/conexion.php";

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "lifetime" => 0,
        "path"     => "/",
        "secure"   => (bool) configuracion()["https"],
        "httponly" => true,       // JavaScript no puede leer la cookie
        "samesite" => "Lax",      // el navegador no la manda en peticiones de otras webs
    ]);
    session_name("scoutfit_sesion");
    session_start();
}

// Cabeceras de seguridad básicas
if (!headers_sent()) {
    header("X-Frame-Options: DENY");               // nadie puede meter la web en un iframe
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: same-origin");
}

// ---------- Escapar HTML (atajo) ----------
function e($texto) {
    return htmlspecialchars((string) ($texto ?? ""), ENT_QUOTES, "UTF-8");
}

// ---------- Usuario y cuenta ----------
function estaLogueado() {
    return isset($_SESSION["usuario_id"], $_SESSION["cuenta_id"]);
}

// Protege una página: si no has iniciado sesión, te manda al login
function requerirLogin() {
    if (!estaLogueado()) {
        header("Location: login.php");
        exit;
    }
}

// Solo los administradores del club pueden gestionar usuarios, borrar e importar
function esAdmin() {
    return ($_SESSION["usuario_rol"] ?? "") === "admin";
}

function requerirAdmin() {
    requerirLogin();
    if (!esAdmin()) {
        http_response_code(403);
        die("No tienes permiso para hacer esto. Pídeselo al administrador de tu club.");
    }
}

// id de la cuenta (club cliente) del usuario logueado.
// TODAS las consultas filtran por este valor: así un club nunca ve los datos de otro.
function cuentaActual() {
    return (int) ($_SESSION["cuenta_id"] ?? 0);
}

// Inicia sesión de forma segura (nuevo id de sesión = evita fijación de sesión)
function iniciarSesion($usuario, $cuenta) {
    session_regenerate_id(true);
    $_SESSION["usuario_id"]    = (int) $usuario["id_usuario"];
    $_SESSION["usuario_email"] = $usuario["email"];
    $_SESSION["usuario_rol"]   = $usuario["rol"];
    $_SESSION["cuenta_id"]     = (int) $cuenta["id_cuenta"];
    $_SESSION["cuenta_nombre"] = $cuenta["nombre"];
    $_SESSION["csrf"]          = bin2hex(random_bytes(32));
}

function cerrarSesion() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $p = session_get_cookie_params();
        setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
    }
    session_destroy();
}

// ---------- CSRF ----------
function tokenCsrf() {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

// Campo oculto para meter dentro de cada <form method="post">
function campoCsrf() {
    return '<input type="hidden" name="csrf" value="' . e(tokenCsrf()) . '">';
}

// Llamar al principio de cada bloque que procesa un POST
function comprobarCsrf() {
    $enviado = $_POST["csrf"] ?? "";
    if (!is_string($enviado) || !hash_equals(tokenCsrf(), $enviado)) {
        http_response_code(400);
        die("La sesión ha caducado o la petición no es válida. Vuelve atrás y recarga la página.");
    }
}

// ---------- Validación de entrada ----------
function idDeGet($clave = "id") {
    $id = filter_input(INPUT_GET, $clave, FILTER_VALIDATE_INT);
    return ($id && $id > 0) ? $id : 0;
}

// Devuelve $valor si está en la lista permitida; si no, $porDefecto
function enLista($valor, array $permitidos, $porDefecto) {
    return in_array($valor, $permitidos, true) ? $valor : $porDefecto;
}

// Comprueba que un equipo pertenece a la cuenta actual (para no enlazar datos de otro club)
function equipoDeMiCuenta($conexion, $idEquipo) {
    if (!$idEquipo) return false;
    $cuenta = cuentaActual();
    $stmt = $conexion->prepare("SELECT 1 FROM equipos WHERE id_equipo = ? AND id_cuenta = ?");
    $stmt->bind_param("ii", $idEquipo, $cuenta);
    $stmt->execute();
    return (bool) $stmt->get_result()->fetch_row();
}
