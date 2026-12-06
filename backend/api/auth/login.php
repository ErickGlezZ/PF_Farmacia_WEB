<?php

// Cargar el autoload del proyecto.
require_once __DIR__ . '/../../config/Autoload.php';

use App\Api\controllers\AuthApiController;

// Configuración de respuesta JSON.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

// Permitir únicamente solicitudes POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'ok' => false,
        'mensaje' => 'Método HTTP no permitido.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {

    // Leer el contenido enviado por Android.
    $contenido = file_get_contents('php://input');

    // Convertir JSON a un arreglo asociativo.
    $datos = json_decode($contenido, true);

    // Comprobar que el JSON sea válido.
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($datos)) {
        http_response_code(400);

        echo json_encode([
            'ok' => false,
            'mensaje' => 'El formato de los datos enviados no es válido.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // Ejecutar el controlador.
    $controlador = new AuthApiController();

    $respuesta = $controlador->login($datos);

    // Establecer código HTTP.
    http_response_code($respuesta['status']);

    // Devolver respuesta.
    echo json_encode(
        $respuesta['body'],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

} catch (\Throwable $e) {

    // Registrar el error internamente.
    error_log(
        'Error en API de autenticación: ' . $e->getMessage()
    );

    // No exponer detalles internos al cliente.
    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'mensaje' => 'Ocurrió un error interno al iniciar sesión.'
    ], JSON_UNESCAPED_UNICODE);
}
