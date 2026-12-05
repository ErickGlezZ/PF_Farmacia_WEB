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
    header('Location: /PF_Farmacia_WEB/pacientes/registrar');
    exit;
}

try {

    // Crear la fachada
    $farmacia = new FarmaciaFacade();

    // Registrar paciente
    $farmacia->registrarPaciente($_POST);

    unset($_SESSION['datos_paciente']);

    $_SESSION['mensaje'] = "Paciente registrado exitosamente.";
    $_SESSION['tipo_mensaje'] = "success";

    header('Location: /PF_Farmacia_WEB/pacientes');
    exit;

} catch (\Throwable $e) {

    $_SESSION['datos_paciente'] = $_POST;
    $_SESSION['mensaje'] = $e->getMessage();
    $_SESSION['tipo_mensaje'] = "danger";

    header('Location: /PF_Farmacia_WEB/pacientes/registrar');
    exit;
}
