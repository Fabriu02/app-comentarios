<?php

declare(strict_types=1);

/**
 * Conexión PDO compartida (infraestructura, sin lógica de negocio).
 * Todas las interacciones con la base relacional dentro de api/ deben usar
 * sentencias preparadas con PDO (regla AGENTS.md).
 */

require_once __DIR__ . '/../config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $portPart = (defined('DB_PORT') && DB_PORT !== '' && stripos(DB_HOST, 'port=') === false)
            ? ';port=' . DB_PORT
            : '';

        $pdo = new PDO(
            'mysql:host=' . DB_HOST . $portPart . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    return $pdo;
}
