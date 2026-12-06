<?php

session_start();

use App\Middleware\AuthMiddleware;

require_once __DIR__ . '/../../../backend/config/Autoload.php';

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

// Recuperar los datos anteriores, si existen
$datosMedico = $_SESSION['datos_medico'] ?? [];

// Limpiar los datos guardados en la sesión
unset($_SESSION['datos_medico']);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <title>Registrar médico | Farmacias R-X</title>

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

                <a href="/PF_Farmacia_WEB/medicos" class="menu-enlace activo">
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
            <?php if (isset($_SESSION['mensaje'])): ?>

                <div class="alert alert-<?= htmlspecialchars($_SESSION['tipo_mensaje'] ?? 'danger', ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show"
                     role="alert">

                    <?= htmlspecialchars($_SESSION['mensaje'], ENT_QUOTES, 'UTF-8') ?>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="alert"></button>

                </div>

                <?php
                unset($_SESSION['mensaje']);
                unset($_SESSION['tipo_mensaje']);
                ?>

            <?php endif; ?>


            <!-- ENCABEZADO -->
            <header class="encabezado">
                <div class="encabezado-titulo">
                    <span class="breadcrumb-text">FARMACIAS R-X / MÉDICOS</span>
                    <h1>Registrar médico</h1>
                    <p>Ingresa la información del nuevo médico.</p>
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
                        <a href="/PF_Farmacia_WEB/medicos" class="volver-listado">
                            <i class="bi bi-arrow-left"></i>
                            Volver al listado
                        </a>

                        <h2>Información del médico</h2>

                        <p>
                            Completa los siguientes campos para registrar un médico.
                        </p>
                    </div>

                </div>


                <div class="formulario-contenedor">

                    <div class="formulario-encabezado">

                        <div class="icono-formulario">
                            <i class="bi bi-person-plus"></i>
                        </div>

                        <div>
                            <h3>Datos personales y profesionales</h3>
                            <p>Los campos marcados con * son obligatorios.</p>
                        </div>

                    </div>


                    <form action="/PF_Farmacia_WEB/frontend/scripts/procesar_altas_medicos.php" method="POST">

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
                                        placeholder="XXX-XXX-XXX"
                                        maxlength="11"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        pattern="[0-9]{3}-[0-9]{3}-[0-9]{3}"
                                        title="Ingresa 9 números con el formato XXX-XXX-XXX"
                                        value="<?= htmlspecialchars($datosMedico['SSN'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        required
                                    >


                                    <small class="form-text">
                                        Ingresa los 11 dígitos del identificador.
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
                                        placeholder="Nombre del médico"
                                        required
                                        value="<?= htmlspecialchars($datosMedico['Nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-4">

                                    <label for="Primer_Ap" class="form-label">
                                        Primer apellido *
                                    </label>

                                    <input
                                        type="text"
                                        class="form-control"
                                        id="Primer_Ap"
                                        name="Primer_Ap"
                                        maxlength="50"
                                        placeholder="Primer apellido"
                                        required
                                        value="<?= htmlspecialchars($datosMedico['Primer_Ap'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                                        placeholder="Segundo apellido"
                                        required
                                        value="<?= htmlspecialchars($datosMedico['Segundo_Ape'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>

                            </div>

                        </div>


                        <!-- INFORMACIÓN PROFESIONAL -->
                        <div class="grupo-formulario">

                            <h4>
                                <i class="bi bi-briefcase"></i>
                                Información profesional
                            </h4>

                            <div class="row g-3">

                                
                            <div class="col-md-6">

                                <label for="Especialidad" class="form-label">
                                    Especialidad *
                                </label>

                                <select
                                    class="form-select"
                                    id="Especialidad"
                                    name="Especialidad"
                                    required
                                >
                                    <option value="" disabled
                                        <?= empty($datosMedico['Especialidad']) ? 'selected' : '' ?>>
                                        Selecciona una especialidad
                                    </option>

                                    <?php
                                    $especialidades = [
                                        'Medicina General',
                                        'Cardiología',
                                        'Dermatología',
                                        'Pediatría',
                                        'Ginecología y Obstetricia',
                                        'Neurología',
                                        'Oftalmología',
                                        'Traumatología y Ortopedia',
                                        'Psiquiatría',
                                        'Urología',
                                        'Gastroenterología',
                                        'Oncología',
                                        'Neumología',
                                        'Nefrología',
                                        'Otorrinolaringología',
                                        'Cirugía General',
                                        'Medicina Interna'
                                    ];

                                    foreach ($especialidades as $especialidad):
                                    ?>
                                        <option
                                            value="<?= htmlspecialchars($especialidad, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= (($datosMedico['Especialidad'] ?? '') === $especialidad) ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($especialidad, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>

                            </div>



                                <div class="col-md-6">

                                    <label for="Años_Experiencia" class="form-label">
                                        Años de experiencia *
                                    </label>

                                    <input
                                        type="number"
                                        class="form-control"
                                        id="Años_Experiencia"
                                        name="Años_Experiencia"
                                        min="1"
                                        max="80"
                                        step="1"
                                        placeholder="Ej. 5"
                                        required
                                        value="<?= htmlspecialchars($datosMedico['Años_Experiencia'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>

                            </div>

                        </div>


                        <!-- BOTONES -->
                        <div class="formulario-acciones">

                            <a href="/PF_Farmacia_WEB/medicos" class="btn btn-cancelar">
                                Cancelar
                            </a>

                            <button type="submit" class="btn btn-guardar">
                                <i class="bi bi-check-lg"></i>
                                Guardar médico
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

    const formulario = document.querySelector('form');

    const campoSSN = document.getElementById('SSN');

    const campoExperiencia = document.getElementById('Años_Experiencia');

    campoExperiencia.addEventListener('input', function () {

        // Permitir solamente 2 dígitos
        if (campoExperiencia.value.length > 2) {
            campoExperiencia.value = campoExperiencia.value.slice(0, 2);
        }

    });

    // ==========================================
    // FORMATO AUTOMÁTICO DEL SSN
    // ==========================================

    campoSSN.addEventListener('input', function () {

        // Obtener únicamente los números
        let numeros = campoSSN.value.replace(/\D/g, '');

        // Permitir solamente 9 dígitos
        numeros = numeros.substring(0, 9);

        // Aplicar formato XXX-XXX-XXX
        let formato = numeros;

        if (numeros.length > 6) {
            formato = numeros.substring(0, 3) + '-' +
                      numeros.substring(3, 6) + '-' +
                      numeros.substring(6);
        } else if (numeros.length > 3) {
            formato = numeros.substring(0, 3) + '-' +
                      numeros.substring(3);
        }

        campoSSN.value = formato;

    });


    // ==========================================
    // REGLAS DE VALIDACIÓN
    // ==========================================

    const reglas = {

        SSN: {
            expresion: /^[0-9]{3}-[0-9]{3}-[0-9]{3}$/,
            mensaje: 'El SSN debe contener 9 números con el formato XXX-XXX-XXX.'
        },

        Nombre: {
            expresion: /^[\p{L}\s]+$/u,
            mensaje: 'El nombre solo debe contener letras y espacios.'
        },

        Primer_Ap: {
            expresion: /^[\p{L}\s]+$/u,
            mensaje: 'El primer apellido solo debe contener letras y espacios.'
        },

        Segundo_Ape: {
            expresion: /^[\p{L}\s]+$/u,
            mensaje: 'El segundo apellido solo debe contener letras y espacios.'
        },

        Especialidad: {
            validar: valor => valor !== '',
            mensaje: 'Selecciona una especialidad.'
        },

        'Años_Experiencia': {
            validar: valor => {
                const experiencia = Number(valor);

                return valor !== '' &&
                    Number.isInteger(experiencia) &&
                    experiencia >= 1 &&
                    experiencia <= 80;
            },
            mensaje: 'Los años de experiencia deben ser un número entero entre 1 y 80.'
        }

    };


    // ==========================================
    // CREAR MENSAJE DE VALIDACIÓN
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
    // VALIDAR UN CAMPO
    // ==========================================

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


    // ==========================================
    // VALIDAR MIENTRAS ESCRIBE Y AL SALIR
    // ==========================================

    Object.keys(reglas).forEach(function (id) {

        const campo = document.getElementById(id);

        campo.addEventListener('input', function () {
            validarCampo(id);
        });

        campo.addEventListener('change', function () {
            validarCampo(id);
        });

        campo.addEventListener('blur', function () {
            validarCampo(id);
        });

    });


    // ==========================================
    // VALIDAR ANTES DE ENVIAR EL FORMULARIO
    // ==========================================

    formulario.addEventListener('submit', function (evento) {

        let formularioValido = true;

        Object.keys(reglas).forEach(function (id) {

            if (!validarCampo(id)) {
                formularioValido = false;
            }

        });

        if (!formularioValido) {
            evento.preventDefault();
        }

    });

});


    </script>

</body>
</html>
