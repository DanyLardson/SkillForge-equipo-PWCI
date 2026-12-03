<?php
session_start();
require_once 'modelos/Curso.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$modelo = new Curso();
$cursoActual = $modelo->obtenerPorId($id);

//validar si el usuario ya compro el curso
$yaInscrito = false;
if (isset($_SESSION['usuario_id'])) {
    require_once 'config/Database.php';
    $database = new Database();
    $db = $database->connect();
    
    $check = $db->prepare("SELECT id FROM inscripciones WHERE usuario_id = :u AND curso_id = :c");
    $check->execute([':u' => $_SESSION['usuario_id'], ':c' => $id]);
    if ($check->fetch()) {
        $yaInscrito = true;
    }
}

if (!$cursoActual) {
    die("El curso solicitado no existe o no está disponible.");
}

//guardar comentario si se envia el formulario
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
                        ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#nivel<?php echo $nivel['id']; ?>">
                                        <?php if ($completado): ?>
                                            <i class="fa-solid fa-circle-check text-success me-2"></i>
                                        <?php else: ?>
                                            <i class="fa-solid fa-play-circle me-2" style="color: #16a085;"></i>
                                        <?php endif; ?>
                                        Nivel <?php echo $nivel['orden']; ?>: <?php echo htmlspecialchars($nivel['titulo']); ?>
                                    </button>
                                </h2>
                                <div id="nivel<?php echo $nivel['id']; ?>" class="accordion-collapse collapse" data-bs-parent="#accordionNiveles">
                                    <div class="accordion-body">
                                        <?php if ($yaInscrito): ?>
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
                                            
                                            <?php if (!$completado && $_SESSION['usuario_id'] != $cursoActual['instructor_id']): ?>
                                                <form method="POST" action="marcar_nivel.php">
                                                    <input type="hidden" name="curso_id" value="<?php echo $id; ?>">
                                                    <input type="hidden" name="nivel_id" value="<?php echo $nivel['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-success">Marcar como completado</button>
                                                </form>
                                            <?php elseif ($completado): ?>
                                                <p class="text-success small mb-0"><i class="fa-solid fa-check"></i> Nivel completado (Ya puedes ver el video las veces que quieras)</p>
                                            <?php endif; ?>
                                            
                                        <?php else: ?>
                                            <p class="text-muted mb-0">Compra el curso para ver este video y acceder al contenido.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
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
                        
                        <?php if ($yaInscrito): ?>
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
                            <!-- AQUÍ ESTÁ EL AVATAR DEL INSTRUCTOR CORREGIDO -->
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

    <!-- MODAL PARA EDITAR COMENTARIO -->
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