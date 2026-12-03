<?php

$central = new mysqli("localhost", "root", "", "scoutfit_central");

if ($central->connect_error) {
    die("Error de conexión: " . $central->connect_error);
}
$central->set_charset("utf8mb4");