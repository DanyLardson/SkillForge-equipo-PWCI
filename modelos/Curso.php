<?php
//modelos del MVC
require_once __DIR__ . '/../config/Database.php';

class Curso {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    //consulta para traer los cursos actuvos
    public function obtenerTodos($busqueda = null, $categoria = null) {
    $query = "SELECT * FROM cursos WHERE activo = 1";
    $parametros = [];

    if (!empty($busqueda)) {
        $query .= " AND (titulo LIKE :busqueda OR categoria LIKE :busqueda)";
        $parametros[':busqueda'] = '%' . $busqueda . '%';
    }

    if (!empty($categoria) && $categoria !== "Todas las categorías") {
        $query .= " AND categoria = :categoria";
        $parametros[':categoria'] = $categoria;
    }

    $stmt = $this->db->prepare($query);
    $stmt->execute($parametros);

    return $stmt->fetchAll();
    }

    //cursos en los que esta inscrito el alumno
      public function obtenerInscripciones($usuario_id, $categoria = null, $estado = null, $fechaDesde = null, $fechaHasta = null) {
        $query = "SELECT c.*, i.fecha_inscripcion, i.monto_pagado, i.estatus as estado_inscripcion
                  FROM cursos c
                  INNER JOIN inscripciones i ON c.id = i.curso_id
                  WHERE i.usuario_id = :usuario_id AND c.activo = 1";
        
        //filtro categoria
        if ($categoria && $categoria !== 'Todas') {
            $query .= " AND c.categoria = :categoria";
        }
        
        //filtro estado
        if ($estado === 'terminados') {
            $query .= " AND i.estatus = 'completado'";
        } elseif ($estado === 'activos') {
            $query .= " AND i.estatus = 'activo'";
        }

        //filtro para fechas
        if ($fechaDesde) {
            $query .= " AND DATE(i.fecha_inscripcion) >= :fechaDesde";
        }
        if ($fechaHasta) {
            $query .= " AND DATE(i.fecha_inscripcion) <= :fechaHasta";
        }

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        
        if ($categoria && $categoria !== 'Todas') {
            $stmt->bindParam(':categoria', $categoria);
        }
        if ($fechaDesde) {
            $stmt->bindParam(':fechaDesde', $fechaDesde);
        }
        if ($fechaHasta) {
            $stmt->bindParam(':fechaHasta', $fechaHasta);
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    //resumen de ventas para un instructor especifico
    public function obtenerResumenVentas($instructor_id) {
        $query = "SELECT 
                    COUNT(i.id) as total_alumnos,
                    SUM(i.monto_pagado) as total_ingresos
                  FROM inscripciones i
                  INNER JOIN cursos c ON i.curso_id = c.id
                  WHERE c.instructor_id = :instructor_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':instructor_id', $instructor_id);
        $stmt->execute();
        return $stmt->fetch();
    }

    //ventas agrupadas por curso para un instructor
    public function obtenerVentasPorCurso($instructor_id, $fechaDesde = null, $fechaHasta = null, $categoria = null, $estado = null) {
        $query = "SELECT c.id, c.titulo, c.categoria, c.activo, c.fecha_creacion,
                    COUNT(i.id) as alumnos,
                    SUM(i.monto_pagado) as ingresos
                  FROM cursos c
                  LEFT JOIN inscripciones i ON c.id = i.curso_id
                  WHERE c.instructor_id = :instructor_id";
        
        //filtros
        if ($fechaDesde) {
            $query .= " AND DATE(c.fecha_creacion) >= :fechaDesde";
        }
        if ($fechaHasta) {
            $query .= " AND DATE(c.fecha_creacion) <= :fechaHasta";
        }
        if ($categoria && $categoria !== 'Todas') {
            $query .= " AND c.categoria = :categoria";
        }
        if ($estado === 'activos') {
            $query .= " AND c.activo = 1";
        } elseif ($estado === 'baja') {
            $query .= " AND c.activo = 0";
        }

        $query .= " GROUP BY c.id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':instructor_id', $instructor_id);
        
        if ($fechaDesde) {
            $stmt->bindParam(':fechaDesde', $fechaDesde);
        }
        if ($fechaHasta) {
            $stmt->bindParam(':fechaHasta', $fechaHasta);
        }
        if ($categoria && $categoria !== 'Todas') {
            $stmt->bindParam(':categoria', $categoria);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

      //obtener detalles de curso solo por la id
    public function obtenerPorId($id) {
        $stmt = $this->db->prepare("SELECT c.*, u.nombre as instructor_nombre FROM cursos c LEFT JOIN usuarios u ON c.instructor_id = u.id WHERE c.id = :id AND c.activo = 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    //obtener comentarios reales de un curso
    public function obtenerComentarios($curso_id) {
        $stmt = $this->db->prepare("SELECT co.*, u.nombre as usuario_nombre FROM comentarios co INNER JOIN usuarios u ON co.usuario_id = u.id WHERE co.curso_id = :curso_id AND co.eliminado = 0 ORDER BY co.fecha_creacion DESC");
        $stmt->execute([':curso_id' => $curso_id]);
        return $stmt->fetchAll();
    }

    //guardar nevo comentario
    public function guardarComentario($curso_id, $usuario_id, $comentario, $calificacion) {
        $stmt = $this->db->prepare("INSERT INTO comentarios (curso_id, usuario_id, comentario, calificacion) VALUES (:curso_id, :usuario_id, :comentario, :calificacion)");
        return $stmt->execute([
            ':curso_id' => $curso_id,
            ':usuario_id' => $usuario_id,
            ':comentario' => $comentario,
            ':calificacion' => $calificacion
        ]);
    }

    //para el adminUsuarios.php
    public function obtenerTodosLosUsuarios() {
        $stmt = $this->db->query("SELECT id, nombre, email, rol, activo, fecha_registro FROM usuarios ORDER BY fecha_registro DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cambiarEstadoUsuario($id, $activo) {
        $stmt = $this->db->prepare("UPDATE usuarios SET activo = :activo WHERE id = :id");
        return $stmt->execute([':activo' => $activo, ':id' => $id]);
    }

    //para el adminComentarios
    public function obtenerTodosLosComentarios() {
        $query = "SELECT c.*, u.nombre as usuario_nombre, cu.titulo as curso_titulo 
                  FROM comentarios c 
                  INNER JOIN usuarios u ON c.usuario_id = u.id 
                  INNER JOIN cursos cu ON c.curso_id = cu.id 
                  ORDER BY c.fecha_creacion DESC";
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function eliminarComentario($id, $causa) {
        $stmt = $this->db->prepare("UPDATE comentarios SET eliminado = 1, razon_eliminacion = :causa, fecha_eliminacion = NOW() WHERE id = :id");
        return $stmt->execute([':causa' => $causa, ':id' => $id]);
    }



    //categorias
    //obtener todas las categoras
    public function obtenerCategorias() {
        $stmt = $this->db->query("SELECT * FROM categorias ORDER BY nombre ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //crear una nueva categoria
    public function crearCategoria($nombre, $descripcion, $creador_id) {
        $stmt = $this->db->prepare("INSERT INTO categorias (nombre, descripcion, creador_id) VALUES (:nombre, :descripcion, :creador_id)");
        return $stmt->execute([':nombre' => $nombre, ':descripcion' => $descripcion, ':creador_id' => $creador_id]);
    }

    //eliminar una categoria
    public function eliminarCategoria($id) {
        $stmt = $this->db->prepare("DELETE FROM categorias WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    //obtener mnsajes entre 2 usuarios
    public function obtenerMensajes($usuario_id, $contacto_id) {
        $query = "SELECT * FROM mensajes 
                  WHERE (emisor_id = :usuario_id AND receptor_id = :contacto_id) 
                     OR (emisor_id = :contacto_id AND receptor_id = :usuario_id) 
                  ORDER BY fecha_envio ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':usuario_id' => $usuario_id, ':contacto_id' => $contacto_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //enviar nuevo mensaje
    public function enviarMensaje($emisor_id, $receptor_id, $mensaje) {
        $stmt = $this->db->prepare("INSERT INTO mensajes (emisor_id, receptor_id, mensaje) VALUES (:emisor_id, :receptor_id, :mensaje)");
        return $stmt->execute([':emisor_id' => $emisor_id, ':receptor_id' => $receptor_id, ':mensaje' => $mensaje]);
    }

     public function obtenerContactos($usuario_id) {
        //busca los usuarios con los que tengas mensajes o que te hayan enviado
        //tambien te pone a tus instructores de los cursos que te has inscrito
        $query = "SELECT DISTINCT u.id, u.nombre, u.email, u.rol
                  FROM usuarios u
                  WHERE u.id != :usuario_id AND u.activo = 1 AND (
                      u.id IN (SELECT receptor_id FROM mensajes WHERE emisor_id = :usuario_id)
                      OR 
                      u.id IN (SELECT emisor_id FROM mensajes WHERE receptor_id = :usuario_id)
                      OR
                      u.id IN (
                          SELECT c.instructor_id 
                          FROM cursos c 
                          INNER JOIN inscripciones i ON c.id = i.curso_id 
                          WHERE i.usuario_id = :usuario_id
                      )
                  )";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':usuario_id' => $usuario_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //obtener los datos de un usuario por su ID, ya bien abajo pero se me paso para la info de lso kardex y eso
    public function obtenerUsuario($id) {
        $stmt = $this->db->prepare("SELECT nombre, email, fecha_registro FROM usuarios WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>