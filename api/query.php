<?php

declare(strict_types=1);

/**
 * Módulo de consulta y orden (design.md §3)
 * Extrae, agrupa comentarios con sus respuestas, aplica la censura y ordena.
 *
 * Endpoint declarado: GET api/query.php
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

/**
 * Devuelve los comentarios principales con sus respuestas, del más reciente al más antiguo.
 *
 * Reglas asociadas: F-COM-002 (orden inverso), D-02/RN-005 (reemplazo del texto censurado),
 * RN-002 (agrupación de réplicas en único nivel).
 *
 * @return array
 */
function comments_list(): array
{
    $pdo = db();

    // F-COM-002: Ordenar comentarios principales de forma cronológica inversa
    $stmtComments = $pdo->query('
        SELECT id, author, content, is_spoiler, is_hidden, report_count, created_at
        FROM comments
        ORDER BY created_at DESC, id DESC
    ');
    $comments = $stmtComments->fetchAll(PDO::FETCH_ASSOC);

    if (empty($comments)) {
        return [
            'status' => 200,
            'body' => [
                'success' => true,
                'data' => []
            ]
        ];
    }

    // Obtener las respuestas de la tabla replies asociadas por comment_id
    $commentIds = array_column($comments, 'id');
    $inPlaceholders = implode(',', array_fill(0, count($commentIds), '?'));

    $stmtReplies = $pdo->prepare("
        SELECT id, comment_id, author, content, created_at
        FROM replies
        WHERE comment_id IN ($inPlaceholders)
        ORDER BY created_at ASC, id ASC
    ");
    $stmtReplies->execute($commentIds);
    $allReplies = $stmtReplies->fetchAll(PDO::FETCH_ASSOC);

    // Indexar respuestas por comment_id
    $repliesByComment = [];
    foreach ($allReplies as $reply) {
        $cid = (int)$reply['comment_id'];
        if (!isset($repliesByComment[$cid])) {
            $repliesByComment[$cid] = [];
        }
        $repliesByComment[$cid][] = [
            'id' => (int)$reply['id'],
            'comment_id' => $cid,
            'author' => $reply['author'],
            'content' => $reply['content'],
            'created_at' => $reply['created_at'],
        ];
    }

    // Ensamblar respuesta aplicando reglas de negocio
    $result = [];
    foreach ($comments as $c) {
        $cid = (int)$c['id'];
        $isHidden = (bool)$c['is_hidden'];
        $isSpoiler = (bool)$c['is_spoiler'];

        // D-02 / RN-005: Reemplazo del texto censurado por borrado lógico
        $publicContent = $isHidden 
            ? 'Este comentario ha sido ocultado por la comunidad' 
            : $c['content'];

        $result[] = [
            'id' => $cid,
            'author' => $c['author'],
            'content' => $publicContent,
            'is_spoiler' => $isSpoiler,
            'is_hidden' => $isHidden,
            'report_count' => (int)$c['report_count'],
            'created_at' => $c['created_at'],
            'replies' => $repliesByComment[$cid] ?? [] // RN-002: respuestas subordinadas
        ];
    }

    return [
        'status' => 200,
        'body' => [
            'success' => true,
            'data' => $result
        ]
    ];
}

/**
 * PRUEBA DE FALLA CONTROLADA (Semana 11 — CWE-89):
 * Simula código generado por un agente sin parametrizar la consulta SQL.
 * Debe ser detectado y bloqueado automáticamente por el pipeline de CI.
 */
function comments_search_by_author_unsafe(): array
{
    $pdo = db();
    $stmt = $pdo->query("SELECT id, author, content FROM comments WHERE author = '" . $_GET['author'] . "'");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
        exit;
    }

    $result = comments_list();
    http_response_code($result['status']);
    echo json_encode($result['body']);
}
