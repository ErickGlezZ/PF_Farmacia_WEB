<?php

session_start();

require_once __DIR__ . '/../../backend/config/Autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireRole(
    ['Administrador'],
    '/PF_Farmacia_WEB/login'
);

$filtro = $_GET['tipo'] ?? '';

$filtros = [];

if (in_array($filtro, ['medicos', 'pacientes', 'recetas'], true)) {
    $filtros['tabla_origen'] = $filtro;
}

try {

    $farmacia = new FarmaciaFacade();
    $registros = $farmacia->listarPapelera($filtros);

} catch (\Throwable $e) {

    error_log('Error al consultar papelera: ' . $e->getMessage());

    $registros = [];

    $_SESSION['mensaje'] = 'No fue posible consultar la papelera.';
    $_SESSION['tipo_mensaje'] = 'danger';
}

$mensaje = $_SESSION['mensaje'] ?? null;
$tipoMensaje = $_SESSION['tipo_mensaje'] ?? 'info';

unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);

function escapar($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function obtenerNombreRegistro($registro) {

    $datos = json_decode($registro['datos_eliminados'], true);

    if (!is_array($datos)) {
        return 'Datos no disponibles';
    }

    if ($registro['tabla_origen'] === 'medicos' ||
        $registro['tabla_origen'] === 'pacientes') {

        return trim(
            ($datos['Nombre'] ?? '') . ' ' .
            ($datos['Primer_Ape'] ?? '') . ' ' .
            ($datos['Segundo_Ape'] ?? '')
        );
    }

    return $datos['Medicamento'] ?? 'Receta';
}

function obtenerEtiqueta($tabla) {

    $etiquetas = [
        'medicos' => 'Médico',
        'pacientes' => 'Paciente',
        'recetas' => 'Receta'
    ];

    return $etiquetas[$tabla] ?? 'Registro';
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Papelera de reciclaje | Farmacias R-X</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <link
        href="/PF_Farmacia_WEB/frontend/css/dashboard.css"
        rel="stylesheet"
    >
</head>

<body>

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>
                <i class="bi bi-trash3"></i>
                Papelera de reciclaje
            </h2>

            <p class="text-muted mb-0">
                Administración de registros eliminados.
            </p>
        </div>

        <a href="/PF_Farmacia_WEB/dashboard" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
            Volver
        </a>

    </div>

    <?php if ($mensaje): ?>

        <div class="alert alert-<?php echo escapar($tipoMensaje); ?> alert-dismissible fade show">

            <?php echo escapar($mensaje); ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>

    <div class="card shadow-sm">

        <div class="card-body">

            <form method="GET" class="row g-3 mb-4">

                <div class="col-md-4">

                    <label for="tipo" class="form-label">
                        Filtrar por tipo
                    </label>

                    <select
                        name="tipo"
                        id="tipo"
                        class="form-select"
                    >

                        <option value="">Todos los registros</option>

                        <option
                            value="medicos"
                            <?php echo $filtro === 'medicos' ? 'selected' : ''; ?>
                        >
                            Médicos
                        </option>

                        <option
                            value="pacientes"
                            <?php echo $filtro === 'pacientes' ? 'selected' : ''; ?>
                        >
                            Pacientes
                        </option>

                        <option
                            value="recetas"
                            <?php echo $filtro === 'recetas' ? 'selected' : ''; ?>
                        >
                            Recetas
                        </option>

                    </select>

                </div>

                <div class="col-md-4 d-flex align-items-end">

                    <button type="submit" class="btn btn-primary me-2">
                        <i class="bi bi-funnel"></i>
                        Filtrar
                    </button>

                    <a href="/PF_Farmacia_WEB/papelera" class="btn btn-outline-secondary">
                        Limpiar
                    </a>

                </div>

            </form>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>ID auditoría</th>
                            <th>Tipo</th>
                            <th>Registro</th>
                            <th>Usuario</th>
                            <th>Fecha de eliminación</th>
                            <th>Operación</th>
                            <th>Detalles</th>
                            <th>Acción</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($registros)): ?>

                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No hay registros eliminados.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($registros as $registro): ?>

                            <?php
                                $datos = json_decode(
                                    $registro['datos_eliminados'],
                                    true
                                );

                                $datos = is_array($datos) ? $datos : [];
                            ?>

                            <tr>

                                <td>
                                    <?php echo escapar($registro['id_auditoria']); ?>
                                </td>

                                <td>
                                    <?php echo escapar(
                                        obtenerEtiqueta($registro['tabla_origen'])
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo escapar(
                                        obtenerNombreRegistro($registro)
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo escapar(
                                        $registro['nombre_usuario'] ?? 'Desconocido'
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo escapar(
                                        $registro['fecha_eliminacion']
                                    ); ?>
                                </td>

                                <td>
                                    <small>
                                        <?php echo escapar(
                                            $registro['tipo_eliminacion']
                                        ); ?>
                                    </small>
                                </td>

                                <td>

                                    <details>

                                        <summary class="text-primary">
                                            Ver datos
                                        </summary>

                                        <pre class="mt-2 small"><?php
                                            echo escapar(
                                                json_encode(
                                                    $datos,
                                                    JSON_PRETTY_PRINT |
                                                    JSON_UNESCAPED_UNICODE
                                                )
                                            );
                                        ?></pre>

                                    </details>

                                </td>

                                <td>

                                    <form
                                        method="POST"
                                        action="/PF_Farmacia_WEB/frontend/scripts/restaurar_papelera.php"
                                        onsubmit="return confirm('¿Deseas restaurar este registro?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id_auditoria"
                                            value="<?php echo escapar(
                                                $registro['id_auditoria']
                                            ); ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-success"
                                        >

                                            <i class="bi bi-arrow-counterclockwise"></i>
                                            Restaurar

                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js">
</script>

</body>
</html>
