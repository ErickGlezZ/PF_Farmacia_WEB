<?php

session_start();

require_once __DIR__ . '/../../backend/config/Autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;


AuthMiddleware::requireRole(
    ['Administrador', 'Empleado'],
    '/PF_Farmacia_WEB/login'
);

// Verificar que la petición sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /PF_Farmacia_WEB/recetas/registrar');
    exit;
}

$token = $_POST['submission_token'] ?? null;
$tokensAltaReceta = $_SESSION['tokens_alta_receta'] ?? [];

if (
    !is_string($token) ||
    !preg_match('/^[a-f0-9]{64}$/', $token) ||
    !is_array($tokensAltaReceta) ||
    !isset($tokensAltaReceta[$token]) ||
    !is_int($tokensAltaReceta[$token]) ||
    $tokensAltaReceta[$token] < time() - 3600
) {
    $_SESSION['mensaje'] =
        "Este formulario de receta ya fue enviado o expiró. Recarga la página para intentarlo de nuevo.";
    $_SESSION['tipo_mensaje'] = "warning";
    header('Location: /PF_Farmacia_WEB/recetas/registrar');
    exit;
}

unset($tokensAltaReceta[$token]);
$_SESSION['tokens_alta_receta'] = $tokensAltaReceta;

try {

    // Crear la fachada
    $farmacia = new FarmaciaFacade();

    // Registrar receta
    $farmacia->registrarReceta($_POST);

    unset($_SESSION['datos_receta']);

    $_SESSION['mensaje'] = "Receta registrada exitosamente.";
    $_SESSION['tipo_mensaje'] = "success";

    header('Location: /PF_Farmacia_WEB/recetas');
    exit;

} catch (\Throwable $e) {

    $_SESSION['datos_receta'] = $_POST;
    $_SESSION['mensaje'] = $e->getMessage();
    $_SESSION['tipo_mensaje'] = "danger";

    header('Location: /PF_Farmacia_WEB/recetas/registrar');
    exit;
}
