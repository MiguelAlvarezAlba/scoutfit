<?php
ini_set("display_errors", "0");   // no mostrar errores al usuario
ini_set("log_errors", "1");       // pero sí guardarlos en el log
error_reporting(E_ALL);
// Arranca la sesión (debe ir SIEMPRE antes de imprimir nada en la página)
session_start();

// ¿Hay alguien logueado ahora mismo?
function estaLogueado() {
    return isset($_SESSION["usuario_id"]) && isset($_SESSION["bd"]);
}

// Protege una página: si no has iniciado sesión, te manda al login
function requerirLogin() {
    if (!estaLogueado()) {
        header("Location: login.php");
        exit;
    }
}
// Solo el admin del club puede entrar (si no, a la portada)
function requerirAdmin() {
    requerirLogin();
    if ($_SESSION["usuario_rol"] != "admin") {
        header("Location: index.php");
        exit;
    }
}

function tokenCsrf() {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function comprobarCsrf() {
    if (!hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
        die("Petición no válida");
    }
}
