<?php

session_start();

// Cargar el autoload
require_once __DIR__ . '/../../../backend/config/Autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;

// Proteger el dashboard
AuthMiddleware::requireRole(
    ['Administrador', 'Empleado'],
    '/PF_Farmacia_WEB/login'
);

date_default_timezone_set('America/Mexico_City');
$fechaActual = date('d/m/Y');
$nombreUsuario = htmlspecialchars($_SESSION['nombre_usuario'] ?? 'Usuario', ENT_QUOTES, 'UTF-8');
$rolUsuario = htmlspecialchars($_SESSION['rol'] ?? 'Empleado', ENT_QUOTES, 'UTF-8');
$esAdministrador = ($_SESSION['rol'] ?? '') === 'Administrador';

if (empty($_SESSION['csrf_logout'])) {
    $_SESSION['csrf_logout'] = bin2hex(random_bytes(32));
}

// Validar el ID recibido
if (
    !isset($_GET['id']) ||
    !ctype_digit($_GET['id']) ||
    (int) $_GET['id'] <= 0
) {
    $_SESSION['mensaje'] = "El ID de la receta no es válido.";
    $_SESSION['tipo_mensaje'] = "danger";

    header('Location: /PF_Farmacia_WEB/recetas');
    exit;
}

$id = (int) $_GET['id'];

try {

    // Crear la fachada
    $farmacia = new FarmaciaFacade();

    // Consultar receta
    $receta = $farmacia->consultarReceta($id);

    // Verificar que exista
    if (!$receta) {
        $_SESSION['mensaje'] = "No se encontró la receta que intentas editar.";
        $_SESSION['tipo_mensaje'] = "warning";

        header('Location: /PF_Farmacia_WEB/recetas');
        exit;
    }


} catch (Throwable $e) {

    $_SESSION['mensaje'] = "Ocurrió un error al consultar la receta.";
    $_SESSION['tipo_mensaje'] = "danger";

    header('Location: /PF_Farmacia_WEB/recetas');
    exit;
}

// Recuperar datos anteriores si hubo un error al actualizar
$datosReceta = $_SESSION['datos_receta_edicion'] ?? [];

// Limpiar datos de sesión
unset($_SESSION['datos_receta_edicion']);

// Recuperar mensaje
$mensaje = $_SESSION['mensaje'] ?? null;
$tipoMensaje = $_SESSION['tipo_mensaje'] ?? 'info';

unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);

// Obtener datos de la receta
$idReceta = $receta->getIdReceta();

$idMedico = $datosReceta['id_Medico'] ?? $receta->getIdMedico();
$idPaciente = $datosReceta['id_Paciente'] ?? $receta->getIdPaciente();

// Recuperar médico y paciente anteriores
$medicoAnterior = !empty($idMedico)
    ? $farmacia->consultarMedico($idMedico)
    : null;

$pacienteAnterior = !empty($idPaciente)
    ? $farmacia->consultarPaciente($idPaciente)
    : null;

// Configurar rango permitido para las fechas
$zonaHoraria = new DateTimeZone('America/Mexico_City');

$hoy = new DateTimeImmutable('today', $zonaHoraria);

$fechaMaxima = $hoy->format('Y-m-d');
$fechaMinima = $hoy->modify('-5 years')->format('Y-m-d');

$medicamento = $datosReceta['Medicamento'] ?? $receta->getMedicamento();
$fecha = $datosReceta['Fecha'] ?? $receta->getFecha();
$cantidad = $datosReceta['Cantidad'] ?? $receta->getCantidad();
$unidad = $datosReceta['Unidad'] ?? $receta->getUnidad();
$indicaciones = $datosReceta['Indicaciones'] ?? $receta->getIndicaciones();
$version = $datosReceta['version'] ?? $receta->getVersion();

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <title>Editar receta | Farmacias R-X</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- CSS personalizado -->
    <link rel="stylesheet" href="/PF_Farmacia_WEB/frontend/css/dashboard.css">
    <link rel="stylesheet" href="/PF_Farmacia_WEB/frontend/css/listados.css">
    <link rel="stylesheet" href="/PF_Farmacia_WEB/frontend/css/registrar.css">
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

                <a href="/PF_Farmacia_WEB/dashboard" class="menu-enlace">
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

                <a href="/PF_Farmacia_WEB/recetas" class="menu-enlace activo">
                    <i class="bi bi-file-medical"></i>
                    <span>Recetas</span>
                </a>

                <?php if ($esAdministrador): ?>
                    <p class="menu-titulo menu-titulo-secundario">ADMINISTRACIÓN</p>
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

            <div class="sidebar-user">
                <div class="user-avatar"><i class="bi bi-person-fill"></i></div>
                <div class="user-details">
                    <strong><?php echo $nombreUsuario; ?></strong>
                    <span><?php echo $rolUsuario; ?></span>
                </div>
                <span class="user-status" title="Sesión activa"></span>
            </div>

            <div class="sidebar-footer">
                <form action="/PF_Farmacia_WEB/frontend/scripts/procesar_logout.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_logout'], ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit" class="btn-logout">
                        <i class="bi bi-box-arrow-left"></i>
                        <span>Cerrar sesión</span>
                    </button>
                </form>
            </div>

        </aside>


        <!-- CONTENIDO PRINCIPAL -->
        <main class="contenido">

            <!-- MENSAJE DE ALERTA -->
            <?php if ($mensaje): ?>

                <div class="alert alert-<?= htmlspecialchars($tipoMensaje, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show"
                     role="alert">

                    <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="alert"></button>

                </div>

            <?php endif; ?>


            <!-- ENCABEZADO -->
            <header class="encabezado">
                <div class="encabezado-titulo">
                    <span class="breadcrumb-text">FARMACIAS R-X / RECETAS</span>
                    <h1>Editar receta</h1>
                    <p>Modifica la información de la receta seleccionada.</p>
                </div>

                <div class="encabezado-derecha">
                    <div class="fecha-actual">
                        <i class="bi bi-calendar3"></i>
                        <span><?php echo $fechaActual; ?></span>
                    </div>
                    <div class="usuario-info">
                        <div class="usuario-avatar"><i class="bi bi-person-fill"></i></div>
                        <div>
                            <strong><?php echo $nombreUsuario; ?></strong>
                            <span><?php echo $rolUsuario; ?></span>
                        </div>
                    </div>
                </div>
            </header>


            <!-- FORMULARIO -->
            <section class="seccion-registro">

                <div class="registro-superior">

                    <div>
                        <a href="/PF_Farmacia_WEB/recetas" class="volver-listado">
                            <i class="bi bi-arrow-left"></i>
                            Volver al listado
                        </a>

                        <h2>Información de la receta</h2>

                        <p>
                            Modifica los siguientes campos para actualizar la receta.
                        </p>
                    </div>

                </div>


                <div class="formulario-contenedor">

                    <div class="formulario-encabezado">

                        <div class="icono-formulario">
                            <i class="bi bi-pencil-square"></i>
                        </div>

                        <div>
                            <h3>Datos de la receta médica</h3>
                            <p>Los campos marcados con * son obligatorios.</p>
                        </div>

                    </div>


                    <form action="/PF_Farmacia_WEB/frontend/scripts/procesar_cambios_recetas.php" method="POST">

                        <!-- ID DE LA RECETA -->
                        <input
                            type="hidden"
                            name="ID_Receta"
                            value="<?= htmlspecialchars((string)$idReceta, ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <input
                            type="hidden"
                            name="version"
                            value="<?= htmlspecialchars((string)$version, ENT_QUOTES, 'UTF-8') ?>"
                        >


                        <!-- PERSONAL MÉDICO Y PACIENTE -->
                        <div class="grupo-formulario">

                            <h4>
                                <i class="bi bi-people"></i>
                                Médico y paciente
                            </h4>

                            <div class="row g-3">

                                <div class="col-md-6">

                                    <label for="buscar_medico" class="form-label">
                                        Médico *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="buscar_medico"
                                        placeholder="Escribe el nombre o apellido del médico"
                                        autocomplete="off"
                                        required
                                        value="<?= $medicoAnterior
                                        ? htmlspecialchars(
                                            $medicoAnterior->getNombre() . ' ' .
                                            $medicoAnterior->getPrimerAp() . ' ' .
                                            $medicoAnterior->getSegundoApe() . ' - ' .
                                            $medicoAnterior->getEspecialidad(),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        )
                                        : '' ?>"
                                    >

                                    <input
                                        type="hidden"
                                        id="id_Medico"
                                        name="id_Medico"
                                        value="<?= htmlspecialchars((string)$idMedico, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                    <div id="sugerencias_medicos" class="list-group mt-1"></div>

                                    <small class="form-text">
                                        Escribe al menos 2 caracteres para buscar un médico.
                                    </small>

                                </div>


                                <div class="col-md-6">

                                    <label for="buscar_paciente" class="form-label">
                                        Paciente *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="buscar_paciente"
                                        placeholder="Escribe el nombre o apellido del paciente"
                                        autocomplete="off"
                                        required
                                        value="<?= $pacienteAnterior
                                            ? htmlspecialchars(
                                                $pacienteAnterior->getNombre() . ' ' .
                                                $pacienteAnterior->getPrimerApe() . ' ' .
                                                $pacienteAnterior->getSegundoApe(),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            )
                                            : '' ?>"
                                    >

                                    <input
                                        type="hidden"
                                        id="id_Paciente"
                                        name="id_Paciente"
                                        value="<?= htmlspecialchars((string)$idPaciente, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                    <div id="sugerencias_pacientes" class="list-group mt-1"></div>

                                    <small class="form-text">
                                        Escribe al menos 2 caracteres para buscar un paciente.
                                    </small>

                                </div>

                            </div>

                        </div>


                        <!-- DATOS DEL MEDICAMENTO -->
                        <div class="grupo-formulario">

                            <h4>
                                <i class="bi bi-capsule"></i>
                                Datos del medicamento
                            </h4>

                            <div class="row g-3">

                                <div class="col-md-12">

                                    <label for="Medicamento" class="form-label">
                                        Medicamento *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="Medicamento"
                                        name="Medicamento"
                                        maxlength="100"
                                        placeholder="Nombre del medicamento"
                                        required
                                        value="<?= htmlspecialchars((string)$medicamento, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-6">

                                    <label for="Fecha" class="form-label">
                                        Fecha *
                                    </label>

                                    <input
                                        type="date"
                                        class="form-control"
                                        id="Fecha"
                                        name="Fecha"
                                        min="<?= $fechaMinima ?>"
                                        max="<?= $fechaMaxima ?>"
                                        required
                                        value="<?= htmlspecialchars((string)$fecha, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-3">

                                    <label for="Cantidad" class="form-label">
                                        Cantidad *
                                    </label>

                                    <input
                                    type="text"
                                    class="form-control"
                                    id="Cantidad"
                                    name="Cantidad"
                                    inputmode="numeric"
                                    maxlength="15"
                                    placeholder="Ej. 2"
                                    required
                                    value="<?= htmlspecialchars((string)$cantidad, ENT_QUOTES, 'UTF-8') ?>"
>

                                </div>


                                <div class="col-md-3">

                                    <label for="Unidad" class="form-label">
                                        Unidad *
                                    </label>

                                    <select
                                        class="form-select"
                                        id="Unidad"
                                        name="Unidad"
                                        required
                                    >

                                        <option value="">Selecciona</option>

                                        <?php
                                            $unidades = [
                                                    'Tabletas',
                                                    'Cápsulas',
                                                    'Mililitros (ml)',
                                                    'Miligramos (mg)',
                                                    'Gramos (g)',
                                                    'Inyecciones',
                                                    'Disparadores',
                                                    'Gotas',
                                                    'Piezas',
                                                    'Sobres',
                                                    'Aplicaciones'
                                                ];
                                        ?>

                                        <?php foreach ($unidades as $unidadItem): ?>

                                            <option
                                                value="<?= htmlspecialchars($unidadItem, ENT_QUOTES, 'UTF-8') ?>"
                                                <?= ($unidad === $unidadItem) ? 'selected' : '' ?>
                                            >
                                                <?= htmlspecialchars($unidadItem, ENT_QUOTES, 'UTF-8') ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>


                                <div class="col-md-12">

                                    <label for="Indicaciones" class="form-label">
                                        Indicaciones *
                                    </label>

                                    <textarea
                                        class="form-control"
                                        id="Indicaciones"
                                        name="Indicaciones"
                                        maxlength="100"
                                        rows="3"
                                        placeholder="Escribe las indicaciones del medicamento"
                                        required
                                    ><?= htmlspecialchars((string)$indicaciones, ENT_QUOTES, 'UTF-8') ?></textarea>

                                </div>

                            </div>

                        </div>


                        <!-- BOTONES -->
                        <div class="formulario-acciones">

                            <a href="/PF_Farmacia_WEB/recetas" class="btn btn-cancelar">
                                Cancelar
                            </a>

                            <button type="submit" class="btn btn-guardar">
                                <i class="bi bi-check-lg"></i>
                                Guardar cambios
                            </button>

                        </div>

                    </form>

                </div>

            </section>

        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <script>


document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // ELEMENTOS DEL FORMULARIO
    // ==========================================

    const buscarMedico = document.getElementById('buscar_medico');
    const idMedico = document.getElementById('id_Medico');
    const sugerenciasMedicos = document.getElementById('sugerencias_medicos');

    const buscarPaciente = document.getElementById('buscar_paciente');
    const idPaciente = document.getElementById('id_Paciente');
    const sugerenciasPacientes = document.getElementById('sugerencias_pacientes');

    const formulario = document.querySelector('form');


    // ==========================================
    // TEMPORIZADORES Y CONTROLADORES
    // ==========================================

    let temporizadorMedico;
    let temporizadorPaciente;

    let controladorMedico;
    let controladorPaciente;


    // ==========================================
    // CREAR MENSAJES DE VALIDACIÓN
    // ==========================================

    function obtenerMensaje(campo) {

        let mensaje = campo.parentElement.querySelector(
            '.mensaje-validacion'
        );

        if (!mensaje) {

            mensaje = document.createElement('small');

            mensaje.className =
                'mensaje-validacion text-danger d-block mt-1';

            mensaje.style.display = 'none';

            campo.insertAdjacentElement('afterend', mensaje);
        }

        return mensaje;
    }


    // ==========================================
    // MOSTRAR SUGERENCIAS
    // ==========================================

    function mostrarSugerencias(contenedor, resultados, seleccionar) {

        contenedor.replaceChildren();

        if (resultados.length === 0) {

            const mensaje = document.createElement('div');

            mensaje.className = 'list-group-item text-muted';
            mensaje.textContent = 'No se encontraron resultados.';

            contenedor.appendChild(mensaje);

            return;
        }

        resultados.forEach(function (resultado) {

            const opcion = document.createElement('button');

            opcion.type = 'button';
            opcion.className = 'list-group-item list-group-item-action';
            opcion.textContent = resultado.texto;

            opcion.addEventListener('click', function () {

                seleccionar(resultado);
                contenedor.replaceChildren();

            });

            contenedor.appendChild(opcion);

        });
    }


    // ==========================================
    // BUSCAR MÉDICOS
    // ==========================================

    buscarMedico.addEventListener('input', function () {

        clearTimeout(temporizadorMedico);

        if (controladorMedico) {
            controladorMedico.abort();
        }

        idMedico.value = '';

        buscarMedico.setCustomValidity('');
        buscarMedico.classList.remove('is-invalid', 'is-valid');

        sugerenciasMedicos.replaceChildren();

        const termino = buscarMedico.value.trim();

        if (termino.length < 2) {
            return;
        }

        temporizadorMedico = setTimeout(async function () {

            controladorMedico = new AbortController();

            try {

                const respuesta = await fetch(
                    '/PF_Farmacia_WEB/frontend/scripts/buscar_medicos.php?q=' +
                    encodeURIComponent(termino),
                    { signal: controladorMedico.signal }
                );

                if (!respuesta.ok) {
                    throw new Error('Error al buscar médicos.');
                }

                const medicos = await respuesta.json();

                const resultados = medicos.map(function (medico) {

                    const nombreCompleto = [
                        medico.nombre,
                        medico.primer_apellido,
                        medico.segundo_apellido
                    ].filter(Boolean).join(' ');

                    return {
                        id: medico.id,
                        texto: nombreCompleto + ' - ' + medico.especialidad
                    };

                });

                mostrarSugerencias(
                    sugerenciasMedicos,
                    resultados,
                    function (resultado) {

                        idMedico.value = resultado.id;
                        buscarMedico.value = resultado.texto;

                        buscarMedico.setCustomValidity('');
                        buscarMedico.classList.remove('is-invalid');
                        buscarMedico.classList.add('is-valid');

                    }
                );

            } catch (error) {

                if (error.name !== 'AbortError') {
                    console.error(error);
                    sugerenciasMedicos.replaceChildren();
                }

            }

        }, 300);

    });


    // ==========================================
    // BUSCAR PACIENTES
    // ==========================================

    buscarPaciente.addEventListener('input', function () {

        clearTimeout(temporizadorPaciente);

        if (controladorPaciente) {
            controladorPaciente.abort();
        }

        idPaciente.value = '';

        buscarPaciente.setCustomValidity('');
        buscarPaciente.classList.remove('is-invalid', 'is-valid');

        sugerenciasPacientes.replaceChildren();

        const termino = buscarPaciente.value.trim();

        if (termino.length < 2) {
            return;
        }

        temporizadorPaciente = setTimeout(async function () {

            controladorPaciente = new AbortController();

            try {

                const respuesta = await fetch(
                    '/PF_Farmacia_WEB/frontend/scripts/buscar_pacientes.php?q=' +
                    encodeURIComponent(termino),
                    { signal: controladorPaciente.signal }
                );

                if (!respuesta.ok) {
                    throw new Error('Error al buscar pacientes.');
                }

                const pacientes = await respuesta.json();

                const resultados = pacientes.map(function (paciente) {

                    const nombreCompleto = [
                        paciente.nombre,
                        paciente.primer_apellido,
                        paciente.segundo_apellido
                    ].filter(Boolean).join(' ');

                    return {
                        id: paciente.id,
                        texto: nombreCompleto
                    };

                });

                mostrarSugerencias(
                    sugerenciasPacientes,
                    resultados,
                    function (resultado) {

                        idPaciente.value = resultado.id;
                        buscarPaciente.value = resultado.texto;

                        buscarPaciente.setCustomValidity('');
                        buscarPaciente.classList.remove('is-invalid');
                        buscarPaciente.classList.add('is-valid');

                    }
                );

            } catch (error) {

                if (error.name !== 'AbortError') {
                    console.error(error);
                    sugerenciasPacientes.replaceChildren();
                }

            }

        }, 300);

    });


    // ==========================================
    // REGLAS DE VALIDACIÓN
    // ==========================================

    const reglas = {

        Medicamento: {
            validar: valor =>
                valor.length > 0 &&
                valor.length <= 100 &&
                /^[\p{L}\s]+$/u.test(valor),

            mensaje: 'El medicamento solo puede contener letras y espacios, con un máximo de 100 caracteres.'
        },

        Cantidad: {
            validar: valor =>
                /^[0-9]+$/.test(valor) &&
                Number.isSafeInteger(Number(valor)) &&
                Number(valor) > 0,

            mensaje: 'La cantidad solo puede contener números enteros positivos.'
        },

        Indicaciones: {
            validar: valor =>
                valor.length > 0 &&
                valor.length <= 100 &&
                /^[\p{L}\p{N}\s]+$/u.test(valor),

            mensaje: 'Las indicaciones solo pueden contener letras, números y espacios, con un máximo de 100 caracteres.'
        }

    };


    // ==========================================
    // VALIDAR CAMPOS DE TEXTO
    // ==========================================

    function validarCampoRegla(id) {

        const campo = document.getElementById(id);
        const regla = reglas[id];

        const mensaje = obtenerMensaje(campo);

        const valor = campo.value.trim();

        let valido = false;

        if (valor === '') {

            mensaje.textContent = 'Este campo es obligatorio.';

        } else {

            valido = regla.validar(valor);

            mensaje.textContent = valido ? '' : regla.mensaje;

        }

        mensaje.style.display = valido ? 'none' : 'block';

        campo.classList.toggle('is-invalid', !valido);
        campo.classList.toggle('is-valid', valido);

        return valido;
    }


    Object.keys(reglas).forEach(function (id) {

        const campo = document.getElementById(id);

        campo.addEventListener('input', function () {
            validarCampoRegla(id);
        });

        campo.addEventListener('blur', function () {
            validarCampoRegla(id);
        });

    });


    // ==========================================
    // VALIDAR FECHA
    // ==========================================

    const campoFecha = document.getElementById('Fecha');

    function validarFecha() {

        const valor = campoFecha.value;
        const mensaje = obtenerMensaje(campoFecha);

        let valido = false;

        if (valor === '') {

            mensaje.textContent = 'La fecha es obligatoria.';

        } else if (valor < campoFecha.min) {

            mensaje.textContent =
                'La fecha no puede tener más de 5 años de antigüedad.';

        } else if (valor > campoFecha.max) {

            mensaje.textContent =
                'No se permiten fechas futuras.';

        } else {

            valido = true;
            mensaje.textContent = '';

        }

        mensaje.style.display = valido ? 'none' : 'block';

        campoFecha.classList.toggle('is-invalid', !valido);
        campoFecha.classList.toggle('is-valid', valido);

        return valido;
    }

    campoFecha.addEventListener('change', validarFecha);
    campoFecha.addEventListener('blur', validarFecha);


    // ==========================================
    // VALIDAR UNIDAD
    // ==========================================

    const campoUnidad = document.getElementById('Unidad');

    function validarUnidad() {

        const mensaje = obtenerMensaje(campoUnidad);

        const valido = [
            'Tabletas',
            'Cápsulas',
            'Mililitros (ml)',
            'Miligramos (mg)',
            'Gramos (g)',
            'Inyecciones',
            'Disparadores',
            'Gotas',
            'Piezas',
            'Sobres',
            'Aplicaciones'
        ].includes(campoUnidad.value);

        mensaje.textContent = valido
            ? ''
            : 'Selecciona una unidad válida.';

        mensaje.style.display = valido ? 'none' : 'block';

        campoUnidad.classList.toggle('is-invalid', !valido);
        campoUnidad.classList.toggle('is-valid', valido);

        return valido;
    }

    campoUnidad.addEventListener('change', validarUnidad);


    // ==========================================
    // VALIDAR MÉDICO Y PACIENTE
    // ==========================================

    function validarSeleccion(campo, idOculto, nombre) {

        const mensaje = obtenerMensaje(campo);

        const valor = campo.value.trim();

        let valido = false;

        if (valor === '') {

            mensaje.textContent = 'Este campo es obligatorio.';

        } else if (!/^[1-9][0-9]*$/.test(idOculto.value)) {

            mensaje.textContent =
                'Selecciona un ' + nombre + ' de las sugerencias.';

        } else {

            valido = true;
            mensaje.textContent = '';

        }

        mensaje.style.display = valido ? 'none' : 'block';

        campo.classList.toggle('is-invalid', !valido);
        campo.classList.toggle('is-valid', valido);

        return valido;
    }


    // ==========================================
    // VALIDAR TODO ANTES DE ENVIAR
    // ==========================================

    formulario.addEventListener('submit', function (evento) {

        let formularioValido = true;

        if (!validarSeleccion(buscarMedico, idMedico, 'médico')) {
            formularioValido = false;
        }

        if (!validarSeleccion(buscarPaciente, idPaciente, 'paciente')) {
            formularioValido = false;
        }

        Object.keys(reglas).forEach(function (id) {

            if (!validarCampoRegla(id)) {
                formularioValido = false;
            }

        });

        if (!validarFecha()) {
            formularioValido = false;
        }

        if (!validarUnidad()) {
            formularioValido = false;
        }

        if (!formularioValido) {
            evento.preventDefault();
        }

    });


    // ==========================================
    // LIMPIAR VALIDACIONES DE MÉDICO Y PACIENTE
    // ==========================================

    buscarMedico.addEventListener('input', function () {
        buscarMedico.setCustomValidity('');
    });

    buscarPaciente.addEventListener('input', function () {
        buscarPaciente.setCustomValidity('');
    });

});


    </script>

</body>
</html>