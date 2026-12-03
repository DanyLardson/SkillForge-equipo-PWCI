<?php
session_start();
require_once 'core/Auth.php';
Auth::check(); 
require_once 'modelos/Curso.php';

$modelo = new Curso();
$usuario_id = $_SESSION['usuario_id'];

//obtiene los contactos validos (solo deja a los instructores o personas con las que ya chateas, al final del dia solo es para cursos)
$instructores = $modelo->obtenerContactos($usuario_id);

//selecciona el primero por default
$contacto_id = isset($_GET['contacto']) ? (int)$_GET['contacto'] : ($instructores[0]['id'] ?? null);

$contactoActual = null;
foreach ($instructores as $inst) {
    if ($inst['id'] == $contacto_id) {
        $contactoActual = $inst;
        break;
    }
}

//enviar mensaje
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mensaje']) && $contacto_id && $contacto_id != $usuario_id) {
    $mensaje = trim($_POST['mensaje']);
    if (!empty($mensaje)) {
        $modelo->enviarMensaje($usuario_id, $contacto_id, $mensaje);
        header("Location: chat.php?contacto=" . $contacto_id);
        exit;
    }
}

$mensajes = $contacto_id ? $modelo->obtenerMensajes($usuario_id, $contacto_id) : [];
$usuarioActual = ["nombre" => $_SESSION['usuario_nombre']];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mensajes | SkillForge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/chat.css">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm" style="background-color: #2c3e50;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold text-white" href="index.php">SkillForge</a>
            <a href="kardex.php" class="text-white text-decoration-none"><i class="fa-solid fa-arrow-left me-1"></i> Volver al Kardex</a>
        </div>
    </nav>

    <div class="container-fluid my-4">
        <div class="row g-0 chat-container shadow bg-white" style="border-radius: 10px; overflow: hidden;">
            
            <!-- parte izquierda -->
            <div class="col-lg-4 col-md-5 border-end chat-sidebar">
                <div class="p-3 bg-light border-bottom">
                    <h5 class="fw-bold mb-0">Mensajes</h5>
                </div>
                
                <div class="list-group list-group-flush">
                    <?php if (empty($instructores)): ?>
                        <div class="p-4 text-center text-muted">
                            <i class="fa-solid fa-comment-slash fs-2 mb-2"></i>
                            <p class="small">No tienes conversaciones ni cursos inscritos para chatear.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($instructores as $inst): ?>
                            <a href="chat.php?contacto=<?php echo $inst['id']; ?>" 
                               class="list-group-item list-group-item-action border-0 py-3 <?php echo ($contacto_id == $inst['id']) ? 'bg-light border-start border-4 border-success' : ''; ?>">
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo !empty($inst['avatar']) ? htmlspecialchars($inst['avatar']) : 'https://static.vecteezy.com/system/resources/previews/036/280/651/original/default-avatar-profile-icon-social-media-user-image-gray-avatar-icon-blank-profile-silhouette-illustration-vector.jpg'; ?>" class="rounded-circle me-3" width="40" height="40" style="object-fit:cover;">
                                    <div>
                                        <strong class="d-block text-dark"><?php echo htmlspecialchars($inst['nombre']); ?></strong>
                                        <small class="text-muted"><i class="fa-solid fa-user-tie me-1"></i><?php echo ucfirst($inst['rol']); ?></small>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- parte derecha -->
            <div class="col-lg-8 col-md-7 chat-main">
                <?php if ($contactoActual): ?>
                    <div class="p-3 border-bottom d-flex align-items-center bg-white">
                        <img src="<?php echo !empty($contactoActual['avatar']) ? htmlspecialchars($contactoActual['avatar']) : 'https://static.vecteezy.com/system/resources/previews/036/280/651/original/default-avatar-profile-icon-social-media-user-image-gray-avatar-icon-blank-profile-silhouette-illustration-vector.jpg'; ?>" class="rounded-circle me-3" width="45" height="45" style="object-fit:cover;">
                        <div>
                            <strong class="d-block text-dark"><?php echo htmlspecialchars($contactoActual['nombre']); ?></strong>
                            <small class="text-muted"><?php echo htmlspecialchars($contactoActual['email']); ?></small>
                        </div>
                    </div>

                    <div class="chat-body p-4 bg-light">
                        <?php if (empty($mensajes)): ?>
                            <p class="text-center text-muted mt-5">Aún no hay mensajes. ¡Rompe el hielo!</p>
                        <?php else: ?>
                            <?php foreach ($mensajes as $msg): ?>
                                <?php $esMio = ($msg['emisor_id'] == $usuario_id); ?>
                                <div class="d-flex mb-3 <?php echo $esMio ? 'justify-content-end' : 'justify-content-start'; ?>">
                                    <div class="card border-0 shadow-sm" style="max-width: 75%; background-color: <?php echo $esMio ? '#16a085' : '#ffffff'; ?>; color: <?php echo $esMio ? 'white' : 'black'; ?>;">
                                        <div class="card-body py-2 px-3">
                                            <p class="mb-1"><?php echo htmlspecialchars($msg['mensaje']); ?></p>
                                            <small class="d-block text-end" style="font-size: 0.7rem; opacity: 0.8;">
                                                <?php echo date('H:i', strtotime($msg['fecha_envio'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="p-3 bg-white border-top">
                        <form method="POST" class="d-flex align-items-center">
                            <input type="text" name="mensaje" class="form-control me-2" placeholder="Escribe un mensaje..." required autocomplete="off">
                            <button type="submit" class="btn text-white" style="background-color: #e67e22;"><i class="fa-solid fa-paper-plane"></i></button>
                        </form>
                    </div>

                <?php else: ?>
                    <div class="flex-grow-1 d-flex flex-column align-items-center justify-content-center text-muted bg-light">
                        <i class="fa-solid fa-comments fs-1 mb-3"></i>
                        <h5>No hay conversaciones activas</h5>
                        <p>Selecciona un contacto de la lista para chatear.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>