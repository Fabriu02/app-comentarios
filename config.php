<?php

// Configuración de base de datos — admite variables de entorno para evitar credenciales expuestas
define('DB_HOST', getenv('DB_HOST') !== false ? (string)getenv('DB_HOST') : '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') !== false ? (string)getenv('DB_PORT') : '3307');
define('DB_NAME', getenv('DB_NAME') !== false ? (string)getenv('DB_NAME') : 'app_comentarios');
define('DB_USER', getenv('DB_USER') !== false ? (string)getenv('DB_USER') : 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '');
