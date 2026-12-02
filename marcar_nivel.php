<?php
session_start();
require_once 'modelos/Curso.php';
require_once 'core/Auth.php';
Auth::check();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $curso_id = $_POST['curso_id'];
    $nivel_id = $_POST['nivel_id'];
    $usuario_id = $_SESSION['usuario_id'];

    $modelo = new Curso();
    $modelo->marcarNivelCompletado($usuario_id, $curso_id, $nivel_id);
    
    // Verificamos si ya termino todo el curso para actualizar el estatus
    $modelo->verificarCursoCompletado($usuario_id, $curso_id);

    header("Location: detallesCurso.php?id=" . $curso_id);
    exit;
}
?>