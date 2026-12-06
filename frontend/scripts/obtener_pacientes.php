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
    $pacientes = $farmacia->listarPacientes();
    $medicosPorId = [];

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

    $resultado = [];

    foreach ($pacientes as $paciente) {
        $idMedico = $paciente->getIdMedicoCabecera();

        $resultado[] = [
            'id' => $paciente->getIdPaciente(),
            'ssn' => $paciente->getSSN(),
            'nombre' => $paciente->getNombre(),
            'primerAp' => $paciente->getPrimerApe(),
            'segundoAp' => $paciente->getSegundoApe(),
            'edad' => $paciente->getEdad(),
            'medico' => ($idMedico !== null && isset($medicosPorId[$idMedico]))
                ? $medicosPorId[$idMedico]
                : 'Sin asignar',
            'calle' => $paciente->getCalle(),
            'numero' => $paciente->getNumero(),
            'colonia' => $paciente->getColonia(),
            'codigoPostal' => $paciente->getCodigoPostal(),
            'recetas' => $farmacia->contarRecetasPaciente($paciente->getIdPaciente()),
            'version' => $paciente->getVersion()
        ];
    }

    echo json_encode([
        'success' => true,
        'pacientes' => $resultado
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'mensaje' => 'No fue posible consultar los pacientes.'
    ], JSON_UNESCAPED_UNICODE);
}