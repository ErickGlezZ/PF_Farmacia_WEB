<?php

session_start();

require_once __DIR__ . '/../../backend/config/Autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;

// Configurar respuesta JSON
header('Content-Type: application/json; charset=utf-8');

// Proteger el endpoint
AuthMiddleware::requireRole(
    ['Administrador', 'Empleado'],
    '/PF_Farmacia_WEB/login'
);

// Aceptar únicamente peticiones GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);

    echo json_encode([
        'error' => 'Método de petición no permitido.'
    ]);

    exit;
}

try {

    // Obtener el texto de búsqueda
    $termino = $_GET['q'] ?? '';

    // Validar el término
    if (!is_string($termino) || strlen(trim($termino)) < 2) {
        echo json_encode([]);
        exit;
    }

    // Consultar pacientes mediante la fachada
    $farmacia = new FarmaciaFacade();

    $pacientes = $farmacia->buscarPacientesPorNombre($termino);

    // Preparar resultados para JSON
    $resultados = [];

    foreach ($pacientes as $paciente) {

        $resultados[] = [
            'id' => $paciente->getIdPaciente(),
            'nombre' => $paciente->getNombre(),
            'primer_apellido' => $paciente->getPrimerApe(),
            'segundo_apellido' => $paciente->getSegundoApe()
        ];
    }

    echo json_encode(
        $resultados,
        JSON_UNESCAPED_UNICODE
    );

} catch (\Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'error' => 'Ocurrió un problema al buscar pacientes.'
    ]);

}
