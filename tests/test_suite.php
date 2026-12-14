<?php

declare(strict_types=1);

require_once __DIR__ . '/../api/db.php';
require_once __DIR__ . '/../api/comments.php';
require_once __DIR__ . '/../api/replies.php';
require_once __DIR__ . '/../api/query.php';
require_once __DIR__ . '/../api/reports.php';
require_once __DIR__ . '/../console/moderate.php';

echo "=== INICIANDO SUITE DE PRUEBAS AUTOMATIZADAS ===\n\n";

$pdo = db();

// 1. Probar comment_create
echo "[TEST 1] Crear comentario principal válido: ";
$res1 = comment_create([
    'author' => 'Tester',
    'content' => 'Comentario de prueba automatizada',
    'is_spoiler' => 0
]);
assert($res1['status'] === 201, "Falló status 201");
$commentId = $res1['body']['data']['id'];
echo "OK (ID: $commentId)\n";

echo "[TEST 2] Rechazar comentario vacío (RN-001): ";
$res2 = comment_create(['content' => '   ']);
assert($res2['status'] === 400, "Falló rechazo de vacío");
echo "OK (400 Bad Request recibido)\n";

echo "[TEST 3] Rechazar comentario > 500 caracteres (RN-001): ";
$res3 = comment_create(['content' => str_repeat('a', 501)]);
assert($res3['status'] === 400, "Falló rechazo de longitud");
echo "OK (400 Bad Request recibido)\n";

echo "[TEST 4] Autor 'Anónimo' por defecto (RN-003): ";
$res4 = comment_create(['author' => '', 'content' => 'Comentario sin autor explícito']);
assert($res4['body']['data']['author'] === 'Anónimo', "Falló autor por defecto");
echo "OK (Autor: Anónimo)\n";

// 2. Probar reply_create
echo "[TEST 5] Crear respuesta válida asociada a comment_id (RN-002 / F-RES-001): ";
$res5 = reply_create([
    'comment_id' => $commentId,
    'author' => 'Respondedor',
    'content' => 'Esta es una respuesta directa al comentario principal'
]);
assert($res5['status'] === 201, "Falló status 201 de respuesta");
$replyId = $res5['body']['data']['id'];
echo "OK (Reply ID: $replyId, comment_id: $commentId)\n";

echo "[TEST 6] Rechazar respuesta a comentario inexistente (RN-002): ";
$res6 = reply_create(['comment_id' => 999999, 'content' => 'Respuesta huérfana']);
assert($res6['status'] === 404, "Falló rechazo de comentario inexistente");
echo "OK (404 Not Found recibido)\n";

echo "[TEST 7] Rechazar respuesta vacía (RN-001): ";
$res7 = reply_create(['comment_id' => $commentId, 'content' => '']);
assert($res7['status'] === 400, "Falló rechazo de respuesta vacía");
echo "OK (400 Bad Request recibido)\n";

echo "[TEST 8] Rechazar respuesta > 500 caracteres (RN-001): ";
$res8 = reply_create(['comment_id' => $commentId, 'content' => str_repeat('r', 501)]);
assert($res8['status'] === 400, "Falló rechazo de longitud de respuesta");
echo "OK (400 Bad Request recibido)\n";

// 3. Probar comments_list (query.php)
echo "[TEST 9] Consulta y anidación jerárquica de respuestas (F-RES-001/CA-1): ";
$res9 = comments_list();
assert($res9['status'] === 200, "Falló status 200 de query");
$found = false;
foreach ($res9['body']['data'] as $c) {
    if ($c['id'] === $commentId) {
        $found = true;
        assert(count($c['replies']) >= 1, "No tiene réplicas anidadas");
        assert($c['replies'][0]['id'] === $replyId, "El ID de la réplica no coincide");
        break;
    }
}
assert($found, "No se encontró el comentario en la lista");
echo "OK (Comentario #$commentId tiene sus respuestas anidadas en replies[])\n";

// 4. Probar report_create (reports.php)
echo "[TEST 10] Emitir reporte con token único (RN-006): ";
$token = 'tok_test_' . uniqid();
$res10 = report_create(['comment_id' => $commentId, 'session_token' => $token]);
assert($res10['status'] === 200, "Falló reporte");
echo "OK (Reporte registrado)\n";

echo "[TEST 11] Rechazar reporte duplicado del mismo token (RN-006): ";
$res11 = report_create(['comment_id' => $commentId, 'session_token' => $token]);
assert($res11['status'] === 409, "Falló rechazo de reporte duplicado");
echo "OK (409 Conflict recibido)\n";

echo "[TEST 12] Umbral de 3 reportes escala sin ocultar automáticamente (RN-004): ";
$res12a = report_create(['comment_id' => $commentId, 'session_token' => 'tok_test_' . uniqid()]);
$res12b = report_create(['comment_id' => $commentId, 'session_token' => 'tok_test_' . uniqid()]);
assert($res12a['status'] === 200 && $res12b['status'] === 200, "Falló registro del 2° o 3° reporte");
$listAfterReports = comments_list();
$checkedRn004 = false;
foreach ($listAfterReports['body']['data'] as $c) {
    if ($c['id'] === $commentId) {
        assert((int)$c['report_count'] >= 3, "No alcanzó el umbral de 3 reportes");
        assert($c['is_hidden'] === false, "RN-004 violado: no debe ocultarse automáticamente al llegar a 3 reportes");
        $checkedRn004 = true;
        break;
    }
}
assert($checkedRn004, "No se encontró el comentario tras los 3 reportes");
echo "OK (report_count >= 3 e is_hidden sigue en false)\n";

// 5. Probar borrado lógico de moderación (console/moderate.php)
echo "[TEST 13] Borrado lógico y reemplazo de censura (RN-005 / D-02): ";
$ok = moderate_hide($commentId);
assert($ok === true, "Falló moderate_hide");
$res13 = comments_list();
$hiddenContent = '';
foreach ($res13['body']['data'] as $c) {
    if ($c['id'] === $commentId) {
        $hiddenContent = $c['content'];
        assert($c['is_hidden'] === true, "is_hidden no es true");
        break;
    }
}
assert($hiddenContent === 'Este comentario ha sido ocultado por la comunidad', "No se reemplazó el texto por el aviso oficial");
echo "OK (Texto reemplazado por: '$hiddenContent')\n";

echo "\n>>> TODAS LAS PRUEBAS AUTOMATIZADAS PASARON EXITOSAMENTE (13/13) <<<\n";
