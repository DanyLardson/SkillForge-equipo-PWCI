<?php
session_start();
require_once '../config/Database.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "No hay sesión"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['nombre']) || empty($data['email'])) {
    http_response_code(400);
    echo json_encode(["error" => "El nombre y el correo son obligatorios"]);
    exit;
}

$database = new Database();
$db = $database->connect();

try {
    // 1. Primero, consultamos los datos actuales del usuario para no borrar lo que no cambió
    $stmt = $db->prepare("SELECT genero, fecha_nacimiento, password FROM usuarios WHERE id = :id");
    $stmt->execute([':id' => $_SESSION['usuario_id']]);
    $usuarioActual = $stmt->fetch(PDO::FETCH_ASSOC);

    // 2. Definimos qué valores actualizar
    $nombre = $data['nombre'];
    $email = $data['email'];
    
    // Si el usuario envió un género, lo actualizamos; si no, dejamos el actual.
    $genero = !empty($data['genero']) ? $data['genero'] : $usuarioActual['genero'];
    
    // Si el usuario envió fecha, la actualizamos; si no, dejamos la actual.
    $fechaNac = !empty($data['fechaNacimiento']) ? $data['fechaNacimiento'] : $usuarioActual['fecha_nacimiento'];
    
    // Si el usuario envió avatar (imagen), lo actualizamos.
    $avatar = !empty($data['avatar']) ? $data['avatar'] : null;

    // 3. Preparamos la consulta de actualización
    $query = "UPDATE usuarios SET nombre = :nombre, email = :email, genero = :genero, fecha_nacimiento = :fecha";
    $params = [
        ':nombre' => $nombre,
        ':email' => $email,
        ':genero' => $genero,
        ':fecha' => $fechaNac,
        ':id' => $_SESSION['usuario_id']
    ];

    // Si el avatar no está vacío, actualizamos ese campo.
    if ($avatar) {
        $query .= ", avatar = :avatar";
        $params[':avatar'] = $avatar;
    }

    // Si el usuario escribió una nueva contraseña, la encriptamos y la agregamos
    if (!empty($data['password'])) {
        $query .= ", password = :password";
        $params[':password'] = password_hash($data['password'], PASSWORD_DEFAULT);
    }

    $query .= " WHERE id = :id";

    $stmt = $db->prepare($query);
    $stmt->execute($params);

    $_SESSION['usuario_nombre'] = $nombre;

    echo json_encode(["success" => true, "mensaje" => "Perfil actualizado correctamente"]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Error al actualizar: " . $e->getMessage()]);
}
?>