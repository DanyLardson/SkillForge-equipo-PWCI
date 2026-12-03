<?php
class Auth {
    public static function check($rolRequerido = null) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        //validar que haya sesion
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: login.php?error=no_autorizado');
            exit;
        }

        //validar el rol
        if ($rolRequerido !== null) {
            $rolUsuario = $_SESSION['usuario_rol'];

            //si pide rol admin, dejamos pasar al Admin y al instructor.
            if ($rolRequerido === 'admin' && ($rolUsuario === 'admin' || $rolUsuario === 'instructor')) {
                return; // El instructor también es dueño de sus cursos.
            }

            //para cualquier otro rol, como instructor, validamos estrictamente.
            if ($rolUsuario !== $rolRequerido) {
                header('Location: index.php?error=sin_permisos');
                exit;
            }
        }
    }
}
?>