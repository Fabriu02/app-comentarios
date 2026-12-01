<?php

declare(strict_types=1);

/**
 * Módulo de moderación — operación interna (design.md · D-03).
 *
 * NO es un endpoint web público: se ejecuta desde el entorno del servidor o por consola.
 * Aplica el borrado lógico (RN-005 / D-02) conservando el registro original.
 *
 * Uso: php console/moderate.php --id=<comment_id>
 */

require_once __DIR__ . '/../api/db.php';

/**
 * Marca un comentario como oculto (borrado lógico) y reemplaza su vista pública
 * por el aviso oficial de censura.
 *
 * @param int $commentId
 * @return bool
 */
function moderate_hide(int $commentId): bool
{
    $pdo = db();
    $stmt = $pdo->prepare('UPDATE comments SET is_hidden = 1 WHERE id = :id');
    $stmt->execute([':id' => $commentId]);
    return $stmt->rowCount() > 0;
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    // Verificación de ejecución por CLI
    if (php_sapi_name() !== 'cli') {
        http_response_code(403);
        echo "Operación denegada: esta herramienta es de uso exclusivo por consola del servidor (D-03).\n";
        exit(1);
    }

    $options = getopt('', ['id:']);
    $id = $options['id'] ?? null;

    if ($id === null || !ctype_digit((string) $id)) {
        fwrite(STDERR, "Uso: php console/moderate.php --id=<comment_id>\n");
        exit(1);
    }

    $commentId = (int)$id;
    $ok = moderate_hide($commentId);

    if ($ok) {
        echo "Comentario #{$commentId} censurado exitosamente mediante borrado lógico (is_hidden = 1).\n";
        exit(0);
    } else {
        fwrite(STDERR, "No se encontró el comentario #{$commentId} o ya se encontraba oculto.\n");
        exit(1);
    }
}
