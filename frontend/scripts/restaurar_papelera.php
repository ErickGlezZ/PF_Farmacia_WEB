<?php

session_start();

require_once __DIR__ . '/../../backend/config/Autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireRole(
    ['Administrador'],
    '/PF_Farmacia_WEB/login'
);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /PF_Farmacia_WEB/papelera');
    exit;
}

if (
    !isset($_POST['id_auditoria']) ||
    !ctype_digit((string) $_POST['id_auditoria']) ||
    (int) $_POST['id_auditoria'] <= 0
) {
    $_SESSION['mensaje'] = 'El registro seleccionado no es válido.';
    $_SESSION['tipo_mensaje'] = 'danger';

    header('Location: /PF_Farmacia_WEB/papelera');
    exit;
}

$idUsuario = $_SESSION['id_usuario'] ?? null;
$nombreUsuario = $_SESSION['usuario_autenticado'] ?? null;

if (!$idUsuario || !$nombreUsuario) {
    $_SESSION['mensaje'] = 'No se pudo identificar al usuario autenticado.';
    $_SESSION['tipo_mensaje'] = 'danger';

    header('Location: /PF_Farmacia_WEB/papelera');
    exit;
}

try {

    $farmacia = new FarmaciaFacade();

    $resultado = $farmacia->restaurarPapelera(
        (int) $_POST['id_auditoria'],
        (int) $idUsuario,
        $nombreUsuario
    );

    $_SESSION['mensaje'] =
        'Restauración completada. Se recuperaron ' .
        $resultado['cantidad'] .
        ' registro(s).';

    $_SESSION['tipo_mensaje'] = 'success';

} catch (\Throwable $e) {

    error_log('Error al restaurar papelera: ' . $e->getMessage());

    $_SESSION['mensaje'] = $e->getMessage();
    $_SESSION['tipo_mensaje'] = 'danger';
}

header('Location: /PF_Farmacia_WEB/papelera');
exit;
