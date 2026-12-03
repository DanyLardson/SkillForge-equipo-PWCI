<?php
session_start();
require_once '../config/Database.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) { http_response_code(401); exit; }

$database = new Database();
$db = $database->connect();
$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'DELETE') {
    $id = $_GET['id'] ?? null;
    $stmt = $db->prepare("DELETE FROM comentarios WHERE id = :id AND usuario_id = :u");
    $stmt->execute([':id' => $id, ':u' => $_SESSION['usuario_id']]);
    echo json_encode(["success" => true]);
} elseif ($metodo === 'PUT') {
    $data = json_decode(file_get_contents("php://input"), true);
    $stmt = $db->prepare("UPDATE comentarios SET comentario = :c, calificacion = :cal WHERE id = :id AND usuario_id = :u");
    $stmt->execute([':c' => $data['comentario'], ':cal' => $data['calificacion'], ':id' => $data['id'], ':u' => $_SESSION['usuario_id']]);
    echo json_encode(["success" => true]);
}
?>