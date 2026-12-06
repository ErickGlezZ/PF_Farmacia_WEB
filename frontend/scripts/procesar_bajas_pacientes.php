<?php

session_start();

// Cargar el autoload
require_once __DIR__ . '/../../backend/config/Autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;

// Verificar autenticación y permisos
AuthMiddleware::requireRole(
    ['Administrador'],
    '/PF_Farmacia_WEB/login'
);

// Verificar que la petición sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /PF_Farmacia_WEB/pacientes');
    exit;
}

// Verificar que se haya recibido el ID
if (
    !isset($_POST['id_Paciente']) ||
    !ctype_digit($_POST['id_Paciente']) ||
    (int)$_POST['id_Paciente'] <= 0
) {

    $_SESSION['mensaje'] = "El ID del paciente no es válido.";
    $_SESSION['tipo_mensaje'] = "danger";

    header('Location: /PF_Farmacia_WEB/pacientes');
    exit;
}

try {

    // Obtener la identidad del usuario autenticado
    $idUsuario = $_SESSION['id_usuario'] ?? null;
    $nombreUsuario = $_SESSION['usuario_autenticado'] ?? null;

    // Crear la fachada
    $farmacia = new FarmaciaFacade();

    // Ejecutar eliminación auditada
    $resultado = $farmacia->eliminarPaciente(
        (int)$_POST['id_Paciente'],
        $idUsuario,
        $nombreUsuario,
        $_POST['version'] ?? null
    );

    if ($resultado) {

        $_SESSION['mensaje'] =
            "Paciente y sus recetas eliminados exitosamente. La operación quedó registrada en la auditoría.";

        $_SESSION['tipo_mensaje'] = "success";

    } else {

        $_SESSION['mensaje'] =
            "No se encontró el paciente que intentas eliminar.";

        $_SESSION['tipo_mensaje'] = "warning";
    }

    header('Location: /PF_Farmacia_WEB/pacientes');
    exit;

} catch (\App\Exceptions\ConcurrentModificationException $e) {

    $_SESSION['mensaje'] = $e->getMessage();
    $_SESSION['tipo_mensaje'] = "warning";

    header('Location: /PF_Farmacia_WEB/pacientes');
    exit;

} catch (\Throwable $e) {

    error_log(
        'Error al eliminar paciente: ' . $e->getMessage()
    );

    $_SESSION['mensaje'] =
        "No fue posible eliminar el paciente. La operación no se completó.";

    $_SESSION['tipo_mensaje'] = "danger";

    header('Location: /PF_Farmacia_WEB/pacientes');
    exit;
}