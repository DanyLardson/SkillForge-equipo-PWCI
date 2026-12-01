<?php
session_start();
require_once '../config/Database.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "No hay sesión"]);
    exit;
}

$data = $_POST; 

if (empty($data['curso_id']) || empty($data['monto'])) {
    http_response_code(400);
    echo json_encode(["error" => "Faltan datos"]);
    exit;
}

$database = new Database();
$db = $database->connect();

try {
    //evita que te puedas inscribir mas de una vez a un curso  
    $check = $db->prepare("SELECT id FROM inscripciones WHERE usuario_id = :u AND curso_id = :c");
    $check->execute([':u' => $_SESSION['usuario_id'], ':c' => $data['curso_id']]);
    if ($check->fetch()) {
        echo json_encode(["success" => true, "mensaje" => "Ya estabas inscrito"]);
        exit;
    }

    $query = "INSERT INTO inscripciones (usuario_id, curso_id, monto_pagado, metodo_pago) VALUES (:usuario_id, :curso_id, :monto, 'PayPal')";
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':usuario_id' => $_SESSION['usuario_id'],
        ':curso_id' => $data['curso_id'],
        ':monto' => $data['monto']
    ]);
    
    http_response_code(201);
    echo json_encode(["success" => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>