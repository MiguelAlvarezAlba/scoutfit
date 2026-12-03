<?php
// Consultas que usan varias páginas (compatibilidad y mejores fichajes).
// Todas reciben la cuenta: nunca se mezclan datos de clubes distintos.

// Club con el valor medio de su plantilla (lo necesita el motor para la nota de "Nivel")
function cargarClub($conexion, $idEquipo, $cuenta) {
    $stmt = $conexion->prepare(
        "SELECT e.*,
                (SELECT IFNULL(AVG(j.valor_mercado), 0) FROM jugadores j
                 WHERE j.id_equipo = e.id_equipo AND j.id_cuenta = e.id_cuenta) AS valor_medio_plantilla
         FROM equipos e WHERE e.id_equipo = ? AND e.id_cuenta = ?"
    );
    $stmt->bind_param("ii", $idEquipo, $cuenta);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Un jugador con su edad calculada
function cargarJugador($conexion, $idJugador, $cuenta) {
    $stmt = $conexion->prepare(
        "SELECT j.*, TIMESTAMPDIFF(YEAR, j.fecha_nac, CURDATE()) AS edad
         FROM jugadores j WHERE j.id_jugador = ? AND j.id_cuenta = ?"
    );
    $stmt->bind_param("ii", $idJugador, $cuenta);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Lista id + nombre para los desplegables
function listaSimple($conexion, $tabla, $cuenta) {
    $tablas = ["equipos" => "id_equipo", "jugadores" => "id_jugador"];   // lista blanca
    $idCol = $tablas[$tabla];
    $stmt = $conexion->prepare("SELECT $idCol AS id, nombre FROM $tabla WHERE id_cuenta = ? ORDER BY nombre");
    $stmt->bind_param("i", $cuenta);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
