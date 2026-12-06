<?php

require_once __DIR__ . '/../../config/Autoload.php';

use App\Api\middleware\ApiAuthMiddleware;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

// Permitir únicamente solicitudes GET.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);

    echo json_encode([
        'ok' => false,
        'mensaje' => 'Método HTTP no permitido.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {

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

    // Respuesta de autenticación correcta.
    http_response_code(200);

    echo json_encode([
        'ok' => true,
        'mensaje' => 'Autenticación verificada correctamente.',
        'usuario' => $usuario
    ], JSON_UNESCAPED_UNICODE);

} catch (\Throwable $e) {

    error_log(
        'Error en API verificar: ' . $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'mensaje' => 'Ocurrió un error interno.'
    ], JSON_UNESCAPED_UNICODE);
}
