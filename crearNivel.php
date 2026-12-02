<?php
session_start();
require_once 'core/Auth.php';
Auth::check('instructor'); 
require_once 'modelos/Curso.php';

$modelo = new Curso();

// Tomamos el ID del curso de la URL
$curso_id = isset($_GET['curso_id']) ? (int)$_GET['curso_id'] : 0;

// Si no hay ID, lo regresamos al inicio
if ($curso_id === 0) {
    header("Location: index.php");
    exit;
}

// Obtenemos la info del curso para mostrar su nombre
$curso = $modelo->obtenerPorId($curso_id);

// Si se envía el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = $_POST['titulo'];
    $video_url = $_POST['video_url'];
    
    // Contamos cuántos niveles tiene el curso para el orden
    $nivelesExistentes = $modelo->obtenerNiveles($curso_id);
    $orden = count($nivelesExistentes) + 1;

    $modelo->crearNivel($curso_id, $titulo, $video_url, $orden);
    header("Location: detallesCurso.php?id=" . $curso_id . "&success_nivel=1");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Agregar Nivel | SkillForge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm" style="background-color: #2c3e50;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold text-white" href="index.php">SkillForge</a>
            <a href="detallesCurso.php?id=<?php echo $curso_id; ?>" class="btn btn-outline-light"><i class="fa-solid fa-arrow-left me-1"></i> Volver al Curso</a>
        </div>
    </nav>

    <div class="container my-5" style="max-width: 600px;">
        <div class="card shadow border-0">
            <div class="card-header text-white bg-primary">
                <h4 class="mb-0">Agregar Nivel: <?php echo htmlspecialchars($curso['titulo']); ?></h4>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <div class="mb-3">
                        <label class="fw-bold">Titulo del Nivel</label>
                        <input type="text" name="titulo" class="form-control" placeholder="Ej. Introducción a PHP" required>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold">URL del Video (YouTube)</label>
                        <input type="url" name="video_url" class="form-control" placeholder="https://www.youtube.com/embed/..." required>
                        <div class="form-text">Usa el enlace de "Insertar" de YouTube (embed).</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold">Guardar Nivel</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>