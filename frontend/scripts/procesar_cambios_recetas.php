<?php

session_start();

require_once __DIR__ . '/../../backend/config/Autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;


AuthMiddleware::requireRole(
    ['Administrador', 'Empleado'],
    '/PF_Farmacia_WEB/login'
);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /PF_Farmacia_WEB/recetas');
    exit;
}

$id = $_POST['ID_Receta'] ?? '';

if (!ctype_digit((string)$id) || (int)$id <= 0) {

    $_SESSION['mensaje'] = "El ID de la receta no es válido.";
    $_SESSION['tipo_mensaje'] = "danger";

    header('Location: /PF_Farmacia_WEB/recetas');
    exit;
}

$id = (int) $id;

try {

    $farmacia = new FarmaciaFacade();

    $actualizada = $farmacia->actualizarReceta($_POST);

    if (!$actualizada) {
        unset($_SESSION['datos_receta_edicion']);
        $_SESSION['mensaje'] = "No se encontró la receta que intentas actualizar.";
        $_SESSION['tipo_mensaje'] = "warning";
        header('Location: /PF_Farmacia_WEB/recetas');
        exit;
    }

    unset($_SESSION['datos_receta_edicion']);

    $_SESSION['mensaje'] = "Receta actualizada exitosamente.";
    $_SESSION['tipo_mensaje'] = "success";

    header('Location: /PF_Farmacia_WEB/recetas');
    exit;

} catch (\App\Exceptions\ConcurrentModificationException $e) {

    unset($_SESSION['datos_receta_edicion']);
    $_SESSION['mensaje'] = $e->getMessage();
    $_SESSION['tipo_mensaje'] = "warning";

    header('Location: /PF_Farmacia_WEB/recetas/editar/' . urlencode((string)$id));
    exit;

} catch (Throwable $e) {

    $_SESSION['datos_receta_edicion'] = $_POST;


    $_SESSION['mensaje'] = $e->getMessage();
    $_SESSION['tipo_mensaje'] = "danger";

    // Regresar al formulario de edición conservando el ID
    header('Location: /PF_Farmacia_WEB/recetas/editar/' . urlencode((string)$id));
    exit;

}
