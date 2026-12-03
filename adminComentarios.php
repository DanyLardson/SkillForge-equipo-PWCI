<?php
require_once 'core/Auth.php';
Auth::check('admin');
require_once 'modelos/Curso.php';
require_once 'config/Database.php';

$database = new Database();
$db = $database->connect();

$modelo = new Curso();
$usuario_id = $_SESSION['usuario_id'];
$rol = $_SESSION['usuario_rol'];

//eliminacion del comentario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_comentario_id'])) {
    $id = $_POST['eliminar_comentario_id'];
    $causa = $_POST['causa'] ?? 'No especificada';
    $modelo->eliminarComentario($id, $causa);
    header('Location: adminComentarios.php?success=1');
    exit;
}

//obtener los cursos, filtrados por instructor si no es admin supremo
$queryCursos = "SELECT id, titulo, instructor_id FROM cursos WHERE activo = 1";
$paramsCursos = [];
// Si es admin o instructor, SOLO ve sus propios cursos.
if ($rol === 'instructor' || $rol === 'admin') {
    $queryCursos .= " AND instructor_id = :instructor_id";
    $paramsCursos[':instructor_id'] = $usuario_id;
}
$stmtCursos = $db->prepare($queryCursos);
$stmtCursos->execute($paramsCursos);
$cursos = $stmtCursos->fetchAll(PDO::FETCH_ASSOC);

$avatarPorDefecto = "https://static.vecteezy.com/system/resources/previews/036/280/651/original/default-avatar-profile-icon-social-media-user-image-gray-avatar-icon-blank-profile-silhouette-illustration-vector.jpg";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Comentarios | SkillForge Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm" style="background-color: #2c3e50;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold text-white" href="index.php">
                <i class="fa-solid fa-graduation-cap me-1" style="color: #e67e22;"></i>SkillForge
                <span class="badge bg-danger ms-1">Admin</span>
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="adminUsuarios.php">Usuarios</a></li>
                    <li class="nav-item"><a class="nav-link" href="adminCategorias.php">Categorias</a></li>
                    <li class="nav-item"><a class="nav-link active" href="adminComentarios.php">Comentarios</a></li>
                    <li class="nav-item"><a class="nav-link" href="adminReportes.php">Reportes</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fa-solid fa-user-shield me-2"></i> Administrador
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="index.php"><i class="fa-solid fa-home me-2"></i>Inicio</a></li>
                            <li><a class="dropdown-item" href="kardex.php"><i class="fa-solid fa-book me-2"></i>Mi Kardex</a></li>
                            <li><a class="dropdown-item" href="ventas.php"><i class="fa-solid fa-chart-line me-2"></i>Panel de Ventas</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php" onclick="return confirm('¿Estás seguro de que quieres cerrar sesión?');"><i class="fa-solid fa-right-from-bracket me-2"></i>Cerrar Sesión</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h2 class="fw-bold mb-4">Gestión de Comentarios</h2>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">Comentario eliminado con éxito.</div>
        <?php endif; ?>

        <div class="accordion" id="accordionCursos">
            <?php foreach ($cursos as $curso): 
                //traer los comentarios SOLO de este curso
                $stmtComentarios = $db->prepare("SELECT c.*, u.nombre as usuario_nombre, u.avatar as usuario_avatar 
                                                 FROM comentarios c 
                                                 INNER JOIN usuarios u ON c.usuario_id = u.id 
                                                 WHERE c.curso_id = :curso_id 
                                                 ORDER BY c.fecha_creacion DESC");
                $stmtComentarios->execute([':curso_id' => $curso['id']]);
                $comentariosCurso = $stmtComentarios->fetchAll(PDO::FETCH_ASSOC);
            ?>
                <div class="accordion-item mb-3 border-0 shadow-sm">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#curso<?php echo $curso['id']; ?>">
                            <i class="fa-solid fa-book me-2 text-primary"></i> <?php echo htmlspecialchars($curso['titulo']); ?>
                            <span class="badge bg-secondary ms-2"><?php echo count($comentariosCurso); ?> comentarios</span>
                        </button>
                    </h2>
                    <div id="curso<?php echo $curso['id']; ?>" class="accordion-collapse collapse" data-bs-parent="#accordionCursos">
                        <div class="accordion-body">
                            
                            <?php if (empty($comentariosCurso)): ?>
                                <p class="text-muted text-center">No hay comentarios en este curso.</p>
                            <?php else: ?>
                                <?php foreach ($comentariosCurso as $comentario): ?>
                                    <div class="card mb-3 border-0 shadow-sm <?php echo $comentario['eliminado'] ? 'bg-light' : ''; ?>">
                                        <div class="card-body">
                                            <div class="d-flex mb-2">
                                                <img src="<?php echo !empty($comentario['usuario_avatar']) ? htmlspecialchars($comentario['usuario_avatar']) : $avatarPorDefecto; ?>" class="rounded-circle me-3" width="45" height="45" style="object-fit:cover;">
                                                <div class="flex-grow-1">
                                                    <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($comentario['usuario_nombre']); ?></h6>
                                                    <small class="text-muted"><?php echo date('d M Y', strtotime($comentario['fecha_creacion'])); ?></small>
                                                </div>
                                                <div class="ms-auto text-warning">
                                                    <?php for ($i = 0; $i < $comentario['calificacion']; $i++): ?><i class="fa-solid fa-star"></i><?php endfor; ?>
                                                    <?php for ($i = $comentario['calificacion']; $i < 5; $i++): ?><i class="fa-regular fa-star"></i><?php endfor; ?>
                                                </div>
                                            </div>
                                            
                                            <?php if ($comentario['eliminado'] == 0): ?>
                                                <p class="mb-3 text-muted"><?php echo htmlspecialchars($comentario['comentario']); ?></p>
                                                <div class="text-end">
                                                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalEliminar<?php echo $comentario['id']; ?>">Eliminar comentario</button>
                                                </div>
                                            <?php else: ?>
                                                <div class="alert alert-secondary mb-0">
                                                    <i class="fa-solid fa-ban me-2"></i>
                                                    <strong>Comentario eliminado.</strong><br>
                                                    <small><strong>Causa:</strong> <?php echo htmlspecialchars($comentario['razon_eliminacion']); ?></small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Eliminar -->
                                    <?php if ($comentario['eliminado'] == 0): ?>
                                        <div class="modal fade" id="modalEliminar<?php echo $comentario['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form method="POST">
                                                        <div class="modal-header bg-danger text-white">
                                                            <h5 class="modal-title">Eliminar Comentario</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <input type="hidden" name="eliminar_comentario_id" value="<?php echo $comentario['id']; ?>">
                                                            <p>Escribe la causa de la eliminacion:</p>
                                                            <textarea name="causa" class="form-control" rows="2" required></textarea>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                            <button type="submit" class="btn btn-danger">Eliminar</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>