<?php

require_once __DIR__ . '/../../backend/config/Autoload.php';

use App\Middleware\AuthMiddleware;
use App\facade\FarmaciaFacade;

// Proteger el dashboard.
AuthMiddleware::requireRole(
    ['Administrador', 'Empleado'],
    '/PF_Farmacia_WEB/login'
);

// Zona horaria.
date_default_timezone_set('America/Mexico_City');

// Token CSRF para cerrar sesión.
if (empty($_SESSION['csrf_logout'])) {
    $_SESSION['csrf_logout'] = bin2hex(random_bytes(32));
}

// Información del usuario.
$nombreUsuario = htmlspecialchars(
    $_SESSION['nombre_usuario'] ?? 'Usuario',
    ENT_QUOTES,
    'UTF-8'
);

$rolUsuario = htmlspecialchars(
    $_SESSION['rol'] ?? 'Empleado',
    ENT_QUOTES,
    'UTF-8'
);

$esAdministrador = ($_SESSION['rol'] ?? '') === 'Administrador';

$fechaActual = date('d/m/Y');

// Función para escapar valores HTML.
$h = function ($valor) {
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

// Obtener valores de modelos sin depender de un único nombre de getter.
$obtenerValor = function ($objeto, array $metodos, array $propiedades = []) {

    if (is_array($objeto)) {
        foreach ($propiedades as $propiedad) {
            if (array_key_exists($propiedad, $objeto)) {
                return $objeto[$propiedad];
            }
        }
    }

    if (is_object($objeto)) {

        foreach ($metodos as $metodo) {
            if (method_exists($objeto, $metodo)) {
                return $objeto->$metodo();
            }
        }

        foreach ($propiedades as $propiedad) {
            if (isset($objeto->$propiedad)) {
                return $objeto->$propiedad;
            }
        }
    }

    return '';
};

// Variables iniciales.
$facade = null;
$errorDashboard = null;

$resumen = [
    'total_medicos' => 0,
    'total_pacientes' => 0,
    'total_recetas' => 0,
    'usuarios_activos' => 0,
    'recetas_mes' => 0
];

$recetas = [];
$medicos = [];
$pacientes = [];
$recetasPorMes = [];
$recetasPorMedico = [];
$actividadAuditoria = [];

// Filtros del reporte.
$fechaInicio = trim($_GET['fecha_inicio'] ?? '');
$fechaFin = trim($_GET['fecha_fin'] ?? '');
$idMedicoFiltro = trim($_GET['id_medico'] ?? '');
$idPacienteFiltro = trim($_GET['id_paciente'] ?? '');

$hayFiltrosFechas = ($fechaInicio !== '' || $fechaFin !== '');
$errorReporte = null;

try {

    $facade = new FarmaciaFacade();

    // Resumen general.
    $resumen = $facade->obtenerResumenDashboard();

    // Listados para los filtros.
    $medicos = $facade->listarMedicos();
    $pacientes = $facade->listarPacientes();

    // Datos para las gráficas.
    $recetasPorMes = $facade->obtenerRecetasPorMes();
    $recetasPorMedico = $facade->obtenerRecetasPorMedico();

    // Reporte de recetas.
    if ($hayFiltrosFechas) {

        if ($fechaInicio === '' || $fechaFin === '') {
            throw new InvalidArgumentException(
                'Debes indicar tanto la fecha inicial como la fecha final.'
            );
        }

        $recetas = $facade->obtenerReporteRecetas(
            $fechaInicio,
            $fechaFin,
            $idMedicoFiltro !== '' ? $idMedicoFiltro : null,
            $idPacienteFiltro !== '' ? $idPacienteFiltro : null
        );

    } else {

        // Sin filtros se muestran todas las recetas detalladas.
        $recetas = $facade->listarRecetasDetalladas();
    }

    // Auditoría exclusivamente para Administradores.
    if ($esAdministrador) {
        $actividadAuditoria = $facade->obtenerActividadAuditoria(10);
    }

} catch (Throwable $e) {

    if ($hayFiltrosFechas) {
        $errorReporte = $e->getMessage();
    } else {
        $errorDashboard = $e->getMessage();
    }
}

// Datos para Chart.js.
$etiquetasMeses = [];
$valoresMeses = [];

foreach ($recetasPorMes as $registro) {
    $etiquetasMeses[] = $registro['mes'];
    $valoresMeses[] = (int) $registro['total'];
}

$etiquetasMedicos = [];
$valoresMedicos = [];

foreach ($recetasPorMedico as $registro) {

    $nombreCompleto = trim(
        ($registro['Nombre'] ?? '') . ' ' .
        ($registro['Primer_Ap'] ?? '') . ' ' .
        ($registro['Segundo_Ape'] ?? '')
    );

    $etiquetasMedicos[] = $nombreCompleto;
    $valoresMedicos[] = (int) $registro['total_recetas'];
}

// Codificar datos de las gráficas de forma segura.
$datosMesesJSON = json_encode(
    [
        'labels' => $etiquetasMeses,
        'data' => $valoresMeses
    ],
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);

$datosMedicosJSON = json_encode(
    [
        'labels' => $etiquetasMedicos,
        'data' => $valoresMedicos
    ],
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Farmacias R-X</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS personalizado -->
    <link rel="stylesheet" href="/PF_Farmacia_WEB/frontend/css/dashboard.css">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* Elementos adicionales del dashboard */

        .estado-indicadores {
            color: #16a34a;
        }

        .estado-indicadores i {
            margin-right: 5px;
        }

        .estadisticas-grid {
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        }

        .estadistica-valor {
            font-size: 30px;
            font-weight: 800;
        }

        .dashboard-panel {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 25px;
            min-width: 0;
        }

        .dashboard-panel h3 {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .dashboard-panel > p {
            color: #64748b;
            font-size: 13px;
        }

        .graficas-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .grafica-contenedor {
            position: relative;
            height: 300px;
            width: 100%;
        }

        .filtros-reporte {
            display: grid;
            grid-template-columns: repeat(4, minmax(150px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .filtros-reporte label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .filtros-reporte input,
        .filtros-reporte select {
            width: 100%;
            min-height: 42px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 8px 10px;
            background: #fff;
        }

        .btn-reporte {
            border: none;
            background:  var(--color-green);
            color: white;
            border-radius: 8px;
            padding: 11px 16px;
            font-weight: 600;
            min-height: 42px;
        }

        .btn-reporte:hover {
            background: #77D6B4;
        }

        .btn-limpiar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 10px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            text-decoration: none;
            color: #334155;
            font-weight: 600;
        }

        .tabla-dashboard {
            overflow-x: auto;
        }

        .tabla-dashboard table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 850px;
        }

        .tabla-dashboard th {
            background: #f1f5f9;
            color: #334155;
            font-weight: 700;
            padding: 13px;
            text-align: left;
            white-space: nowrap;
        }

        .tabla-dashboard td {
            padding: 13px;
            border-bottom: 1px solid #e5e7eb;
            color: #475569;
        }

        .tabla-dashboard tbody tr:hover {
            background: #f8fafc;
        }

        .estado-auditoria {
            display: inline-block;
            border-radius: 20px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 700;
        }

        .estado-eliminado {
            color: #b91c1c;
            background: #fee2e2;
        }

        .estado-restaurado {
            color: #15803d;
            background: #dcfce7;
        }

        .tipo-operacion {
            font-size: 11px;
            font-weight: 700;
            color: #475569;
        }

        .alerta-dashboard {
            border-radius: 10px;
            padding: 13px 16px;
            margin-bottom: 20px;
        }

        .sin-registros {
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

        .acciones-admin {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .acciones-admin a {
            text-decoration: none;
        }

        @media (max-width: 900px) {
            .graficas-grid {
                grid-template-columns: 1fr;
            }

            .filtros-reporte {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 550px) {
            .filtros-reporte {
                grid-template-columns: 1fr;
            }

            .grafica-contenedor {
                height: 250px;
            }
        }
    </style>

</head>

<body>

<div class="contenedor">

    <!-- MENÚ LATERAL -->
    <aside class="sidebar">

        <div class="sidebar-logo">

            <span class="logo-icon">
                <i class="bi bi-capsule-pill"></i>
            </span>

            <span class="logo-text">
                <strong>Farmacias R-X</strong>
                <small>Sistema de gestión</small>
            </span>

        </div>

        <div class="sidebar-menu">

            <p class="menu-titulo">MENÚ PRINCIPAL</p>

            <a href="/PF_Farmacia_WEB/dashboard" class="menu-enlace activo">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Panel principal</span>
            </a>

            <a href="/PF_Farmacia_WEB/medicos" class="menu-enlace">
                <i class="bi bi-person-badge"></i>
                <span>Médicos</span>
            </a>

            <a href="/PF_Farmacia_WEB/pacientes" class="menu-enlace">
                <i class="bi bi-people"></i>
                <span>Pacientes</span>
            </a>

            <a href="/PF_Farmacia_WEB/recetas" class="menu-enlace">
                <i class="bi bi-file-medical"></i>
                <span>Recetas</span>
            </a>

            <?php if ($esAdministrador): ?>

                <p class="menu-titulo menu-titulo-secundario">
                    ADMINISTRACIÓN
                </p>

                <a href="/PF_Farmacia_WEB/frontend/pages/usuarios/gestion_usuarios.php" class="menu-enlace">
                    <i class="bi bi-person-gear"></i>
                    <span>Gestión de usuarios</span>
                </a>

                <a href="/PF_Farmacia_WEB/papelera" class="menu-enlace">
                    <i class="bi bi-trash3"></i>
                    <span>Papelera</span>
                </a>

            <?php endif; ?>

        </div>

        <!-- INFORMACIÓN DEL USUARIO -->
        <div class="sidebar-user">

            <div class="user-avatar">
                <i class="bi bi-person-fill"></i>
            </div>

            <div class="user-details">
                <strong><?php echo $nombreUsuario; ?></strong>
                <span><?php echo $rolUsuario; ?></span>
            </div>

            <span class="user-status" title="Sesión activa"></span>

        </div>

        <!-- CERRAR SESIÓN -->
        <div class="sidebar-footer">

            <form
                action="/PF_Farmacia_WEB/frontend/scripts/procesar_logout.php"
                method="POST"
                x-data="{ cerrandoSesion: false }"
                @submit="cerrandoSesion = true"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo $h($_SESSION['csrf_logout']); ?>"
                >

                <button
                    type="submit"
                    class="btn-logout"
                    :disabled="cerrandoSesion"
                >

                    <template x-if="!cerrandoSesion">
                        <span>
                            <i class="bi bi-box-arrow-left"></i>
                            <span>Cerrar sesión</span>
                        </span>
                    </template>

                    <template x-if="cerrandoSesion">
                        <span>
                            <i class="bi bi-hourglass-split"></i>
                            <span>Cerrando sesión...</span>
                        </span>
                    </template>

                </button>

            </form>

        </div>

    </aside>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="contenido">

        <!-- ENCABEZADO -->
        <header class="encabezado">

            <div class="encabezado-titulo">

                <span class="breadcrumb-text">
                    FARMACIAS R-X / INICIO
                </span>

                <h1>Panel principal</h1>

                <p>
                    Consulta y administra la información general de tu farmacia.
                </p>

            </div>

            <div class="encabezado-derecha">

                <div class="fecha-actual">
                    <i class="bi bi-calendar3"></i>
                    <span><?php echo $fechaActual; ?></span>
                </div>

                <div class="usuario-info">

                    <div class="usuario-avatar">
                        <i class="bi bi-person-fill"></i>
                    </div>

                    <div>
                        <strong><?php echo $nombreUsuario; ?></strong>
                        <span><?php echo $rolUsuario; ?></span>
                    </div>

                </div>

            </div>

        </header>

        <!-- ERROR GENERAL -->
        <?php if ($errorDashboard !== null): ?>

            <div class="alert alert-danger alerta-dashboard">
                <i class="bi bi-exclamation-triangle-fill"></i>
                No fue posible cargar toda la información del dashboard:
                <?php echo $h($errorDashboard); ?>
            </div>

        <?php endif; ?>

        <!-- BIENVENIDA -->
        <section class="bienvenida">

            <div class="bienvenida-contenido">

                <span class="bienvenida-etiqueta">
                    <i class="bi bi-stars"></i>
                    ESPACIO DE TRABAJO
                </span>

                <h2>
                    ¡Hola, <?php echo $nombreUsuario; ?>!
                </h2>

                <p>
                    Aquí puedes consultar la información de médicos,
                    pacientes y recetas, y mantener organizada la operación
                    de tu farmacia.
                </p>

                <a href="/PF_Farmacia_WEB/medicos" class="btn-bienvenida">
                    Explorar el sistema
                    <i class="bi bi-arrow-right"></i>
                </a>

            </div>

            <div class="bienvenida-ilustracion">

                <div class="ilustracion-circulo circulo-uno"></div>
                <div class="ilustracion-circulo circulo-dos"></div>

                <div class="ilustracion-icono">
                    <i class="bi bi-capsule-pill"></i>
                </div>

                <i class="bi bi-heart-pulse icono-flotante icono-flotante-uno"></i>
                <i class="bi bi-clipboard2-pulse icono-flotante icono-flotante-dos"></i>

            </div>

        </section>

        <!-- INDICADORES -->
        <section class="seccion-estadisticas">

            <div class="seccion-encabezado">

                <div>
                    <span class="subtitulo-seccion">VISTA GENERAL</span>
                    <h2>Resumen del sistema</h2>
                    <p>Indicadores generales de los registros almacenados.</p>
                </div>

                <span class="estado-indicadores">
                    <i class="bi bi-check-circle-fill"></i>
                    Datos actualizados
                </span>

            </div>

            <div class="estadisticas-grid">

                <!-- MÉDICOS -->
                <article class="tarjeta-estadistica">

                    <div class="estadistica-superior">

                        <div class="tarjeta-icono icono-medicos">
                            <i class="bi bi-person-badge"></i>
                        </div>

                        <span class="estadistica-etiqueta">MÉDICOS</span>

                    </div>

                    <div class="estadistica-datos">
                        <h3 class="estadistica-valor">
                            <?php echo (int) $resumen['total_medicos']; ?>
                        </h3>
                        <p>Total de médicos registrados</p>
                    </div>

                    <div class="estadistica-pie">
                        <a href="/PF_Farmacia_WEB/medicos">
                            Consultar médicos
                            <i class="bi bi-arrow-up-right"></i>
                        </a>
                    </div>

                </article>

                <!-- PACIENTES -->
                <article class="tarjeta-estadistica">

                    <div class="estadistica-superior">

                        <div class="tarjeta-icono icono-pacientes">
                            <i class="bi bi-people"></i>
                        </div>

                        <span class="estadistica-etiqueta">PACIENTES</span>

                    </div>

                    <div class="estadistica-datos">
                        <h3 class="estadistica-valor">
                            <?php echo (int) $resumen['total_pacientes']; ?>
                        </h3>
                        <p>Total de pacientes registrados</p>
                    </div>

                    <div class="estadistica-pie">
                        <a href="/PF_Farmacia_WEB/pacientes">
                            Consultar pacientes
                            <i class="bi bi-arrow-up-right"></i>
                        </a>
                    </div>

                </article>

                <!-- RECETAS -->
                <article class="tarjeta-estadistica">

                    <div class="estadistica-superior">

                        <div class="tarjeta-icono icono-recetas">
                            <i class="bi bi-file-medical"></i>
                        </div>

                        <span class="estadistica-etiqueta">RECETAS</span>

                    </div>

                    <div class="estadistica-datos">
                        <h3 class="estadistica-valor">
                            <?php echo (int) $resumen['total_recetas']; ?>
                        </h3>
                        <p>Total de recetas registradas</p>
                    </div>

                    <div class="estadistica-pie">
                        <a href="/PF_Farmacia_WEB/recetas">
                            Consultar recetas
                            <i class="bi bi-arrow-up-right"></i>
                        </a>
                    </div>

                </article>

                <!-- USUARIOS ACTIVOS -->
                <article class="tarjeta-estadistica">

                    <div class="estadistica-superior">

                        <div class="tarjeta-icono icono-medicos">
                            <i class="bi bi-person-check"></i>
                        </div>

                        <span class="estadistica-etiqueta">USUARIOS ACTIVOS</span>

                    </div>

                    <div class="estadistica-datos">
                        <h3 class="estadistica-valor">
                            <?php echo (int) $resumen['usuarios_activos']; ?>
                        </h3>
                        <p>Cuentas habilitadas en el sistema</p>
                    </div>

                    <div class="estadistica-pie">
                        <?php if ($esAdministrador): ?>
                            <a href="/PF_Farmacia_WEB/frontend/pages/usuarios/gestion_usuarios.php">
                                Gestionar usuarios
                                <i class="bi bi-arrow-up-right"></i>
                            </a>
                        <?php else: ?>
                            <span>Usuarios del sistema</span>
                        <?php endif; ?>
                    </div>

                </article>

                <!-- RECETAS DEL MES -->
                <article class="tarjeta-estadistica">

                    <div class="estadistica-superior">

                        <div class="tarjeta-icono icono-recetas">
                            <i class="bi bi-calendar-check"></i>
                        </div>

                        <span class="estadistica-etiqueta">RECETAS DEL MES</span>

                    </div>

                    <div class="estadistica-datos">
                        <h3 class="estadistica-valor">
                            <?php echo (int) $resumen['recetas_mes']; ?>
                        </h3>
                        <p>Recetas registradas durante este mes</p>
                    </div>

                    <div class="estadistica-pie">
                        <a href="#reporte-recetas">
                            Consultar reporte
                            <i class="bi bi-arrow-up-right"></i>
                        </a>
                    </div>

                </article>

            </div>

        </section>

        <!-- GRÁFICAS -->
        <section class="seccion-relaciones">

            <div class="seccion-encabezado">

                <div>
                    <span class="subtitulo-seccion">ANÁLISIS DE INFORMACIÓN</span>
                    <h2>Estadísticas de recetas</h2>
                    <p>Distribución de recetas registradas en el sistema.</p>
                </div>

                <span class="etiqueta-relaciones">
                    <i class="bi bi-bar-chart-line"></i>
                    Estadísticas
                </span>

            </div>

            <div class="graficas-grid">

                <div class="dashboard-panel">

                    <h3>Recetas por mes</h3>

                    <p>
                        Cantidad de recetas registradas durante los últimos meses.
                    </p>

                    <div class="grafica-contenedor">
                        <canvas id="graficaRecetasMes"></canvas>
                    </div>

                </div>

                <div class="dashboard-panel">

                    <h3>Recetas por médico</h3>

                    <p>
                        Comparación de recetas asociadas a cada médico.
                    </p>

                    <div class="grafica-contenedor">
                        <canvas id="graficaRecetasMedico"></canvas>
                    </div>

                </div>

            </div>

        </section>

        <!-- REPORTES -->
        <section class="seccion-accesos" id="reporte-recetas">

            <div class="seccion-encabezado">

                <div>
                    <span class="subtitulo-seccion">CONSULTA DE INFORMACIÓN</span>
                    <h2>Reporte de recetas</h2>
                    <p>Filtra los registros por fechas, médico o paciente.</p>
                </div>

            </div>

            <div class="dashboard-panel">

                <form id="formReporte" method="GET" action="/PF_Farmacia_WEB/dashboard">

                    <div class="filtros-reporte">

                        <div>
                            <label for="fecha_inicio">Fecha inicial</label>

                            <input
                                type="date"
                                id="fecha_inicio"
                                name="fecha_inicio"
                                value="<?php echo $h($fechaInicio); ?>"
                            >
                        </div>

                        <div>
                            <label for="fecha_fin">Fecha final</label>

                            <input
                                type="date"
                                id="fecha_fin"
                                name="fecha_fin"
                                value="<?php echo $h($fechaFin); ?>"
                            >
                        </div>

                        <div>
                            <label for="id_medico">Médico</label>

                            <select id="id_medico" name="id_medico">

                                <option value="">Todos los médicos</option>

                                <?php foreach ($medicos as $medico): ?>

                                    <?php
                                    $id = $obtenerValor(
                                        $medico,
                                        ['getIdMedico', 'getId_Medico'],
                                        ['id_Medico', 'id_medico']
                                    );

                                    $nombre = $obtenerValor(
                                        $medico,
                                        ['getNombre'],
                                        ['Nombre', 'nombre']
                                    );

                                    $primerApellido = $obtenerValor(
                                        $medico,
                                        ['getPrimerAp', 'getPrimer_Ap'],
                                        ['Primer_Ap']
                                    );

                                    $segundoApellido = $obtenerValor(
                                        $medico,
                                        ['getSegundoApe', 'getSegundo_Ape'],
                                        ['Segundo_Ape']
                                    );

                                    $nombreCompleto = trim(
                                        $nombre . ' ' .
                                        $primerApellido . ' ' .
                                        $segundoApellido
                                    );
                                    ?>

                                    <option
                                        value="<?php echo $h($id); ?>"
                                        <?php echo ((string) $idMedicoFiltro === (string) $id) ? 'selected' : ''; ?>
                                    >
                                        <?php echo $h($nombreCompleto); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div>
                            <label for="id_paciente">Paciente</label>

                            <select id="id_paciente" name="id_paciente">

                                <option value="">Todos los pacientes</option>

                                <?php foreach ($pacientes as $paciente): ?>

                                    <?php
                                    $id = $obtenerValor(
                                        $paciente,
                                        ['getIdPaciente', 'getId_Paciente'],
                                        ['id_Paciente', 'id_paciente']
                                    );

                                    $nombre = $obtenerValor(
                                        $paciente,
                                        ['getNombre'],
                                        ['Nombre', 'nombre']
                                    );

                                    $primerApellido = $obtenerValor(
                                        $paciente,
                                        ['getPrimerApe', 'getPrimer_Ape'],
                                        ['Primer_Ape']
                                    );

                                    $segundoApellido = $obtenerValor(
                                        $paciente,
                                        ['getSegundoApe', 'getSegundo_Ape'],
                                        ['Segundo_Ape']
                                    );

                                    $nombreCompleto = trim(
                                        $nombre . ' ' .
                                        $primerApellido . ' ' .
                                        $segundoApellido
                                    );
                                    ?>

                                    <option
                                        value="<?php echo $h($id); ?>"
                                        <?php echo ((string) $idPacienteFiltro === (string) $id) ? 'selected' : ''; ?>
                                    >
                                        <?php echo $h($nombreCompleto); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div>
                            <button type="submit" class="btn-reporte w-100">
                                <i class="bi bi-search"></i>
                                Generar reporte
                            </button>
                        </div>

                        <div>
                            <a href="/PF_Farmacia_WEB/dashboard" class="btn-limpiar w-100">
                                <i class="bi bi-eraser"></i>
                                Limpiar filtros
                            </a>
                        </div>

                    </div>

                </form>

                <div class="mt-3 text-muted small">
                    <i class="bi bi-info-circle"></i>
                    Si no seleccionas fechas, se mostrarán todas las recetas.
                    Para filtrar por médico o paciente, también debes indicar
                    un rango de fechas.
                </div>

            </div>

            <div id="reporteResultados">

            <?php if ($errorReporte !== null): ?>

                <div class="alert alert-danger alerta-dashboard">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <?php echo $h($errorReporte); ?>
                </div>

            <?php endif; ?>

            <div class="dashboard-panel">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

                    <div>
                        <h3>Resultados del reporte</h3>

                        <p class="mb-0">
                            <?php echo count($recetas); ?> registro(s) encontrado(s).
                        </p>
                    </div>

                    <span class="badge text-bg-primary">
                        <?php echo $hayFiltrosFechas ? 'Reporte filtrado' : 'Todos los registros'; ?>
                    </span>

                </div>

                <div class="tabla-dashboard">

                    <table>

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha</th>
                                <th>Medicamento</th>
                                <th>Cantidad</th>
                                <th>Médico</th>
                                <th>Paciente</th>
                                <th>Especialidad</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($recetas)): ?>

                                <tr>
                                    <td colspan="7" class="sin-registros">
                                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                        No se encontraron recetas.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($recetas as $receta): ?>

                                    <tr>

                                        <td>
                                            #<?php echo (int) $receta['ID_Receta']; ?>
                                        </td>

                                        <td>
                                            <?php echo $h($receta['Fecha']); ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?php echo $h($receta['Medicamento']); ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?php
                                            echo (int) $receta['Cantidad'] . ' ' .
                                                $h($receta['Unidad']);
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo $h(
                                                trim(
                                                    $receta['Nombre_Medico'] . ' ' .
                                                    $receta['Primer_Ap_Medico'] . ' ' .
                                                    $receta['Segundo_Ape_Medico']
                                                )
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo $h(
                                                trim(
                                                    $receta['Nombre_Paciente'] . ' ' .
                                                    $receta['Primer_Ap_Paciente'] . ' ' .
                                                    $receta['Segundo_Ape_Paciente']
                                                )
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <?php echo $h($receta['Especialidad']); ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

        <!-- ACCESOS RÁPIDOS -->
        <section class="seccion-accesos">

            <div class="seccion-encabezado">

                <div>
                    <span class="subtitulo-seccion">ACCIONES FRECUENTES</span>
                    <h2>Accesos rápidos</h2>
                    <p>Ingresa directamente a las operaciones principales.</p>
                </div>

            </div>

            <div class="accesos-grid">

                <a href="/PF_Farmacia_WEB/medicos/registrar" class="tarjeta-acceso">

                    <div class="acceso-icono acceso-medico">
                        <i class="bi bi-person-plus"></i>
                    </div>

                    <div class="acceso-contenido">
                        <h3>Registrar médico</h3>
                        <p>Agregar un profesional al sistema.</p>
                    </div>

                    <i class="bi bi-arrow-up-right acceso-flecha"></i>

                </a>

                <a href="/PF_Farmacia_WEB/pacientes/registrar" class="tarjeta-acceso">

                    <div class="acceso-icono acceso-paciente">
                        <i class="bi bi-person-add"></i>
                    </div>

                    <div class="acceso-contenido">
                        <h3>Registrar paciente</h3>
                        <p>Agregar un nuevo paciente.</p>
                    </div>

                    <i class="bi bi-arrow-up-right acceso-flecha"></i>

                </a>

                <a href="/PF_Farmacia_WEB/recetas/registrar" class="tarjeta-acceso">

                    <div class="acceso-icono acceso-receta">
                        <i class="bi bi-file-earmark-plus"></i>
                    </div>

                    <div class="acceso-contenido">
                        <h3>Registrar receta</h3>
                        <p>Crear un nuevo registro de receta.</p>
                    </div>

                    <i class="bi bi-arrow-up-right acceso-flecha"></i>

                </a>

            </div>

        </section>

        <!-- AUDITORÍA: SOLO ADMINISTRADOR -->
        <?php if ($esAdministrador): ?>

            <section class="seccion-actividad">

                <div class="seccion-encabezado">

                    <div>
                        <span class="subtitulo-seccion">SEGUIMIENTO Y SEGURIDAD</span>
                        <h2>Actividad reciente</h2>
                        <p>Últimas eliminaciones y restauraciones registradas.</p>
                    </div>

                    <div class="acciones-admin">

                        <a href="/PF_Farmacia_WEB/papelera" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-trash3"></i>
                            Abrir papelera
                        </a>

                    </div>

                </div>

            <div class="dashboard-panel">

                    <div class="tabla-dashboard">

                        <table>

                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tabla</th>
                                    <th>ID registro</th>
                                    <th>Tipo de operación</th>
                                    <th>Usuario</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($actividadAuditoria)): ?>

                                    <tr>
                                        <td colspan="6" class="sin-registros">
                                            <i class="bi bi-clipboard2-data fs-3 d-block mb-2"></i>
                                            No hay actividad registrada.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($actividadAuditoria as $actividad): ?>

                                        <tr>

                                            <td>
                                                <?php echo $h($actividad['fecha_eliminacion']); ?>
                                            </td>

                                            <td>
                                                <?php echo $h(ucfirst($actividad['tabla_origen'])); ?>
                                            </td>

                                            <td>
                                                #<?php echo (int) $actividad['id_registro']; ?>
                                            </td>

                                            <td>
                                                <span class="tipo-operacion">
                                                    <?php
                                                    echo $actividad['tipo_eliminacion'] === 'POR_PACIENTE'
                                                        ? 'POR PACIENTE'
                                                        : 'INDIVIDUAL';
                                                    ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?php echo $h($actividad['nombre_usuario'] ?? 'No disponible'); ?>
                                            </td>

                                            <td>

                                                <?php if ($actividad['estado'] === 'Restaurado'): ?>

                                                    <span class="estado-auditoria estado-restaurado">
                                                        Restaurado
                                                    </span>

                                                <?php else: ?>

                                                    <span class="estado-auditoria estado-eliminado">
                                                        Eliminado
                                                    </span>

                                                <?php endif; ?>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <div class="mt-3 text-muted small">
                        <i class="bi bi-info-circle"></i>
                        Las operaciones relacionadas pueden compartir el mismo
                        identificador de operación en la auditoría.
                    </div>

                </div>

            </div>

            </section>

        <?php endif; ?>

        <!-- PIE DE PÁGINA -->
        <footer class="dashboard-footer">

            <span>© 2026 Farmacias R-X</span>

            <span>
                Sistema de gestión farmacéutica
                <i class="bi bi-heart-pulse"></i>
            </span>

        </footer>

    </main>

</div>

<!-- GRÁFICAS -->
<script>

document.addEventListener('DOMContentLoaded', function () {

    const datosMeses = <?php echo $datosMesesJSON ?: '{"labels":[],"data":[]}'; ?>;
    const datosMedicos = <?php echo $datosMedicosJSON ?: '{"labels":[],"data":[]}'; ?>;

    // Gráfica de recetas por mes.
    const elementoMeses = document.getElementById('graficaRecetasMes');

    if (elementoMeses) {

        new Chart(elementoMeses, {
            type: 'bar',

            data: {
                labels: datosMeses.labels,

                datasets: [{
                    label: 'Recetas registradas',
                    data: datosMeses.data,
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });

    }

    // Gráfica de recetas por médico.
    const elementoMedicos = document.getElementById('graficaRecetasMedico');

    if (elementoMedicos) {

        new Chart(elementoMedicos, {
            type: 'doughnut',

            data: {
                labels: datosMedicos.labels,

                datasets: [{
                    label: 'Recetas',
                    data: datosMedicos.data,
                    borderWidth: 2
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

    }

});




document.addEventListener('DOMContentLoaded', function () {

    const formulario = document.getElementById('formReporte');

    if (!formulario) return;

    formulario.addEventListener('submit', async function (event) {

        event.preventDefault();

        const boton = formulario.querySelector('button[type="submit"]');
        const textoOriginal = boton.innerHTML;

        // Obtener los filtros seleccionados.
        const datos = new FormData(formulario);

        const parametros = new URLSearchParams(datos);

        const url = new URL(
            formulario.action,
            window.location.origin
        );

        url.search = parametros.toString();

        try {

            // Mostrar estado de carga.
            boton.disabled = true;

            boton.innerHTML = `
                <span class="spinner-border spinner-border-sm me-2"></span>
                Generando reporte...
            `;

            const respuesta = await fetch(url, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });

            if (!respuesta.ok) {
                throw new Error('No fue posible generar el reporte.');
            }

            // Recibir el HTML generado por PHP.
            const html = await respuesta.text();

            const documento = new DOMParser().parseFromString(
                html,
                'text/html'
            );

            // Localizar los resultados nuevos.
            const resultadosNuevos = documento.getElementById(
                'reporteResultados'
            );

            const resultadosActuales = document.getElementById(
                'reporteResultados'
            );

            if (!resultadosNuevos || !resultadosActuales) {
                throw new Error('No se encontraron los resultados del reporte.');
            }

            // Actualizar exclusivamente la sección de resultados.
            resultadosActuales.replaceWith(resultadosNuevos);

            // Actualizar la URL sin recargar la página.
            window.history.pushState(
                {},
                '',
                url.pathname + url.search
            );

        } catch (error) {

            console.error('Error al generar el reporte:', error);

            alert(
                'Ocurrió un problema al generar el reporte. Inténtalo nuevamente.'
            );

        } finally {

            // Restaurar el botón.
            boton.disabled = false;
            boton.innerHTML = textoOriginal;

        }

    });

});


</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="/PF_Farmacia_WEB/frontend/scripts/sesion.js?v=<?= filemtime(__DIR__ . '/../scripts/sesion.js') ?>"></script>

</body>
</html>
