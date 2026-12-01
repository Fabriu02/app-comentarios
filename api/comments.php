<?php

declare(strict_types=1);

/**
 * Módulo de comentarios (design.md §3)
 * Recibe, valida y persiste comentarios principales.
 *
 * Endpoint declarado: POST api/comments.php
 * Entrada declarada:  { author?: string, content: string, is_spoiler?: bool }
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

/**
 * Crea un comentario principal.
 *
 * Reglas asociadas: RN-001 (validez/límite), RN-003 (autor "Anónimo"), F-COM-003 (spoiler).
 *
 * @param array $input
 * @return array
 */
function comment_create(array $input): array
{
    $rawAuthor = isset($input['author']) ? trim((string)$input['author']) : '';
    $author = ($rawAuthor === '') ? 'Anónimo' : $rawAuthor; // RN-003
    $content = isset($input['content']) ? trim((string)$input['content']) : '';
    $isSpoiler = !empty($input['is_spoiler']) ? 1 : 0; // F-COM-003

    // RN-001: Rechazar contenido vacío o mayor a 500 caracteres
    if ($content === '') {
        return [
            'status' => 400,
            'body' => ['success' => false, 'error' => 'El contenido del comentario no puede estar vacío (RN-001).']
        ];
    }

    if (mb_strlen($content, 'UTF-8') > 500) {
        return [
            'status' => 400,
            'body' => ['success' => false, 'error' => 'El contenido supera el límite máximo de 500 caracteres (RN-001).']
        ];
    }

    $pdo = db();
    $stmt = $pdo->prepare('
        INSERT INTO comments (author, content, is_spoiler, is_hidden, report_count)
        VALUES (:author, :content, :is_spoiler, 0, 0)
    ');

    $stmt->execute([
        ':author' => $author,
        ':content' => $content,
        ':is_spoiler' => $isSpoiler,
    ]);

    $id = (int)$pdo->lastInsertId();

    return [
        'status' => 201,
        'body' => [
            'success' => true,
            'data' => [
                'id' => $id,
                'author' => $author,
                'content' => $content,
                'is_spoiler' => (bool)$isSpoiler,
                'is_hidden' => false,
                'report_count' => 0,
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

    // Soporta tanto JSON en raw input como multipart / x-www-form-urlencoded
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

    $result = comment_create($data);
    http_response_code($result['status']);
    echo json_encode($result['body']);
}
