<?php

declare(strict_types=1);

/**
 * Módulo de moderación y reportes (design.md §3) — parte pública
 * Registra reportes comunitarios validando la unicidad del visitante por token anónimo.
 *
 * Endpoint declarado: POST api/reports.php
 * Entrada declarada:  { comment_id: int, session_token: string }
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

/**
 * Registra un reporte de un comentario para un token de sesión anónimo.
 *
 * Reglas asociadas: RN-004 (umbral de 3 reportes), RN-006/D-01 (unicidad por token),
 * D-01 (PDO sentencias preparadas).
 *
 * @param array $input
 * @return array
 */
function report_create(array $input): array
{
    $commentId = isset($input['comment_id']) ? (int)$input['comment_id'] : 0;
    $sessionToken = isset($input['session_token']) ? trim((string)$input['session_token']) : '';

    if ($commentId <= 0) {
        return [
            'status' => 400,
            'body' => ['success' => false, 'error' => 'El id del comentario a reportar es obligatorio.']
        ];
    }

    if ($sessionToken === '' || mb_strlen($sessionToken, 'UTF-8') > 64) {
        return [
            'status' => 400,
            'body' => ['success' => false, 'error' => 'El token de sesión anónimo es inválido o no fue provisto (D-01).']
        ];
    }

    $pdo = db();

    // Verificar existencia del comentario
    $checkComment = $pdo->prepare('SELECT id, report_count FROM comments WHERE id = :comment_id');
    $checkComment->execute([':comment_id' => $commentId]);
    $comment = $checkComment->fetch(PDO::FETCH_ASSOC);

    if (!$comment) {
        return [
            'status' => 404,
            'body' => ['success' => false, 'error' => 'El comentario especificado no existe.']
        ];
    }

    // RN-006 / D-01: Verificar si el token ya reportó este comentario
    $checkReport = $pdo->prepare('
        SELECT id FROM reports 
        WHERE comment_id = :comment_id AND session_token = :session_token
        LIMIT 1
    ');
    $checkReport->execute([
        ':comment_id' => $commentId,
        ':session_token' => $sessionToken,
    ]);

    if ($checkReport->fetch()) {
        return [
            'status' => 409, // Conflict: Ya reportado
            'body' => [
                'success' => false, 
                'error' => 'Ya has emitido un reporte para este comentario (RN-006).',
                'report_count' => (int)$comment['report_count']
            ]
        ];
    }

    // Insertar reporte en tabla reports
    $insertStmt = $pdo->prepare('
        INSERT INTO reports (comment_id, session_token)
        VALUES (:comment_id, :session_token)
    ');
    $insertStmt->execute([
        ':comment_id' => $commentId,
        ':session_token' => $sessionToken,
    ]);

    // Incrementar contador en tabla comments
    $updateStmt = $pdo->prepare('
        UPDATE comments 
        SET report_count = report_count + 1 
        WHERE id = :comment_id
    ');
    $updateStmt->execute([':comment_id' => $commentId]);

    $newCount = (int)$comment['report_count'] + 1;

    // RN-004: Escalar a revisión crítica al alcanzar 3 reportes, pero NO ocultar automáticamente
    $isCritical = ($newCount >= 3);

    return [
        'status' => 200,
        'body' => [
            'success' => true,
            'data' => [
                'comment_id' => $commentId,
                'report_count' => $newCount,
                'is_critical' => $isCritical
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

    $result = report_create($data);
    http_response_code($result['status']);
    echo json_encode($result['body']);
}
