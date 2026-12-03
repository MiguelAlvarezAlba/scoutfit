<?php
// Da de alta un club cliente (cuenta) con su primer usuario administrador.
// Solo se ejecuta desde la terminal del servidor, nunca desde el navegador.
//
//   php scripts/crear_cuenta.php "AD Villaviciosa de Odón" admin@club.es suscripcion 2027-01-31
//
// Planes: prueba | suscripcion | licencia
// Fecha (opcional): hasta cuándo está pagada la suscripción o el mantenimiento.
// La contraseña se pide por teclado (no queda en el historial).

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}

require __DIR__ . "/../includes/conexion.php";

[$_, $nombre, $email, $plan, $pagadoHasta] = array_pad($argv, 5, null);

if (!$nombre || !$email) {
    fwrite(STDERR, "Uso: php scripts/crear_cuenta.php \"Nombre del club\" email-admin [plan] [pagado_hasta AAAA-MM-DD]\n");
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Email no válido.\n");
    exit(1);
}
$plan = in_array($plan, ["prueba", "suscripcion", "licencia"], true) ? $plan : "prueba";
if ($pagadoHasta !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $pagadoHasta)) {
    fwrite(STDERR, "La fecha debe ir en formato AAAA-MM-DD.\n");
    exit(1);
}

$password = getenv("SCOUTFIT_PASSWORD") ?: null;
if (!$password) {
    echo "Contraseña para $email (mín. 10 caracteres): ";
    if (DIRECTORY_SEPARATOR === "/") system("stty -echo");
    $password = trim(fgets(STDIN));
    if (DIRECTORY_SEPARATOR === "/") system("stty echo");
    echo "\n";
}
if (strlen($password) < 10) {
    fwrite(STDERR, "La contraseña debe tener al menos 10 caracteres.\n");
    exit(1);
}

$conexion->begin_transaction();
try {
    $stmt = $conexion->prepare("INSERT INTO cuentas (nombre, plan, pagado_hasta) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $nombre, $plan, $pagadoHasta);
    $stmt->execute();
    $idCuenta = $conexion->insert_id;

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conexion->prepare("INSERT INTO usuarios (id_cuenta, email, password, rol) VALUES (?, ?, ?, 'admin')");
    $stmt->bind_param("iss", $idCuenta, $email, $hash);
    $stmt->execute();

    $conexion->commit();
    echo "✅ Cuenta #$idCuenta \"$nombre\" creada ($plan). Admin: $email\n";
} catch (mysqli_sql_exception $ex) {
    $conexion->rollback();
    fwrite(STDERR, "❌ No se pudo crear: " . $ex->getMessage() . "\n");
    exit(1);
}
