<?php
//API REST Completa, ya con lo del MySQL

session_start();
require_once '../config/Database.php';
require_once '../modelos/Curso.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

$database = new Database();
$db = $database->connect();

if (!$db) {
    http_response_code(500);
    echo json_encode(["error" => "error de conexion a la BD", "codigo" => 500]);
    exit;
}

$metodo = $_SERVER['REQUEST_METHOD'];
$id = null;

if (isset($_GET['id'])) {
    if (
        !is_string($_GET['id']) ||
        !ctype_digit($_GET['id']) ||
        (int)$_GET['id'] < 1
    ) {
        http_response_code(400);
        echo json_encode([
            "error" => "el ID debe ser un numero entero positivo",
            "codigo" => 400
        ]);
        exit;
    }

    $id = (int)$_GET['id'];
}

//middleware autorizacion 
if (in_array($metodo, ['POST', 'PUT', 'DELETE'])) {
    //verifica si inicio sesion
    if (!isset($_SESSION['usuario_id'])) {
        http_response_code(401);
        echo json_encode(["error" => "No has iniciado sesion", "codigo" => 401]);
        exit;
    }
    
    //revisamos que el admin sea admin o instructor
    if ($_SESSION['usuario_rol'] !== 'admin' && $_SESSION['usuario_rol'] !== 'instructor') {
        http_response_code(403); 
        echo json_encode(["error" => "No tienes permisos para realizar esta accion", "codigo" => 403]);
        exit;
    }
}

switch ($metodo) {
    case 'GET':
        if ($id) {
            $stmt = $db->prepare("SELECT * FROM cursos WHERE id = :id AND activo = 1");
            $stmt->execute([':id' => $id]);
            $curso = $stmt->fetch();
            if ($curso) {
                http_response_code(200);
                echo json_encode($curso);
            } else {
                http_response_code(404);
                echo json_encode(["error" => "curso no encontrado", "codigo" => 404]);
            }
        } else {
            $modelo = new Curso();
            $cursos = $modelo->obtenerTodos();

            http_response_code(200);
            echo json_encode(["total" => count($cursos), "cursos" => $cursos]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (empty($data['titulo']) || !isset($data['precio'])) {
            http_response_code(400);
            echo json_encode(["error" => "el titulo y el precio son obligatorios", "codigo" => 400]);
            exit;
        }
        
        //bro corregi esto para que guarde el id que es, porque solo guardaba el id 1
        $instructor_id = $_SESSION['usuario_id']; 

        $stmt = $db->prepare("INSERT INTO cursos (titulo, descripcion, categoria, precio, imagen, instructor_id) VALUES (:titulo, :desc, :cat, :precio, :img, :instructor_id)");
        $stmt->execute([
            ':titulo' => $data['titulo'],
            ':desc' => $data['descripcion'] ?? 'sin descripcion',
            ':cat' => $data['categoria'] ?? 'General',
            ':precio' => $data['precio'],
            ':img' => $data['imagen'] ?? 'https://via.placeholder.com/300',
            ':instructor_id' => $instructor_id 
        ]);
        http_response_code(201); 
        echo json_encode(["mensaje" => "curso creado exitosamente", "id" => $db->lastInsertId()]);
        break;

     case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(["error" => "se requiere un ID en la URL", "codigo" => 400]);
            exit;
        }
        $data = json_decode(file_get_contents("php://input"), true);
        
        //verifica si existe
        $check = $db->prepare("SELECT id FROM cursos WHERE id = :id");
        $check->execute([':id' => $id]);
        if (!$check->fetch()) {
            http_response_code(404);
            echo json_encode(["error" => "curso no encontrado", "codigo" => 404]);
            exit;
        }

        //actualiza todos los campos 
        $stmt = $db->prepare("UPDATE cursos SET titulo = :titulo, descripcion = :desc, categoria = :cat, precio = :precio, imagen = :img WHERE id = :id");
        $stmt->execute([
            ':titulo' => $data['titulo'],
            ':desc' => $data['descripcion'] ?? '',
            ':cat' => $data['categoria'] ?? 'General',
            ':precio' => $data['precio'],
            ':img' => $data['imagen'] ?? '',
            ':id' => $id
        ]);
        http_response_code(200);
        echo json_encode(["mensaje" => "curso actualizado correctamente"]);
        break;

     case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(["error" => "se requiere un ID en la URL", "codigo" => 400]);
            exit;
        }

        //verifica que el curso exista y pertenezca al usuario
        $check = $db->prepare("SELECT id, instructor_id, activo FROM cursos WHERE id = :id");
        $check->execute([':id' => $id]);
        $curso = $check->fetch(PDO::FETCH_ASSOC);

        if (!$curso) {
            http_response_code(404);
            echo json_encode(["error" => "curso no encontrado", "codigo" => 404]);
            exit;
        }

        //verifica que el usuario sea el creador del curso
        if ((int)$curso['instructor_id'] !== (int)$_SESSION['usuario_id']) {
            http_response_code(403);
            echo json_encode(["error" => "No tienes permiso para dar de baja este curso", "codigo" => 403]);
            exit;
        }

        //evita dar de baja un curso que ya está inactivo
        if ((int)$curso['activo'] === 0) {
            http_response_code(400);
            echo json_encode(["error" => "El curso ya está dado de baja", "codigo" => 400]);
            exit;
        }

        //baja logica del curso
        $stmt = $db->prepare("UPDATE cursos SET activo = 0 WHERE id = :id");
        $stmt->execute([':id' => $id]);

        http_response_code(200);
        echo json_encode(["mensaje" => "Curso dado de baja exitosamente"]);
        break;
}