<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../backend/config/autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;

// Verificar permisos
AuthMiddleware::requireRole(
    ['Administrador', 'Empleado'],
    '/PF_Farmacia_WEB/login'
);

try {

    // Crear fachada
    $farmacia = new FarmaciaFacade();

    // Obtener médicos
    $medicos = $farmacia->listarMedicos();

    $resultado = [];

    // Convertir los objetos a arreglos para JSON
    foreach ($medicos as $medico) {

        $resultado[] = [
            'id' => $medico->getIdMedico(),
            'ssn' => $medico->getSSN(),
            'nombre' => $medico->getNombre(),
            'primerAp' => $medico->getPrimerAp(),
            'segundoAp' => $medico->getSegundoApe(),
            'especialidad' => $medico->getEspecialidad(),
            'experiencia' => $medico->getAñosExperiencia(),
            'version' => $medico->getVersion()
        ];

    }

    echo json_encode(
        [
            'success' => true,
            'medicos' => $resultado
        ],
        JSON_UNESCAPED_UNICODE
    );

} catch (Throwable $e) {

    // Registrar el error real en el servidor
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'mensaje' => 'No fue posible consultar los médicos.'
    ]);

}
