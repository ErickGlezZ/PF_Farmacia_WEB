<?php

use App\Api\controllers\RecetaApiController;
use App\Api\middleware\ApiAuthMiddleware;

require_once __DIR__ . '/../../config/Autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {

    // ==========================================
    // AUTENTICAR SOLICITUD
    // ==========================================

    $usuario = ApiAuthMiddleware::autenticar();

    if ($usuario === null) {
        http_response_code(401);

        echo json_encode([
            'ok' => false,
            'mensaje' => 'No autorizado. Token inválido o expirado.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // ==========================================
    // OBTENER MÉTODO HTTP
    // ==========================================

    $metodo = $_SERVER['REQUEST_METHOD'];

    // ==========================================
    // OBTENER ID DE LA URL
    // ==========================================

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
                'mensaje' => 'El ID de la receta no es válido.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        $id = (int)$_GET['id'];
    }

    // ==========================================
    // LEER CUERPO JSON
    // ==========================================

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
                    'mensaje' => 'El cuerpo de la solicitud JSON no es válido.'
                ], JSON_UNESCAPED_UNICODE);

                exit;
            }
        }
    }

    // ==========================================
    // EJECUTAR CONTROLADOR
    // ==========================================

    $controlador = new RecetaApiController();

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
        'Error en API de recetas: ' . $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'mensaje' => 'Ocurrió un error interno en el servidor.'
    ], JSON_UNESCAPED_UNICODE);
}
