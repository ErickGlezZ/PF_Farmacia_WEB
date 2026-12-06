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
    $_SESSION['mensaje'] = "El ID del paciente no es válido.";
    $_SESSION['tipo_mensaje'] = "danger";

    header('Location: /PF_Farmacia_WEB/pacientes');
    exit;
}

$id = (int) $_GET['id'];

try {

    // Crear la fachada
    $farmacia = new FarmaciaFacade();

    // Consultar paciente
    $paciente = $farmacia->consultarPaciente($id);

    // Verificar que exista
    if (!$paciente) {
        $_SESSION['mensaje'] = "No se encontró el paciente que intentas editar.";
        $_SESSION['tipo_mensaje'] = "warning";

        header('Location: /PF_Farmacia_WEB/pacientes');
        exit;
    }

    // Consultar médicos para el selector
    $medicos = $farmacia->listarMedicos();

} catch (Throwable $e) {

    $_SESSION['mensaje'] = "Ocurrió un error al consultar al paciente.";
    $_SESSION['tipo_mensaje'] = "danger";

    header('Location: /PF_Farmacia_WEB/pacientes');
    exit;
}

// Recuperar datos anteriores si hubo un error al actualizar
$datosPaciente = $_SESSION['datos_paciente_edicion'] ?? [];

// Limpiar datos de sesión
unset($_SESSION['datos_paciente_edicion']);

// Recuperar mensaje
$mensaje = $_SESSION['mensaje'] ?? null;
$tipoMensaje = $_SESSION['tipo_mensaje'] ?? 'info';

unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);

// Obtener datos del paciente
$idPaciente = $paciente->getIdPaciente();

$ssn = $datosPaciente['SSN'] ?? $paciente->getSSN();
$nombre = $datosPaciente['Nombre'] ?? $paciente->getNombre();
$primerAp = $datosPaciente['Primer_Ape'] ?? $paciente->getPrimerApe();
$segundoApe = $datosPaciente['Segundo_Ape'] ?? $paciente->getSegundoApe();
$edad = $datosPaciente['Edad'] ?? $paciente->getEdad();
$idMedico = $datosPaciente['id_Medico_Cabecera'] ?? $paciente->getIdMedicoCabecera();

// Obtener el nombre del médico actualmente asignado
$nombreMedicoActual = '';

foreach ($medicos as $medicoItem) {

    if ((string)$medicoItem->getIdMedico() === (string)$idMedico) {

        $nombreMedicoActual = trim(
            $medicoItem->getNombre() . ' ' .
            $medicoItem->getPrimerAp() . ' ' .
            $medicoItem->getSegundoApe()
        );

        break;
    }
}



$calle = $datosPaciente['Calle'] ?? $paciente->getCalle();
$numero = $datosPaciente['Numero'] ?? $paciente->getNumero();
$colonia = $datosPaciente['Colonia'] ?? $paciente->getColonia();
$codigoPostal = $datosPaciente['Codigo_Postal'] ?? $paciente->getCodigoPostal();
$version = $datosPaciente['version'] ?? $paciente->getVersion();

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <title>Editar paciente | Farmacias R-X</title>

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

                <a href="/PF_Farmacia_WEB/pacientes" class="menu-enlace activo">
                    <i class="bi bi-people"></i>
                    <span>Pacientes</span>
                </a>

                <a href="/PF_Farmacia_WEB/recetas" class="menu-enlace">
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
                    <span class="breadcrumb-text">FARMACIAS R-X / PACIENTES</span>
                    <h1>Editar paciente</h1>
                    <p>Modifica la información del paciente seleccionado.</p>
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
                        <a href="/PF_Farmacia_WEB/pacientes" class="volver-listado">
                            <i class="bi bi-arrow-left"></i>
                            Volver al listado
                        </a>

                        <h2>Información del paciente</h2>

                        <p>
                            Modifica los siguientes campos para actualizar la información.
                        </p>
                    </div>

                </div>


                <div class="formulario-contenedor">

                    <div class="formulario-encabezado">

                        <div class="icono-formulario">
                            <i class="bi bi-pencil-square"></i>
                        </div>

                        <div>
                            <h3>Datos personales y domicilio</h3>
                            <p>Los campos marcados con * son obligatorios.</p>
                        </div>

                    </div>


                    <form action="/PF_Farmacia_WEB/frontend/scripts/procesar_cambios_pacientes.php" method="POST">

                        <!-- ID DEL PACIENTE -->
                        <input
                            type="hidden"
                            name="id_Paciente"
                            value="<?= htmlspecialchars((string)$idPaciente, ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <input
                            type="hidden"
                            name="version"
                            value="<?= htmlspecialchars((string)$version, ENT_QUOTES, 'UTF-8') ?>"
                        >


                        <!-- IDENTIFICACIÓN -->
                        <div class="grupo-formulario">

                            <h4>
                                <i class="bi bi-card-text"></i>
                                Identificación
                            </h4>

                            <div class="row g-3">

                                <div class="col-md-6">

                                    <label for="SSN" class="form-label">
                                        SSN *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="SSN"
                                        name="SSN"
                                        value="<?= htmlspecialchars((string)$ssn, ENT_QUOTES, 'UTF-8') ?>"
                                        readonly
                                    >

                                    <small class="form-text">
                                        SSN no editable. Si necesitas cambiarlo, contacta al administrador.
                                    </small>

                                </div>

                            </div>

                        </div>


                        <!-- DATOS PERSONALES -->
                        <div class="grupo-formulario">

                            <h4>
                                <i class="bi bi-person"></i>
                                Datos personales
                            </h4>

                            <div class="row g-3">

                                <div class="col-md-4">

                                    <label for="Nombre" class="form-label">
                                        Nombre *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="Nombre"
                                        name="Nombre"
                                        maxlength="50"
                                        required
                                        value="<?= htmlspecialchars((string)$nombre, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-4">

                                    <label for="Primer_Ap" class="form-label">
                                        Primer apellido *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="Primer_Ape"
                                        name="Primer_Ape"
                                        maxlength="50"
                                        required
                                        value="<?= htmlspecialchars((string)$primerAp, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-4">

                                    <label for="Segundo_Ape" class="form-label">
                                        Segundo apellido *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="Segundo_Ape"
                                        name="Segundo_Ape"
                                        maxlength="50"
                                        required
                                        value="<?= htmlspecialchars((string)$segundoApe, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-6">

                                    <label for="Edad" class="form-label">
                                        Edad *
                                    </label>

                                    <input
                                        type="number"
                                        class="form-control"
                                        id="Edad"
                                        name="Edad"
                                        min="1"
                                        max="120"
                                        step="1"
                                        required
                                        value="<?= htmlspecialchars((string)$edad, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-6">

                                    <label for="buscar_medico" class="form-label">
                                        Médico de cabecera
                                    </label>

                                    <div class="position-relative">

                                        <input
                                            type="text"
                                            class="form-control"
                                            id="buscar_medico"
                                            placeholder="Escribe el nombre o apellido del médico..."
                                            autocomplete="off"
                                            value="<?= htmlspecialchars($nombreMedicoActual, ENT_QUOTES, 'UTF-8') ?>"
                                        >

                                        <!-- ID del médico seleccionado -->
                                        <input
                                            type="hidden"
                                            name="id_Medico_Cabecera"
                                            id="id_Medico_Cabecera"
                                            value="<?= htmlspecialchars((string)($idMedico ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        >

                                        <!-- Sugerencias -->
                                        <div
                                            id="resultados_medicos"
                                            class="list-group position-absolute w-100 shadow"
                                            style="z-index: 1050; display: none;"
                                        ></div>

                                    </div>

                                    <small class="form-text">
                                        Escribe al menos 2 caracteres para buscar. Puedes dejarlo vacío.
                                    </small>

                                </div>

                            </div>

                        </div>


                        <!-- DOMICILIO -->
                        <div class="grupo-formulario">

                            <h4>
                                <i class="bi bi-geo-alt"></i>
                                Domicilio
                            </h4>

                            <div class="row g-3">

                                <div class="col-md-6">

                                    <label for="Calle" class="form-label">
                                        Calle *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="Calle"
                                        name="Calle"
                                        maxlength="100"
                                        required
                                        value="<?= htmlspecialchars((string)$calle, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-6">

                                    <label for="Numero" class="form-label">
                                        Número *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="Numero"
                                        name="Numero"
                                        maxlength="10"
                                        required
                                        value="<?= htmlspecialchars((string)$numero, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-6">

                                    <label for="Colonia" class="form-label">
                                        Colonia *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="Colonia"
                                        name="Colonia"
                                        maxlength="50"
                                        required
                                        value="<?= htmlspecialchars((string)$colonia, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-6">

                                    <label for="Codigo_Postal" class="form-label">
                                        Código postal *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="Codigo_Postal"
                                        name="Codigo_Postal"
                                        maxlength="5"
                                        minlength="5"
                                        pattern="[0-9]{5}"
                                        placeholder="Ej. 99300"
                                        required
                                        value="<?= htmlspecialchars((string)$codigoPostal, ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>

                            </div>

                        </div>


                        <!-- BOTONES -->
                        <div class="formulario-acciones">

                            <a href="/PF_Farmacia_WEB/pacientes" class="btn btn-cancelar">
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

            const buscador = document.getElementById('buscar_medico');
            const campoId = document.getElementById('id_Medico_Cabecera');
            const resultados = document.getElementById('resultados_medicos');

            let temporizador = null;
            let peticion = null;

            buscador.addEventListener('input', function () {

                const termino = buscador.value.trim();

                // El texto cambió, por lo tanto se elimina la selección anterior
                campoId.value = '';

                clearTimeout(temporizador);

                if (peticion) {
                    peticion.abort();
                }

                resultados.innerHTML = '';
                resultados.style.display = 'none';

                if (termino.length < 2) {
                    return;
                }

                temporizador = setTimeout(async function () {

                    try {

                        peticion = new AbortController();

                        const respuesta = await fetch(
                            '/PF_Farmacia_WEB/frontend/scripts/buscar_medicos.php?q=' +
                            encodeURIComponent(termino),
                            { signal: peticion.signal }
                        );

                        if (!respuesta.ok) {
                            throw new Error('Error al buscar médicos.');
                        }

                        const medicos = await respuesta.json();

                        resultados.innerHTML = '';

                        if (medicos.length === 0) {

                            resultados.innerHTML = `
                                <div class="list-group-item text-muted">
                                    No se encontraron médicos.
                                </div>
                            `;

                        } else {

                            medicos.forEach(function (medico) {

                                const opcion = document.createElement('button');

                                opcion.type = 'button';
                                opcion.className =
                                    'list-group-item list-group-item-action';

                                // Nombre completo
                                const nombreCompleto = [
                                    medico.nombre,
                                    medico.primer_apellido,
                                    medico.segundo_apellido
                                ].filter(Boolean).join(' ');

                                const nombre = document.createElement('strong');
                                nombre.textContent = nombreCompleto;

                                const especialidad = document.createElement('small');
                                especialidad.className = 'd-block text-muted';
                                especialidad.textContent = medico.especialidad;

                                opcion.appendChild(nombre);
                                opcion.appendChild(especialidad);

                                // Seleccionar médico
                                opcion.addEventListener('click', function () {

                                    buscador.value = nombreCompleto;
                                    campoId.value = medico.id;

                                    resultados.innerHTML = '';
                                    resultados.style.display = 'none';

                                    buscador.classList.remove('is-invalid');

                                });

                                resultados.appendChild(opcion);

                            });

                        }

                        resultados.style.display = 'block';

                    } catch (error) {

                        if (error.name !== 'AbortError') {
                            console.error(error);
                        }

                    }

                }, 300);

            });


            // Cerrar sugerencias al hacer clic fuera
            document.addEventListener('click', function (evento) {

                if (
                    !buscador.contains(evento.target) &&
                    !resultados.contains(evento.target)
                ) {
                    resultados.style.display = 'none';
                }

            });

        });


        document.addEventListener('DOMContentLoaded', function () {

            const formulario = document.querySelector('form');

            // Validaciones y mensajes de cada campo
            const reglas = {

                Nombre: {
                    expresion: /^[\p{L}\s]+$/u,
                    mensaje: 'El nombre solo debe contener letras y espacios. No escribas números ni caracteres especiales.'
                },

                Primer_Ape: {
                    expresion: /^[\p{L}\s]+$/u,
                    mensaje: 'El primer apellido solo debe contener letras y espacios.'
                },

                Segundo_Ape: {
                    expresion: /^[\p{L}\s]+$/u,
                    mensaje: 'El segundo apellido solo debe contener letras y espacios.'
                },

                Edad: {
                    validar: valor => {
                        const edad = Number(valor);

                        return valor !== '' &&
                            Number.isInteger(edad) &&
                            edad >= 1 &&
                            edad <= 120;
                    },
                    mensaje: 'La edad debe ser un número entero entre 1 y 120.'
                },

                Calle: {
                    expresion: /^[\p{L}\s]+$/u,
                    mensaje: 'La calle debe contener letras y espacios. No se permiten números ni caracteres especiales.'
                },

                Numero: {
                    expresion: /^[0-9]+(?:-[a-zA-Z0-9]+| [a-zA-Z]+)?$/,
                    mensaje: 'Formato incorrecto. Ejemplos: 14-A o 205 Bis.'
                },

                Colonia: {
                    expresion: /^[\p{L}\s.]+$/u,
                    mensaje: 'La colonia solo permite letras, espacios y puntos.'
                },

                Codigo_Postal: {
                    expresion: /^[0-9]{5}$/,
                    mensaje: 'El código postal debe contener exactamente 5 números.'
                }

            };


            // Crear mensaje debajo de cada campo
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


            // Validar individualmente un campo
            function validarCampo(id) {

                const campo = document.getElementById(id);
                const regla = reglas[id];

                const mensaje = obtenerMensaje(campo);
                const valor = campo.value.trim();

                let valido = false;

                if (valor === '') {

                    mensaje.textContent = 'Este campo es obligatorio.';

                } else if (regla.validar) {

                    valido = regla.validar(valor);

                    mensaje.textContent = valido ? '' : regla.mensaje;

                } else {

                    valido = regla.expresion.test(valor);

                    mensaje.textContent = valido ? '' : regla.mensaje;
                }

                mensaje.style.display = valido ? 'none' : 'block';

                campo.classList.toggle('is-invalid', !valido);
                campo.classList.toggle('is-valid', valido);

                return valido;
            }


            // Validar mientras escribe y cuando sale del campo
            Object.keys(reglas).forEach(function (id) {

                const campo = document.getElementById(id);

                campo.addEventListener('input', function () {
                    validarCampo(id);
                });

                campo.addEventListener('blur', function () {
                    validarCampo(id);
                });

            });


            // Validar todos los campos antes de enviar
           formulario.addEventListener('submit', function (evento) {

            let formularioValido = true;

            Object.keys(reglas).forEach(function (id) {

                if (!validarCampo(id)) {
                    formularioValido = false;
                }

            });

            // Validar médico de cabecera (opcional)
            const buscadorMedico = document.getElementById('buscar_medico');
            const idMedico = document.getElementById('id_Medico_Cabecera');

            if (buscadorMedico.value.trim() !== '' && !idMedico.value) {

                const mensaje = obtenerMensaje(buscadorMedico);

                mensaje.textContent =
                    'Selecciona un médico de las sugerencias o deja el campo vacío.';

                mensaje.style.display = 'block';

                buscadorMedico.classList.add('is-invalid');

                formularioValido = false;
            }

            if (!formularioValido) {
                evento.preventDefault();
            }

        });

});

</script>

</body>
</html>
