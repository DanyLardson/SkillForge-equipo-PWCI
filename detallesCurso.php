<?php
session_start();
require_once 'modelos/Curso.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$modelo = new Curso();
$cursoActual = $modelo->obtenerPorId($id);

//validar que el curso exista
if (!$cursoActual) {
    die("El curso solicitado no existe o no está disponible.");
}

//para saber si eres el dueño
$esCreador = isset($_SESSION['usuario_id']) &&
             (int)$_SESSION['usuario_id'] === (int)$cursoActual['instructor_id'];

//validar si el usuario ya compro el curso
$yaInscrito = false;
if (isset($_SESSION['usuario_id'])) {
    require_once 'config/Database.php';
    $database = new Database();
    $db = $database->connect();

    $check = $db->prepare("SELECT id FROM inscripciones WHERE usuario_id = :u AND curso_id = :c");
    $check->execute([
        ':u' => $_SESSION['usuario_id'],
        ':c' => $id
    ]);

    if ($check->fetch()) {
        $yaInscrito = true;
    }
}

//obtener las categorias disponibles para editar el curso
$categorias = $modelo->obtenerCategorias();

//editar un nivel, solo el instructor dueño del curso
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'editar_nivel') {
    if (
        !isset($_SESSION['usuario_id'], $_SESSION['usuario_rol']) ||
        $_SESSION['usuario_rol'] !== 'instructor' ||
        $_SESSION['usuario_id'] != $cursoActual['instructor_id']
    ) {
        die("No tienes permiso para editar este nivel.");
    }

    $nivel_id = (int)($_POST['nivel_id'] ?? 0);
    $titulo = trim($_POST['titulo'] ?? '');
    $video_url = trim($_POST['video_url'] ?? '');

    if ($nivel_id <= 0 || $titulo === '' || !filter_var($video_url, FILTER_VALIDATE_URL)) {
        die("Verifica que el título y la URL del video sean válidos.");
    }

    $host = strtolower(parse_url($video_url, PHP_URL_HOST) ?? '');
    if (!in_array($host, ['youtube.com', 'www.youtube.com', 'youtu.be', 'm.youtube.com'], true)) {
        die("El enlace debe pertenecer a YouTube.");
    }

    if (!$modelo->editarNivel($nivel_id, $id, $titulo, $video_url)) {
        die("No se pudo actualizar el nivel. Inténtalo de nuevo.");
    }

    header("Location: detallesCurso.php?id=" . $id . "&nivel_actualizado=1");
    exit;
}

//guardar comentario si se envía el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['usuario_id'])) {
    $comentario = $_POST['comentario'] ?? '';
    $calificacion = $_POST['calificacion'] ?? 5;

    if (!empty($comentario)) {
        $modelo->guardarComentario($id, $_SESSION['usuario_id'], $comentario, $calificacion);
        header("Location: detallesCurso.php?id=" . $id . "&success=1");
        exit;
    }
}

$comentarios = $modelo->obtenerComentarios($id);
$usuarioLogueado = isset($_SESSION['usuario_id']);
$avatarPorDefecto = "https://static.vecteezy.com/system/resources/previews/036/280/651/original/default-avatar-profile-icon-social-media-user-image-gray-avatar-icon-blank-profile-silhouette-illustration-vector.jpg";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($cursoActual['titulo']); ?> | SkillForge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/detallesCurso.css">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm" style="background-color: #2c3e50;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold text-white" href="index.php">
                <i class="fa-solid fa-graduation-cap me-1" style="color: #e67e22;"></i>SkillForge
            </a>
            <div class="d-flex">
               <a href="index.php" class="btn btn-outline-light">
                  <i class="fa-solid fa-arrow-left me-1"></i> Volver al inicio
               </a>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row">
            <div class="col-lg-8">
                <img src="<?php echo htmlspecialchars($cursoActual['imagen']); ?>" class="img-fluid rounded shadow-sm mb-4 w-100" style="max-height: 400px; object-fit: cover;" alt="<?php echo htmlspecialchars($cursoActual['titulo']); ?>">
                
                <span class="badge bg-primary mb-2"><?php echo htmlspecialchars($cursoActual['categoria']); ?></span>
                <h1 class="fw-bold mb-3"><?php echo htmlspecialchars($cursoActual['titulo']); ?></h1>
                
                <?php if (isset($_SESSION['usuario_id']) && $_SESSION['usuario_id'] == $cursoActual['instructor_id']): ?>
    <button class="btn btn-outline-secondary btn-sm mb-3" data-bs-toggle="modal" data-bs-target="#modalEditarCurso">
        <i class="fa-solid fa-pen me-1"></i> Editar Curso
    </button>
    
    <!-- modal para editar el curso -->
    <div class="modal fade" id="modalEditarCurso" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formEditarCurso">
                    <div class="modal-header bg-warning text-dark">
                        <h5 class="modal-title">Editar Curso</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="editCursoId" value="<?php echo $id; ?>">
                        <div class="mb-3">
                            <label class="fw-bold">Título</label>
                            <input type="text" id="editCursoTitulo" class="form-control" value="<?php echo htmlspecialchars($cursoActual['titulo']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="fw-bold">Descripción</label>
                            <textarea id="editCursoDesc" class="form-control" rows="3" required><?php echo htmlspecialchars($cursoActual['descripcion']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="fw-bold">Precio</label>
                            <input type="number" id="editCursoPrecio" class="form-control" step="0.01" value="<?php echo $cursoActual['precio']; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="fw-bold">Categoría</label>
                            <select id="editCursoCategoria" class="form-select" required>
                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?php echo htmlspecialchars($categoria['nombre']); ?>" <?php echo ($cursoActual['categoria'] === $categoria['nombre']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($categoria['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="fw-bold">URL de la Imagen</label>
                            <input type="url" id="editCursoImg" class="form-control" value="<?php echo htmlspecialchars($cursoActual['imagen']); ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>
                <!-- boton para agregar niveles, solo visible para el instructor dueño del curso -->
                <?php if (isset($_SESSION['usuario_id']) && ($_SESSION['usuario_id'] == $cursoActual['instructor_id'])): ?>
                    <div class="mb-4">
                        <a href="crearNivel.php?curso_id=<?php echo $cursoActual['id']; ?>" class="btn btn-outline-primary btn-sm">
                            <i class="fa-solid fa-plus-circle me-1"></i> Agregar Nivel a este Curso
                        </a>
                    </div>
                <?php endif; ?>

                <div class="d-flex align-items-center mb-4">
                    <span class="text-warning me-2"><i class="fa-solid fa-star"></i> <?php echo $cursoActual['rating']; ?></span>
                    <span class="text-muted me-3">(<?php echo count($comentarios); ?> calificaciones)</span>
                </div>

                <h4 class="fw-bold mb-3">Descripcion del curso</h4>
                <p class="text-muted"><?php echo htmlspecialchars($cursoActual['descripcion']); ?></p>

                <!-- seccion de niveles -->
                <?php if (isset($_GET['success_nivel'])): ?>
                    <div class="alert alert-success mt-4">Nivel agregado correctamente</div>
                <?php endif; ?>

                <?php if (isset($_GET['nivel_actualizado'])): ?>
                    <div class="alert alert-success mt-3">Nivel actualizado correctamente.</div>
                <?php endif; ?>

                <h4 class="fw-bold mt-5 mb-3">Contenido del curso</h4>
                <?php 
                $niveles = $modelo->obtenerNiveles($id);
                $progresoAlumno = $yaInscrito ? $modelo->obtenerProgresoAlumno($_SESSION['usuario_id'], $id) : [];
                
                if (empty($niveles)): ?>
                    <p class="text-muted">El instructor aun no ha subido niveles para este curso.</p>
                <?php else: ?>
                    <div class="accordion" id="accordionNiveles">
                        <?php foreach ($niveles as $nivel):
                            $completado = in_array($nivel['id'], $progresoAlumno);
                            $esInstructorDueno = isset($_SESSION['usuario_id'], $_SESSION['usuario_rol'])
                                && $_SESSION['usuario_rol'] === 'instructor'
                                && $_SESSION['usuario_id'] == $cursoActual['instructor_id'];
                        ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header d-flex align-items-center">
                                    <button class="accordion-button collapsed fw-bold" type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#nivel<?php echo $nivel['id']; ?>">
                                        <?php if ($completado): ?>
                                            <i class="fa-solid fa-circle-check text-success me-2"></i>
                                        <?php else: ?>
                                            <i class="fa-solid fa-play-circle me-2" style="color: #16a085;"></i>
                                        <?php endif; ?>
                                        Nivel <?php echo $nivel['orden']; ?>: <?php echo htmlspecialchars($nivel['titulo']); ?>
                                    </button>

                                    <?php if ($esInstructorDueno): ?>
                                        <button type="button" class="btn btn-outline-primary btn-sm ms-2 me-3 text-nowrap"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editarNivel<?php echo $nivel['id']; ?>">
                                            <i class="fa-solid fa-pen"></i> Editar
                                        </button>
                                    <?php endif; ?>
                                </h2>

                                <div id="nivel<?php echo $nivel['id']; ?>" class="accordion-collapse collapse" data-bs-parent="#accordionNiveles">
                                    <div class="accordion-body">
                                        <?php if ($yaInscrito || $esInstructorDueno): ?>
                                            <div class="ratio ratio-16x9 mb-3">
                                                <?php
                                                    $video_url = $nivel['video_url'];
                                                    if (strpos($video_url, 'youtube.com/watch?v=') !== false) {
                                                        $video_id = explode('v=', $video_url)[1];
                                                        $video_id = explode('&', $video_id)[0];
                                                        $video_url = 'https://www.youtube.com/embed/' . $video_id;
                                                    } elseif (strpos($video_url, 'youtu.be/') !== false) {
                                                        $video_id = explode('youtu.be/', $video_url)[1];
                                                        $video_id = explode('?', $video_id)[0];
                                                        $video_url = 'https://www.youtube.com/embed/' . $video_id;
                                                    }
                                                ?>
                                                <iframe src="<?php echo htmlspecialchars($video_url); ?>" allowfullscreen></iframe>
                                            </div>

                                            <?php if ($esInstructorDueno): ?>

                                                <p class="text-success small mb-0">
                                                    <i class="fa-solid fa-check"></i>
                                                    Como creador del curso, puedes ver este video cuando quieras.
                                                </p>

                                            <?php elseif (!$completado): ?>

                                            <form method="POST" action="marcar_nivel.php">
                                                <input type="hidden" name="curso_id" value="<?php echo $id; ?>">
                                                <input type="hidden" name="nivel_id" value="<?php echo $nivel['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-success">Marcar como completado</button>
                                            </form>

                                            <?php else: ?>

                                                <p class="text-success small mb-0">
                                                <i class="fa-solid fa-check"></i>
                                                Nivel completado (Ya puedes ver el video las veces que quieras)
                                                </p>

                                            <?php endif; ?>
                                        <?php else: ?>
                                            <p class="text-muted mb-0">Compra el curso para ver este video y acceder al contenido.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <?php if ($esInstructorDueno): ?>
                                <!-- Modal independiente para editar este nivel -->
                                <div class="modal fade" id="editarNivel<?php echo $nivel['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="detallesCurso.php?id=<?php echo $id; ?>">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Editar nivel <?php echo $nivel['orden']; ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="accion" value="editar_nivel">
                                                    <input type="hidden" name="nivel_id" value="<?php echo $nivel['id']; ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label">Título del nivel</label>
                                                        <input type="text" name="titulo" class="form-control" value="<?php echo htmlspecialchars($nivel['titulo'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Enlace de YouTube</label>
                                                        <input type="url" name="video_url" class="form-control" value="<?php echo htmlspecialchars($nivel['video_url'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- la seccion de comentarios -->
                <h4 class="fw-bold mt-5 mb-3">Comentarios de los estudiantes</h4>
                
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success">¡Comentario guardado exitosamente!</div>
                <?php endif; ?>

                <?php if ($usuarioLogueado): ?>
                    <div class="card mb-4 border-0 shadow-sm bg-light">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3">Deja tu comentario y calificación</h6>
                            <form method="POST">
                                <div class="mb-2">
                                    <label class="form-label small">Calificación (1-5):</label>
                                    <select name="calificacion" class="form-select form-select-sm w-auto">
                                        <option value="5">⭐⭐⭐⭐⭐ (5)</option>
                                        <option value="4">⭐⭐⭐⭐ (4)</option>
                                        <option value="3">⭐⭐⭐ (3)</option>
                                        <option value="2">⭐⭐ (2)</option>
                                        <option value="1">⭐ (1)</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <textarea name="comentario" class="form-control" rows="2" placeholder="Escribe tu opinión sobre el curso..." required></textarea>
                                </div>
                                <button type="submit" class="btn btn-sm btn-dark">Enviar Comentario</button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-muted small"><a href="login.php">Inicia sesión</a> para dejar un comentario.</p>
                <?php endif; ?>

                <?php if (empty($comentarios)): ?>
                    <p class="text-muted">Aún no hay comentarios. ¡Sé el primero en opinar!</p>
                <?php else: ?>
                    <?php foreach ($comentarios as $comentario): ?>
                        <div class="card mb-3 border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex mb-2">
                                    <img src="<?php echo !empty($comentario['usuario_avatar']) ? htmlspecialchars($comentario['usuario_avatar']) : $avatarPorDefecto; ?>" class="rounded-circle me-3" width="50" height="50" style="object-fit:cover;">
                                    <div>
                                        <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($comentario['usuario_nombre']); ?></h6>
                                        <small class="text-muted"><?php echo date('d M Y', strtotime($comentario['fecha_creacion'])); ?></small>
                                    </div>
                                    <div class="ms-auto text-warning">
                                        <?php for ($i = 0; $i < $comentario['calificacion']; $i++): ?><i class="fa-solid fa-star"></i><?php endfor; ?>
                                        <?php for ($i = $comentario['calificacion']; $i < 5; $i++): ?><i class="fa-regular fa-star"></i><?php endfor; ?>
                                    </div>
                                </div>
                                
                                <?php if ($comentario['eliminado'] == 1): ?>
                                    <div class="alert alert-secondary mb-0 mt-2">
                                        <i class="fa-solid fa-ban me-2"></i>
                                        <strong>Este comentario fue eliminado por el instructor.</strong><br>
                                        <small><strong>Causa:</strong> <?php echo htmlspecialchars($comentario['razon_eliminacion']); ?></small>
                                    </div>
                                <?php else: ?>
                                    <p class="mb-0 text-muted"><?php echo htmlspecialchars($comentario['comentario']); ?></p>

                                    <?php if (isset($_SESSION['usuario_id']) && $_SESSION['usuario_id'] == $comentario['usuario_id']): ?>
                                        <div class="text-end mt-2">
                                            <button class="btn btn-sm btn-outline-secondary me-1" onclick="editarComentario(<?php echo $comentario['id']; ?>, '<?php echo htmlspecialchars(addslashes($comentario['comentario'])); ?>', <?php echo $comentario['calificacion']; ?>)">
                                                <i class="fa-solid fa-pen"></i> Editar
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" onclick="eliminarComentario(<?php echo $comentario['id']; ?>)">
                                                <i class="fa-solid fa-trash"></i> Eliminar
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- sidebar de compra -->
            <div class="col-lg-4">
                <div class="card shadow border-0 sticky-top" style="top: 20px;">
                    <div class="card-body p-4">
                        <h2 class="fw-bold mb-3" style="color: #16a085;">$<?php echo number_format($cursoActual['precio'], 2); ?></h2>
                        
                        <?php if ($esCreador): ?>

                            <div class="alert alert-info text-center mb-2">
                                <i class="fa-solid fa-chalkboard-user me-2"></i>
                                Este es tu curso
                            </div>

                        <?php elseif ($yaInscrito): ?>

                            <button class="btn btn-success w-100 py-2 fw-bold mb-2" disabled>
                                <i class="fa-solid fa-check-circle me-2"></i> Ya estás inscrito
                            </button>

                            <a href="kardex.php" class="btn btn-outline-primary w-100 py-2 fw-bold">
                                <i class="fa-solid fa-book me-2"></i> Ir a mi Kardex
                            </a>

                        <?php else: ?>

                            <button id="btnComprar" class="btn text-white w-100 py-2 fw-bold mb-2" style="background-color: #e67e22;" onclick="comprarCurso()">
                                <i class="fa-brands fa-paypal me-2"></i> Comprar con PayPal
                            </button>

                        <?php endif; ?>

                        <hr>
                        <h6 class="fw-bold mb-3">Instructor:</h6>
                        <div class="d-flex align-items-center">
                            
                            <img src="<?php echo !empty($cursoActual['instructor_avatar']) ? htmlspecialchars($cursoActual['instructor_avatar']) : $avatarPorDefecto; ?>" class="rounded-circle me-2" width="40" height="40" style="object-fit:cover;">
                            <div>
                                <p class="fw-bold mb-0"><?php echo htmlspecialchars($cursoActual['instructor_nombre'] ?? 'Instructor'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="text-white text-center py-4 mt-5" style="background-color: #2c3e50;">
        <div class="container">
            <p class="mb-1">&copy; 2026 SkillForge</p>
        </div>
    </footer>

    <!-- modal para editar el comentario -->
    <div class="modal fade" id="modalEditarComentario" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formEditarComentario">
                    <div class="modal-header bg-warning text-dark">
                        <h5 class="modal-title">Editar Comentario</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="editComentarioId">
                        <div class="mb-3">
                            <label class="fw-bold">Calificación</label>
                            <select id="editCalificacion" class="form-select">
                                <option value="5">5 Estrellas</option>
                                <option value="4">4 Estrellas</option>
                                <option value="3">3 Estrellas</option>
                                <option value="2">2 Estrellas</option>
                                <option value="1">1 Estrella</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="fw-bold">Comentario</label>
                            <textarea id="editTexto" class="form-control" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
document.getElementById('formEditarCurso')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const id = document.getElementById('editCursoId').value;
    
    //capturamos todos los campos
    const datos = {
        titulo: document.getElementById('editCursoTitulo').value,
        descripcion: document.getElementById('editCursoDesc').value,
        precio: document.getElementById('editCursoPrecio').value,
        categoria: document.getElementById('editCursoCategoria').value,
        imagen: document.getElementById('editCursoImg').value 
    };
    
    fetch('api/cursos.php?id=' + id, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datos)
    })
    .then(res => {
        if (res.ok) { alert('Curso actualizado'); window.location.reload(); }
        else alert('Error al actualizar');
    });
});
</script>
    <script>
    function comprarCurso() {
        const btn = document.getElementById('btnComprar');
        const params = new URLSearchParams(window.location.search);
        const cursoId = params.get('id');
        const monto = <?php echo $cursoActual['precio']; ?>;

        if (!cursoId) {
            alert("Error: No se identificó el curso.");
            return;
        }

        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Conectando con PayPal...';
        btn.disabled = true;

        fetch('api/paypal.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ curso_id: cursoId, monto: monto })
        })
        .then(res => res.json().then(data => ({ status: res.status, body: data })))
        .then(res => {
            if (res.status === 201 && res.body.status === "CREATED") {
                if (res.body.link_pago) {
                    let formData = new FormData();
                    formData.append('curso_id', cursoId);
                    formData.append('monto', monto);

                    fetch('api/inscripciones.php', {
                        method: 'POST',
                        body: formData
                    }).then(() => {
                        window.location.href = res.body.link_pago;
                    });
                } else {
                    alert("Error: PayPal no devolvió el link de pago.");
                    btn.innerHTML = '<i class="fa-brands fa-paypal me-2"></i> Comprar con PayPal';
                    btn.disabled = false;
                }
            } else {
                throw new Error(res.body.error || 'Error creando la orden de PayPal');
            }
        })
        .catch(err => {
            alert('❌ ' + err.message);
            btn.innerHTML = '<i class="fa-brands fa-paypal me-2"></i> Comprar con PayPal';
            btn.disabled = false;
        });
    }

    function editarComentario(id, texto, calificacion) {
        document.getElementById('editComentarioId').value = id;
        document.getElementById('editTexto').value = texto;
        document.getElementById('editCalificacion').value = calificacion;
        new bootstrap.Modal(document.getElementById('modalEditarComentario')).show();
    }

    function eliminarComentario(id) {
        if (!confirm('¿Estás seguro de eliminar tu comentario?')) return;
        fetch('api/comentarios.php?id=' + id, { method: 'DELETE' })
            .then(res => res.json())
            .then(data => {
                if (data.success) window.location.reload();
                else alert('Error al eliminar');
            });
    }

    document.getElementById('formEditarComentario').addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('editComentarioId').value;
        const texto = document.getElementById('editTexto').value;
        const calificacion = document.getElementById('editCalificacion').value;

        fetch('api/comentarios.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, comentario: texto, calificacion: calificacion })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) window.location.reload();
            else alert('Error al editar');
        });
    });
    </script>
</body>
</html>