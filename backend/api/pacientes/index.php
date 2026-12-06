<?php

use App\Api\controllers\PacienteApiController;
use App\Api\middleware\ApiAuthMiddleware;

require_once __DIR__ . '/../../config/Autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {

    // Obtener el usuario autenticado.
    $usuario = ApiAuthMiddleware::autenticar();

    if ($usuario === null) {
        http_response_code(401);

        echo json_encode([
            'ok' => false,
            'mensaje' => 'No autorizado. Inicia sesión nuevamente.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // Obtener método HTTP.
    $metodo = $_SERVER['REQUEST_METHOD'];

    // Obtener ID desde la ruta.
    $id = null;

    if (isset($_GET['id'])) {

        if (
            !is_string($_GET['id']) ||
            !ctype_digit($_GET['id']) ||
            (int)$_GET['id'] <= 0
        ) {
            http_response_code(400);

            echo json_encode([
                'ok' => false,
                'mensaje' => 'El ID del paciente no es válido.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        $id = (int)$_GET['id'];
    }

    // Leer cuerpo JSON.
    $datos = [];

    if (in_array($metodo, ['POST', 'PUT', 'DELETE'], true)) {

        $contenido = file_get_contents('php://input');

        if ($contenido !== false && trim($contenido) !== '') {

            $datos = json_decode($contenido, true);

            if (
                json_last_error() !== JSON_ERROR_NONE ||
                !is_array($datos)
            ) {
                http_response_code(400);

                echo json_encode([
                    'ok' => false,
                    'mensaje' => 'El cuerpo de la solicitud debe contener JSON válido.'
                ], JSON_UNESCAPED_UNICODE);

                exit;
            }
        }
    }

    // Procesar solicitud.
    $controlador = new PacienteApiController();

    $respuesta = $controlador->procesar(
        $metodo,
        $id,
        $datos,
        $usuario
    );

    http_response_code($respuesta['status']);

    echo json_encode(
        $respuesta['body'],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

} catch (\Throwable $e) {

    error_log(
        'Error en API de pacientes: ' . $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'mensaje' => 'Ocurrió un error interno en la API.'
    ], JSON_UNESCAPED_UNICODE);
}
