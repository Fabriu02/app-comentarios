<?php

// Configuración de base de datos del código legado de Semana 1.
// Se conserva el archivo como evidencia, pero sin credenciales fijas en el repositorio.
define('DB_HOST', getenv('DB_HOST') !== false ? (string)getenv('DB_HOST') : 'localhost');
define('DB_NAME', getenv('DB_NAME') !== false ? (string)getenv('DB_NAME') : 'app_comentarios');
define('DB_USER', getenv('DB_USER') !== false ? (string)getenv('DB_USER') : 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '');
