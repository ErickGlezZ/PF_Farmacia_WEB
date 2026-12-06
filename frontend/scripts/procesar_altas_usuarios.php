<?php

session_start();

require_once __DIR__ . '/../../backend/config/Autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;

// Rutas de redirección.
$rutaFormulario = '/PF_Farmacia_WEB/frontend/pages/usuarios/registrar_usuario.php';
$rutaUsuarios = '/PF_Farmacia_WEB/frontend/pages/usuarios/gestion_usuarios.php';

// Verificar que solamente el administrador pueda ejecutar el registro.
AuthMiddleware::requireRole(
    ['Administrador'],
    '/PF_Farmacia_WEB/login'
);

// Verificar que la petición sea POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $rutaFormulario");
    exit;
}

// Obtener los datos del formulario.
$nombre = trim($_POST['nombre'] ?? '');
$usuario = trim($_POST['usuario'] ?? '');
$password = $_POST['password'] ?? '';
$rol = $_POST['rol'] ?? '';

// Conservar los datos para recuperarlos si ocurre un error.
$_SESSION['datos_usuario'] = [
    'nombre' => $nombre,
    'usuario' => $usuario,
    'rol' => $rol
];

// Validar que los campos estén completos.
if (
    $nombre === '' ||
    $usuario === '' ||
    $password === '' ||
    $rol === ''
) {
    $_SESSION['mensaje'] = 'Todos los campos son obligatorios.';
    $_SESSION['tipo_mensaje'] = 'danger';

    header("Location: $rutaFormulario");
    exit;
}

// Validar nombre de usuario.
if (
    strlen($usuario) < 3 ||
    strlen($usuario) > 50 ||
    !preg_match('/^[a-zA-Z0-9_.-]+$/', $usuario)
) {
    $_SESSION['mensaje'] = 'El nombre de usuario no tiene un formato válido.';
    $_SESSION['tipo_mensaje'] = 'danger';

    header("Location: $rutaFormulario");
    exit;
}

// Validar contraseña.
if (strlen($password) < 12) {
    $_SESSION['mensaje'] = 'La contraseña debe contener al menos 12 caracteres.';
    $_SESSION['tipo_mensaje'] = 'danger';

    header("Location: $rutaFormulario");
    exit;
}

// Validar rol permitido.
if (!in_array($rol, ['Administrador', 'Empleado'], true)) {
    $_SESSION['mensaje'] = 'El tipo de cuenta seleccionado no es válido.';
    $_SESSION['tipo_mensaje'] = 'danger';

    header("Location: $rutaFormulario");
    exit;
}

try {

    // Crear la fachada.
    $farmacia = new FarmaciaFacade();

    // Registrar usuario.
    $resultado = $farmacia->registrarUsuario(
        $nombre,
        $usuario,
        $password,
        $rol
    );

    if ($resultado) {

        unset($_SESSION['datos_usuario']);

        $_SESSION['mensaje'] = 'Usuario registrado correctamente.';
        $_SESSION['tipo_mensaje'] = 'success';

        // Solamente si se registró correctamente, ir a la lista.
        header("Location: $rutaUsuarios");
        exit;

    } else {

        $_SESSION['mensaje'] = 'No fue posible registrar al usuario. Verifica los datos e inténtalo nuevamente.';
        $_SESSION['tipo_mensaje'] = 'danger';

        // Si falla, regresar al formulario.
        header("Location: $rutaFormulario");
        exit;
    }

} catch (Throwable $e) {

    // Guardar el error técnico en el registro de errores del servidor.
    error_log('Error al registrar usuario: ' . $e->getMessage());

    $_SESSION['mensaje'] = 'Ocurrió un error al registrar el usuario. Verifica que el nombre de usuario no esté registrado e inténtalo nuevamente.';
    $_SESSION['tipo_mensaje'] = 'danger';

    header("Location: $rutaFormulario");
    exit;
}
