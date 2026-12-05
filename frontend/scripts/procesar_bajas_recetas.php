<?php

session_start();

// Cargar el autoload
require_once __DIR__ . '/../../backend/config/Autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireRole(
    ['Administrador'],
    '../pages/login.php'
);

// Verificar que la petición sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/recetas/consultar.php");
    exit;
}

// Verificar que se haya recibido el ID
if (!isset($_POST['ID_Receta']) || !ctype_digit($_POST['ID_Receta']) || (int)$_POST['ID_Receta'] <= 0) {

    $_SESSION['mensaje'] = "El ID de la receta no es válido.";
    $_SESSION['tipo_mensaje'] = "danger";

    header("Location: ../pages/recetas/consultar.php");
    exit;
}

try {

    // Obtener la identidad del usuario autenticado
    $idUsuario = $_SESSION['id_usuario'] ?? null;
    $nombreUsuario = $_SESSION['usuario_autenticado'] ?? null;

    // Crear la fachada
    $farmacia = new FarmaciaFacade();

    // Ejecutar eliminación auditada
    $resultado = $farmacia->eliminarReceta(
        (int)$_POST['ID_Receta'],
        $idUsuario,
        $nombreUsuario
    );

    if ($resultado) {

        $_SESSION['mensaje'] =
            "Receta eliminada exitosamente. La operación quedó registrada en la auditoría.";
        $_SESSION['tipo_mensaje'] = "success";

    } else {

        $_SESSION['mensaje'] = "No se encontró la receta que intentas eliminar.";
        $_SESSION['tipo_mensaje'] = "warning";

    }

    header("Location: ../pages/recetas/consultar.php");
    exit;

} catch (\Throwable $e) {

    error_log('Error al eliminar receta: ' . $e->getMessage());

    $_SESSION['mensaje'] =
        "No fue posible eliminar la receta. La operación no se completó.";
    $_SESSION['tipo_mensaje'] = "danger";

    header("Location: ../pages/recetas/consultar.php");
    exit;
}
