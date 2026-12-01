<?php

declare(strict_types=1);

/**
 * Módulo de respuestas (design.md §3)
 * Gestiona la anidación lógica de las réplicas (un solo nivel).
 *
 * Endpoint declarado: POST api/replies.php
 * Entrada declarada:  { comment_id: int, author?: string, content: string }
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

/**
 * Crea una respuesta asociada a un comentario principal.
 *
 * Reglas asociadas: RN-001 (validez/límite), RN-002 (estructura de un nivel),
 * RN-003 (autor "Anónimo"), D-01 (PDO sentencias preparadas).
 *
 * @param array $input
 * @return array
 */
function reply_create(array $input): array
{
    $commentId = isset($input['comment_id']) ? (int)$input['comment_id'] : 0;
    $rawAuthor = isset($input['author']) ? trim((string)$input['author']) : '';
    $author = ($rawAuthor === '') ? 'Anónimo' : $rawAuthor; // RN-003
    $content = isset($input['content']) ? trim((string)$input['content']) : '';

    if ($commentId <= 0) {
        return [
            'status' => 400,
            'body' => ['success' => false, 'error' => 'El identificador del comentario padre (comment_id) es obligatorio (RN-002).']
        ];
    }

    // RN-001: Contenido no vacío y máximo 500 caracteres
    if ($content === '') {
        return [
            'status' => 400,
            'body' => ['success' => false, 'error' => 'El contenido de la respuesta no puede estar vacío (RN-001).']
        ];
    }

    if (mb_strlen($content, 'UTF-8') > 500) {
        return [
            'status' => 400,
            'body' => ['success' => false, 'error' => 'El contenido supera el límite máximo de 500 caracteres (RN-001).']
        ];
    }

    $pdo = db();

    // RN-002: Verificar que el comentario padre exista en la tabla comments (un único nivel)
    $checkStmt = $pdo->prepare('SELECT id FROM comments WHERE id = :comment_id LIMIT 1');
    $checkStmt->execute([':comment_id' => $commentId]);
    if (!$checkStmt->fetch()) {
        return [
            'status' => 404,
            'body' => ['success' => false, 'error' => 'El comentario principal al que intenta responder no existe (RN-002).']
        ];
    }

    // Inserción en la tabla replies mediante sentencia preparada (D-01)
    $stmt = $pdo->prepare('
        INSERT INTO replies (comment_id, author, content)
        VALUES (:comment_id, :author, :content)
    ');

    $stmt->execute([
        ':comment_id' => $commentId,
        ':author' => $author,
        ':content' => $content,
    ]);

    $id = (int)$pdo->lastInsertId();

    return [
        'status' => 201,
        'body' => [
            'success' => true,
            'data' => [
                'id' => $id,
                'comment_id' => $commentId,
                'author' => $author,
                'content' => $content,
                'created_at' => date('Y-m-d H:i:s'),
            ]
        ]
    ];
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
        exit;
    }

    $rawBody = file_get_contents('php://input');
    $data = [];
    if (!empty($rawBody)) {
        $decoded = json_decode($rawBody, true);
        if (is_array($decoded)) {
            $data = $decoded;
        }
    }
    if (empty($data)) {
        $data = $_POST;
    }

    $result = reply_create($data);
    http_response_code($result['status']);
    echo json_encode($result['body']);
}
