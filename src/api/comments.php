<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    // Auto-migrate to add parent_id if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE comments ADD COLUMN parent_id INT DEFAULT NULL, ADD CONSTRAINT fk_parent FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE");
    } catch (PDOException $e) {
        // Ignorar error si la columna ya existe
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos']);
    exit;
}

switch ($method) {
    case 'GET':
        getComments($pdo);
        break;
    case 'POST':
        createComment($pdo);
        break;
    case 'DELETE':
        deleteComment($pdo);
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
}

function getComments($pdo) {
    try {
        $stmt = $pdo->query("SELECT id, parent_id, author, content, created_at FROM comments ORDER BY created_at ASC");
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'comments' => $comments]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Error al obtener comentarios: ' . $e->getMessage()]);
    }
}

function createComment($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (empty($input['author']) || empty($input['content'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Nombre y contenido son requeridos']);
        return;
    }
    
    $author = trim($input['author']);
    $content = trim($input['content']);
    $parent_id = isset($input['parent_id']) && is_numeric($input['parent_id']) ? (int)$input['parent_id'] : null;
    
    if (strlen($author) > 100 || strlen($content) > 1000) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Datos exceden el límite permitido']);
        return;
    }
    
    $stmt = $pdo->prepare("INSERT INTO comments (parent_id, author, content, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$parent_id, $author, $content]);
    
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
}

function deleteComment($pdo) {
    $id = $_GET['id'] ?? null;
    
    if (!$id || !is_numeric($id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID inválido']);
        return;
    }
    
    $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true]);
}
