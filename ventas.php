<?php
require_once 'core/Auth.php';
Auth::check('admin');

require_once 'modelos/Curso.php';

$modelo = new Curso(); //PRIMERO creamos el modelo
$instructor_id = $_SESSION['usuario_id'];

//AHORA si, traemos el usuario
$usuarioReal = $modelo->obtenerUsuario($instructor_id);
$instructor = [
    "nombre" => $usuarioReal['nombre'],
    "avatar" => !empty($usuarioReal['avatar']) ? $usuarioReal['avatar'] : "https://static.vecteezy.com/system/resources/previews/036/280/651/original/default-avatar-profile-icon-social-media-user-image-gray-avatar-icon-blank-profile-silhouette-illustration-vector.jpg"
];

$fechaDesde = $_GET['fechaDesde'] ?? null;
$fechaHasta = $_GET['fechaHasta'] ?? null;
$categoriaFiltro = $_GET['categoria'] ?? null;
$estadoFiltro = $_GET['estado'] ?? null;

$resumen = $modelo->obtenerResumenVentas($instructor_id);
$cursos = $modelo->obtenerVentasPorCurso($instructor_id, $fechaDesde, $fechaHasta, $categoriaFiltro, $estadoFiltro);

$totalIngresos = $resumen['total_ingresos'] ?? 0;
$totalAlumnos = $resumen['total_alumnos'] ?? 0;
$cursosActivos = count($cursos);

$desglosePagos = [
    ["forma" => "PayPal", "icono" => "fa-paypal", "monto" => $totalIngresos]
];

$categoriasReales = $modelo->obtenerCategorias();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Ventas | SkillForge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm" style="background-color: #2c3e50;">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold text-white" href="index.php">SkillForge</a>
            <div class="d-flex align-items-center ms-auto">
                <a href="chat.php" class="text-white me-3 text-decoration-none"><i class="fa-solid fa-comments"></i> Mensajes</a>
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                        <img src="<?php echo htmlspecialchars($instructor['avatar']); ?>" class="rounded-circle me-2" width="35" height="35" style="object-fit:cover;">
                        <span><?php echo explode(' ', $instructor['nombre'])[0]; ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="index.php">Inicio</a></li>
                        <li><a class="dropdown-item" href="crearCurso.php">Crear Curso</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php" onclick="return confirm('¿Cerrar sesión?');">Cerrar Sesión</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h2 class="fw-bold mb-4">Panel de Ventas</h2>
        
        <div class="row g-3 mb-4">
            <div class="col-md-4"><div class="card border-0 shadow-sm text-white" style="background-color: #16a085;"><div class="card-body"><h6 class="text-uppercase mb-1">Total de Ingresos</h6><h2 class="fw-bold mb-0">$<?php echo number_format($totalIngresos, 2); ?></h2></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm text-white" style="background-color: #e67e22;"><div class="card-body"><h6 class="text-uppercase mb-1">Alumnos Inscritos</h6><h2 class="fw-bold mb-0"><?php echo $totalAlumnos; ?></h2></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm text-white" style="background-color: #2c3e50;"><div class="card-body"><h6 class="text-uppercase mb-1">Cursos Activos</h6><h2 class="fw-bold mb-0"><?php echo $cursosActivos; ?></h2></div></div></div>
        </div>

        <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #e67e22, #f39c12);">
            <div class="card-body text-white">
                <h5 class="fw-bold mb-3">Filtros</h5>
                <form method="GET" action="ventas.php">
                    <div class="row g-3">
                        <div class="col-md-3"><input type="date" class="form-control form-control-sm" name="fechaDesde" value="<?php echo htmlspecialchars($fechaDesde ?? ''); ?>"></div>
                        <div class="col-md-3"><input type="date" class="form-control form-control-sm" name="fechaHasta" value="<?php echo htmlspecialchars($fechaHasta ?? ''); ?>"></div>
                        <div class="col-md-3">
                            <select class="form-select form-select-sm" name="categoria">
                                <option value="Todas">Todas</option>
                                <?php foreach ($categoriasReales as $cat): ?>
                                    <option value="<?php echo $cat['nombre']; ?>" <?php echo ($categoriaFiltro === $cat['nombre']) ? 'selected' : ''; ?>><?php echo $cat['nombre']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select form-select-sm" name="estado">
                                <option value="todos" <?php echo ($estadoFiltro === 'todos') ? 'selected' : ''; ?>>Todos</option>
                                <option value="activos" <?php echo ($estadoFiltro === 'activos') ? 'selected' : ''; ?>>Solo activos</option>
                                <option value="baja" <?php echo ($estadoFiltro === 'baja') ? 'selected' : ''; ?>>Solo dados de baja</option>
                            </select>
                        </div>
                    </div>
                    <div class="text-end mt-3">
                        <a href="ventas.php" class="btn btn-sm btn-light me-2">Limpiar</a>
                        <button type="submit" class="btn btn-sm text-white" style="background-color: #2c3e50;">Aplicar Filtros</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h5 class="fw-bold mb-3">Vista General por Curso</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr><th>Curso</th><th>Categoría</th><th>Alumnos Inscritos</th><th>Ingresos</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($cursos)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No se encontraron cursos.</td></tr>
                            <?php else: ?>
                                <?php foreach ($cursos as $curso): ?>
                                    <tr>
                                        <td class="fw-semibold"><?php echo htmlspecialchars($curso['titulo']); ?></td>
                                        <td><span class="badge bg-primary"><?php echo htmlspecialchars($curso['categoria']); ?></span></td>
                                        <td><?php echo $curso['alumnos'] ?? 0; ?></td>
                                        <td class="fw-bold" style="color: #16a085;">$<?php echo number_format($curso['ingresos'] ?? 0, 2); ?></td>
                                        <td>
                                            <?php if ((int)$curso['activo'] === 1): ?>
                                                <a href="detallesCurso.php?id=<?php echo $curso['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                                    Ver Curso
                                                </a>

                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                    onclick="darDeBajaCurso(<?php echo (int)$curso['id']; ?>)">
                                                Dar de baja
                                            </button>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Dado de baja</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr><td colspan="3" class="text-end fw-bold">Total general:</td><td colspan="2" class="fw-bold" style="color: #16a085;">$<?php echo number_format($totalIngresos, 2); ?></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function darDeBajaCurso(id) {
            if (!confirm('¿Estás seguro de dar de baja este curso? Ya no aparecerá en las búsquedas, pero se conservarán sus registros e inscripciones.')) {
                return;
            }

            fetch('api/cursos.php?id=' + id, {
                method: 'DELETE'
            })
            .then(async response => {
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.error || 'No se pudo dar de baja el curso.');
                }

                alert(data.mensaje);
                window.location.reload();
            })
            .catch(error => {
                alert(error.message);
            });
        }
    </script>
</body>
</html>