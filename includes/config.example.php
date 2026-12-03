<?php
// PLANTILLA de configuración (esta SÍ se sube a GitHub).
// Copia este archivo como "config.php" y rellena tus datos.
// config.php está en .gitignore: NUNCA subas contraseñas ni claves.
//
// También puedes usar variables de entorno (SCOUTFIT_DB_HOST, etc.):
// si existen, tienen prioridad sobre lo que pongas aquí.

return [
    // --- Base de datos ---
    "db_host" => "localhost",
    "db_user" => "scoutfit",          // NO uses root en producción
    "db_pass" => "cambia-esta-clave",
    "db_name" => "scouting_db",

    // --- API-Football (opcional, solo para importar datos) ---
    "api_football_key"  => "",
    "api_football_host" => "v3.football.api-sports.io",

    // --- Entorno ---
    // "produccion" oculta los errores técnicos al usuario.
    "entorno" => "produccion",

    // Pon true si la web va por HTTPS (en producción, siempre).
    "https" => true,
];
