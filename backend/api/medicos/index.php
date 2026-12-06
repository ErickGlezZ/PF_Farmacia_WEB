<?php

require_once __DIR__ . '/../../config/Autoload.php';

use App\Api\middleware\ApiAuthMiddleware;
use App\Api\controllers\MedicoApiController;

// Configuración de respuesta JSON.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Permitir únicamente los métodos utilizados por la API.
$metodo = $_SERVER['REQUEST_METHOD'] ?? '';

// Verificar autenticación.
$usuario = ApiAuthMiddleware::autenticar();

if ($usuario === null) {

    http_response_code(401);

    echo json_encode([
        'ok' => false,
        'mensaje' => 'Token inválido, vencido o usuario no autorizado.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// Leer ID desde la ruta reescrita.
$id = null;

if (isset($_GET['id'])) {

    $idRecibido = $_GET['id'];

    if (
        !is_string($idRecibido) ||
        !ctype_digit($idRecibido) ||
        (int) $idRecibido <= 0
    ) {

        http_response_code(400);

        echo json_encode([
            'ok' => false,
            'mensaje' => 'El ID del médico no es válido.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $id = (int) $idRecibido;
}

// Leer el cuerpo JSON para POST, PUT y DELETE.
$datos = [];

if (in_array($metodo, ['POST', 'PUT', 'DELETE'], true)) {

    $contenido = file_get_contents('php://input');

    if ($contenido !== false && trim($contenido) !== '') {

        $datosDecodificados = json_decode($contenido, true);

        if (
            json_last_error() !== JSON_ERROR_NONE ||
            !is_array($datosDecodificados)
        ) {

            http_response_code(400);

            echo json_encode([
                'ok' => false,
                'mensaje' => 'El cuerpo de la solicitud debe contener JSON válido.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        $datos = $datosDecodificados;
    }
}

// Procesar la operación.
try {

    $controlador = new MedicoApiController();

    $resultado = $controlador->procesar(
        $metodo,
        $id,
        $datos,
        $usuario
    );

    http_response_code($resultado['status']);

    echo json_encode(
        $resultado['body'],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

} catch (\Throwable $e) {

    error_log(
        'Error en endpoint API Médicos: ' . $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'mensaje' => 'Ocurrió un error interno en la API.'
    ], JSON_UNESCAPED_UNICODE);
}
