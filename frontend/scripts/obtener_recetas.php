<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../backend/config/autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireRole(
    ['Administrador', 'Empleado'],
    '/PF_Farmacia_WEB/login'
);

try {
    $farmacia = new FarmaciaFacade();
    $medicosPorId = [];
    $pacientesPorId = [];

    foreach ($farmacia->listarMedicos() as $medico) {
        $nombreCompleto = implode(' ', array_filter([
            $medico->getNombre(),
            $medico->getPrimerAp(),
            $medico->getSegundoApe()
        ], function ($parte) {
            return $parte !== null && $parte !== '';
        }));

        $medicosPorId[$medico->getIdMedico()] = $nombreCompleto;
    }

    foreach ($farmacia->listarPacientes() as $paciente) {
        $nombreCompleto = implode(' ', array_filter([
            $paciente->getNombre(),
            $paciente->getPrimerApe(),
            $paciente->getSegundoApe()
        ], function ($parte) {
            return $parte !== null && $parte !== '';
        }));

        $pacientesPorId[$paciente->getIdPaciente()] = $nombreCompleto;
    }

    $resultado = [];

    foreach ($farmacia->listarRecetas() as $receta) {
        $resultado[] = [
            'id' => $receta->getIdReceta(),
            'medicamento' => $receta->getMedicamento(),
            'paciente' => $pacientesPorId[$receta->getIdPaciente()] ?? 'No disponible',
            'medico' => $medicosPorId[$receta->getIdMedico()] ?? 'No disponible',
            'fecha' => $receta->getFecha(),
            'cantidad' => $receta->getCantidad(),
            'unidad' => $receta->getUnidad(),
            'indicaciones' => $receta->getIndicaciones(),
            'version' => $receta->getVersion()
        ];
    }

    echo json_encode([
        'success' => true,
        'recetas' => $resultado
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'mensaje' => 'No fue posible consultar las recetas.'
    ], JSON_UNESCAPED_UNICODE);
}