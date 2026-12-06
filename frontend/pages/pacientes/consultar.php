<?php

session_start();

require_once __DIR__ . '/../../../backend/config/autoload.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::requireRole(
    ['Administrador', 'Empleado'],
    '/PF_Farmacia_WEB/login'
);

$esAdministrador = ($_SESSION['rol'] ?? '') === 'Administrador';
$pacientes = [];

date_default_timezone_set('America/Mexico_City');
$fechaActual = date('d/m/Y');
$nombreUsuario = htmlspecialchars($_SESSION['nombre_usuario'] ?? 'Usuario', ENT_QUOTES, 'UTF-8');
$rolUsuario = htmlspecialchars($_SESSION['rol'] ?? 'Empleado', ENT_QUOTES, 'UTF-8');

if (empty($_SESSION['csrf_logout'])) {
    $_SESSION['csrf_logout'] = bin2hex(random_bytes(32));
}

// Tipo de mensaje permitido
$tipoMensaje = $_SESSION['tipo_mensaje'] ?? 'info';

if (!in_array($tipoMensaje, ['success', 'danger', 'warning', 'info'], true)) {
    $tipoMensaje = 'info';
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <title>Pacientes | Farmacias R-X</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- CSS personalizado -->
    <link rel="stylesheet" href="/PF_Farmacia_WEB/frontend/css/dashboard.css">
    <link rel="stylesheet" href="/PF_Farmacia_WEB/frontend/css/listados.css">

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

            <!-- MENSAJES DE SESIÓN -->
            <?php if (isset($_SESSION['mensaje'])): ?>

                <div class="alert alert-<?= $tipoMensaje ?> alert-dismissible fade show"
                     role="alert">

                    <?= htmlspecialchars($_SESSION['mensaje'], ENT_QUOTES, 'UTF-8') ?>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="alert" aria-label="Cerrar"></button>

                </div>

                <?php
                    unset($_SESSION['mensaje']);
                    unset($_SESSION['tipo_mensaje']);
                ?>

            <?php endif; ?>


            <div id="mensajeCarga" class="alert alert-info">
                <i class="bi bi-arrow-repeat"></i>
                Cargando pacientes...
            </div>


            <!-- ENCABEZADO -->
            <header class="encabezado">
                <div class="encabezado-titulo">
                    <span class="breadcrumb-text">FARMACIAS R-X / PACIENTES</span>
                    <h1>Pacientes</h1>
                    <p>Administración y gestión de pacientes registrados.</p>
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


            <!-- CONTENIDO DEL LISTADO -->
            <section class="seccion-medicos">

                <div class="medicos-superior">

                    <div>
                        <h2>Listado de pacientes</h2>
                        <p>Consulta y administra la información de los pacientes.</p>
                    </div>

                    <a href="/PF_Farmacia_WEB/pacientes/registrar" class="btn btn-agregar">
                        <i class="bi bi-plus-lg"></i>
                        Agregar paciente
                    </a>

                </div>


                <!-- BUSCADOR Y FILTROS -->
                <div class="medicos-herramientas">

                    <div class="filtros-medicos">

                        <div class="buscador-medicos">

                            <i class="bi bi-search"></i>

                            <input
                                type="text"
                                id="buscarPaciente"
                                class="form-control"
                                placeholder="Buscar paciente..."
                            >

                        </div>

                        <!-- SELECTOR DE FILTRO -->
                        <div class="selector-filtro">

                            <select
                                id="filtroPaciente"
                                class="form-select"
                                aria-label="Seleccionar campo de búsqueda"
                            >

                                <option value="">Búsqueda general</option>
                                <option value="id">ID</option>
                                <option value="nombre">Nombre</option>
                                <option value="primerAp">Primer apellido</option>
                                <option value="segundoAp">Segundo apellido</option>
                                <option value="ssn">SSN</option>
                                <option value="edad">Edad</option>
                                <option value="medico">Médico de cabecera</option>
                                <option value="calle">Calle</option>
                                <option value="numero">Número</option>
                                <option value="colonia">Colonia</option>
                                <option value="codigoPostal">Código postal</option>
                                <option value="recetas">Recetas</option>

                            </select>

                        </div>

                        <!-- LIMPIAR FILTROS -->
                        <button
                            type="button"
                            id="limpiarFiltrosPaciente"
                            class="btn btn-outline-secondary btn-limpiar"
                        >
                            <i class="bi bi-eraser"></i>
                            Limpiar filtros
                        </button>

                    </div>

                    <span class="total-registros">
                        <i class="bi bi-people"></i>
                        Pacientes registrados: <span id="totalPacientes">0</span>
                    </span>

                </div>


                <!-- TABLA -->
                <div class="tabla-contenedor">

                    <div class="table-responsive">

                        <table class="table tabla-medicos align-middle">

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Paciente</th>
                                    <th>SSN</th>
                                    <th>Edad</th>
                                    <th>Médico de cabecera</th>
                                    <th class="text-center">Recetas</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>

                            <tbody id="tablaPacientes">

                                <?php if (count($pacientes) > 0): ?>

                                    <?php foreach ($pacientes as $paciente): ?>

                                        <?php
                                            // Obtener los datos del paciente
                                            $id = $paciente->getIdPaciente();

                                            // Obtener cantidad de recetas relacionadas
                                            $totalRecetas = $farmacia->contarRecetasPaciente($id);

                                            $ssn = $paciente->getSSN();
                                            $nombre = $paciente->getNombre();
                                            $primerAp = $paciente->getPrimerApe();
                                            $segundoAp = $paciente->getSegundoApe();
                                            $edad = $paciente->getEdad();
                                            $idMedico = $paciente->getIdMedicoCabecera();
                                            $calle = $paciente->getCalle();
                                            $numero = $paciente->getNumero();
                                            $colonia = $paciente->getColonia();
                                            $codigoPostal = $paciente->getCodigoPostal();

                                            // Iniciales para el avatar
                                            $iniciales = strtoupper(
                                                substr($nombre, 0, 1) .
                                                substr($primerAp, 0, 1)
                                            );

                                            // Obtener médico de cabecera
                                            $medicoTexto = ($idMedico !== null && isset($medicosPorId[$idMedico]))
                                                ? $medicosPorId[$idMedico]
                                                : 'Sin asignar';
                                        ?>

                                        <tr
                                            data-id="<?= htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8') ?>"
                                            data-nombre="<?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?>"
                                            data-primer-ap="<?= htmlspecialchars($primerAp, ENT_QUOTES, 'UTF-8') ?>"
                                            data-segundo-ap="<?= htmlspecialchars($segundoAp, ENT_QUOTES, 'UTF-8') ?>"
                                            data-ssn="<?= htmlspecialchars($ssn, ENT_QUOTES, 'UTF-8') ?>"
                                            data-edad="<?= htmlspecialchars((string)$edad, ENT_QUOTES, 'UTF-8') ?>"
                                            data-medico="<?= htmlspecialchars($medicoTexto, ENT_QUOTES, 'UTF-8') ?>"
                                            data-calle="<?= htmlspecialchars($calle, ENT_QUOTES, 'UTF-8') ?>"
                                            data-numero="<?= htmlspecialchars($numero, ENT_QUOTES, 'UTF-8') ?>"
                                            data-colonia="<?= htmlspecialchars($colonia, ENT_QUOTES, 'UTF-8') ?>"
                                            data-codigo-postal="<?= htmlspecialchars($codigoPostal, ENT_QUOTES, 'UTF-8') ?>"
                                            data-recetas="<?= htmlspecialchars((string)$totalRecetas, ENT_QUOTES, 'UTF-8') ?>"
                                        >

                                            <td>
                                                <?= htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>

                                                <div class="medico-nombre">

                                                    <div class="avatar-medico">
                                                        <?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?>
                                                    </div>

                                                    <div>
                                                        <strong>
                                                            <?= htmlspecialchars($nombre . ' ' . $primerAp, ENT_QUOTES, 'UTF-8') ?>
                                                        </strong>

                                                        <small>
                                                            <?= htmlspecialchars($segundoAp, ENT_QUOTES, 'UTF-8') ?>
                                                        </small>
                                                    </div>

                                                </div>

                                            </td>

                                            <td>
                                                <?= htmlspecialchars($ssn, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars((string)$edad, ENT_QUOTES, 'UTF-8') ?>
                                                años
                                            </td>

                                            <td>
                                                <?= htmlspecialchars((string)$medicoTexto, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td class="text-center">
                                                <span class="badge bg-primary">
                                                    <?= $totalRecetas ?>
                                                    <?= $totalRecetas === 1 ? 'receta' : 'recetas' ?>
                                                </span>
                                            </td>

                                            <td>

                                                <div class="acciones">

                                                    <!-- BOTÓN DETALLES -->
                                                    <button
                                                        type="button"
                                                        class="btn btn-detalles"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalDetalles"
                                                        data-id="<?= htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-ssn="<?= htmlspecialchars($ssn, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-nombre="<?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-primer-ap="<?= htmlspecialchars($primerAp, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-segundo-ap="<?= htmlspecialchars($segundoAp, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-edad="<?= htmlspecialchars((string)$edad, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-medico="<?= htmlspecialchars((string)$medicoTexto, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-calle="<?= htmlspecialchars($calle, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-numero="<?= htmlspecialchars($numero, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-colonia="<?= htmlspecialchars($colonia, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-codigo-postal="<?= htmlspecialchars($codigoPostal, ENT_QUOTES, 'UTF-8') ?>"
                                                    >
                                                        <i class="bi bi-eye"></i>
                                                        Detalles
                                                    </button>


                                                    <!-- BOTÓN EDITAR -->
                                                    <a
                                                        href="/PF_Farmacia_WEB/pacientes/editar/<?= urlencode((string)$id) ?>"
                                                        class="btn btn-editar"
                                                        title="Editar paciente"
                                                    >
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>


                                                    <!-- ELIMINAR: SOLO ADMINISTRADOR -->
                                                    <?php if ($esAdministrador): ?>

                                                        <form
                                                            action="/PF_Farmacia_WEB/frontend/scripts/procesar_bajas_pacientes.php"
                                                            method="POST"
                                                            class="d-inline"
                                                            onsubmit="return confirmarEliminacion(
                                                                <?= $totalRecetas ?>,
                                                                <?= htmlspecialchars(json_encode($nombre . ' ' . $primerAp), ENT_QUOTES, 'UTF-8') ?>
                                                            );"
                                                        >

                                                            <input
                                                                type="hidden"
                                                                name="id_Paciente"
                                                                value="<?= htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8') ?>"
                                                            >

                                                            <button
                                                                type="submit"
                                                                class="btn btn-eliminar"
                                                                title="Eliminar paciente"
                                                            >
                                                                <i class="bi bi-trash3"></i>
                                                            </button>

                                                        </form>

                                                    <?php endif; ?>

                                                </div>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <!-- La tabla se completa desde obtener_pacientes.php -->

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>


                    <!-- PIE DE TABLA -->
                    <div class="tabla-pie">

                        <span>
                            Mostrando <strong id="registrosVisibles">0</strong> pacientes
                        </span>

                    </div>

                </div>

            </section>

        </main>

    </div>


    <!-- MODAL DE DETALLES -->
    <div class="modal fade" id="modalDetalles" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <div>
                        <h5 class="modal-title">Detalles del paciente</h5>
                        <small class="text-secondary">Información completa del registro</small>
                    </div>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Cerrar"
                    ></button>

                </div>

                <div class="modal-body">

                    <div class="detalle-identidad">

                        <div class="avatar-detalle">
                            <i class="bi bi-person"></i>
                        </div>

                        <div>
                            <h5 id="detalleNombre">Nombre del paciente</h5>
                            <span id="detalleEdad">Edad</span>
                        </div>

                    </div>

                    <div class="detalle-datos">

                        <div class="detalle-item">
                            <span>ID del paciente</span>
                            <strong id="detalleId">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>SSN</span>
                            <strong id="detalleSSN">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Nombre</span>
                            <strong id="detalleNombreCampo">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Primer apellido</span>
                            <strong id="detallePrimerAp">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Segundo apellido</span>
                            <strong id="detalleSegundoAp">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Edad</span>
                            <strong id="detalleEdadCampo">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Médico de cabecera</span>
                            <strong id="detalleMedico">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Calle</span>
                            <strong id="detalleCalle">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Número</span>
                            <strong id="detalleNumero">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Colonia</span>
                            <strong id="detalleColonia">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Código postal</span>
                            <strong id="detalleCodigoPostal">-</strong>
                        </div>

                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-cerrar"
                        data-bs-dismiss="modal"
                    >
                        Cerrar
                    </button>

                </div>

            </div>

        </div>

    </div>


    <!-- BOOTSTRAP -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <!-- UMBRELLA JS -->
    <script src="https://cdn.jsdelivr.net/npm/umbrellajs@3.3.3/umbrella.min.js"></script>


    <!-- FUNCIONALIDAD -->
    <script>

        // ELEMENTOS
        const buscarPaciente = document.getElementById('buscarPaciente');
        const filtroPaciente = document.getElementById('filtroPaciente');
        const limpiarFiltrosPaciente = document.getElementById('limpiarFiltrosPaciente');
        const tablaPacientes = document.getElementById('tablaPacientes');
        const modalDetalles = document.getElementById('modalDetalles');


        // NORMALIZAR TEXTO PARA IGNORAR MAYÚSCULAS Y ACENTOS
        function normalizarTexto(texto) {

            return texto
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();

        }


        // APLICAR BÚSQUEDA Y FILTROS
        function aplicarFiltroPacientes() {

            if (!tablaPacientes) return;

            const texto = normalizarTexto(buscarPaciente.value);
            const campo = filtroPaciente.value;

            u('#tablaPacientes tr').each(function (fila) {

                // Mantener visible el mensaje cuando no hay registros
                if (fila.dataset.emptyState === 'true') {

                    fila.style.display = '';
                    return;

                }

                const datos = fila.dataset;
                let contenido = '';

                // Búsqueda general
                if (campo === '') {

                    contenido = fila.textContent;

                } else {

                    // Búsqueda por campo seleccionado
                    contenido = datos[campo] || '';

                }

                const coincide = normalizarTexto(contenido).includes(texto);

                fila.style.display = coincide ? '' : 'none';

            });

        }


        // EVENTOS DEL BUSCADOR Y SELECTOR
        if (buscarPaciente && filtroPaciente && tablaPacientes) {

            buscarPaciente.addEventListener('input', aplicarFiltroPacientes);

            filtroPaciente.addEventListener('change', aplicarFiltroPacientes);

        }


        // LIMPIAR FILTROS
        if (limpiarFiltrosPaciente) {

            limpiarFiltrosPaciente.addEventListener('click', function () {

                buscarPaciente.value = '';
                filtroPaciente.value = '';

                aplicarFiltroPacientes();

                buscarPaciente.focus();

            });

        }


        // CARGAR DATOS EN EL MODAL
        if (modalDetalles) {

            modalDetalles.addEventListener('show.bs.modal', function (evento) {

                const boton = evento.relatedTarget;

                if (!boton) return;

                const datos = boton.dataset;

                document.getElementById('detalleId').textContent = datos.id || '-';
                document.getElementById('detalleSSN').textContent = datos.ssn || '-';

                document.getElementById('detalleNombre').textContent =
                    (datos.nombre || '') + ' ' + (datos.primerAp || '');

                document.getElementById('detalleEdad').textContent =
                    (datos.edad || '-') + ' años';

                document.getElementById('detalleNombreCampo').textContent = datos.nombre || '-';
                document.getElementById('detallePrimerAp').textContent = datos.primerAp || '-';
                document.getElementById('detalleSegundoAp').textContent = datos.segundoAp || '-';
                document.getElementById('detalleEdadCampo').textContent = (datos.edad || '-') + ' años';
                document.getElementById('detalleMedico').textContent = datos.medico || '-';
                document.getElementById('detalleCalle').textContent = datos.calle || '-';
                document.getElementById('detalleNumero').textContent = datos.numero || '-';
                document.getElementById('detalleColonia').textContent = datos.colonia || '-';
                document.getElementById('detalleCodigoPostal').textContent = datos.codigoPostal || '-';

            });

        }


        // CONFIRMAR ELIMINACIÓN DE PACIENTE
        function confirmarEliminacion(totalRecetas, nombrePaciente) {

            let mensaje = '';

            if (totalRecetas > 0) {

                mensaje = `El paciente ${nombrePaciente} tiene ${totalRecetas} ${
                    totalRecetas === 1 ? 'receta asociada' : 'recetas asociadas'
                }.\n\nSi continúas, también se eliminarán ${
                    totalRecetas === 1 ? 'su receta' : 'sus recetas'
                }.\n\n¿Deseas continuar?`;

            } else {

                mensaje = `¿Estás seguro de que deseas eliminar al paciente ${nombrePaciente}?`;

            }

            return confirm(mensaje);

        }

        const esAdministrador = <?= json_encode($esAdministrador) ?>;
        const totalPacientes = document.getElementById('totalPacientes');
        const registrosVisibles = document.getElementById('registrosVisibles');
        const mensajeCarga = document.getElementById('mensajeCarga');

        function crearCelda(texto, clase) {

            const celda = document.createElement('td');

            if (clase) celda.className = clase;
            celda.textContent = texto;

            return celda;

        }

        function crearFilaPaciente(paciente) {

            const fila = document.createElement('tr');
            const nombreCompleto = `${paciente.nombre} ${paciente.primerAp}`.trim();
            const iniciales = `${paciente.nombre.charAt(0)}${paciente.primerAp.charAt(0)}`.toUpperCase();
            const datos = {
                id: paciente.id,
                nombre: paciente.nombre,
                primerAp: paciente.primerAp,
                segundoAp: paciente.segundoAp,
                ssn: paciente.ssn,
                edad: paciente.edad,
                medico: paciente.medico,
                calle: paciente.calle,
                numero: paciente.numero,
                colonia: paciente.colonia,
                codigoPostal: paciente.codigoPostal,
                recetas: paciente.recetas,
                version: paciente.version
            };

            Object.assign(fila.dataset, datos);
            fila.appendChild(crearCelda(paciente.id));

            const celdaNombre = document.createElement('td');
            const contenedorNombre = document.createElement('div');
            const avatar = document.createElement('div');
            const textoNombre = document.createElement('div');
            const nombre = document.createElement('strong');
            const apellido = document.createElement('small');

            contenedorNombre.className = 'medico-nombre';
            avatar.className = 'avatar-medico';
            avatar.textContent = iniciales;
            nombre.textContent = nombreCompleto;
            apellido.textContent = paciente.segundoAp;
            textoNombre.append(nombre, apellido);
            contenedorNombre.append(avatar, textoNombre);
            celdaNombre.appendChild(contenedorNombre);
            fila.appendChild(celdaNombre);

            fila.appendChild(crearCelda(paciente.ssn));
            fila.appendChild(crearCelda(`${paciente.edad} años`));
            fila.appendChild(crearCelda(paciente.medico));

            const celdaRecetas = crearCelda('', 'text-center');
            const insignia = document.createElement('span');
            insignia.className = 'badge bg-primary';
            insignia.textContent = `${paciente.recetas} ${paciente.recetas === 1 ? 'receta' : 'recetas'}`;
            celdaRecetas.appendChild(insignia);
            fila.appendChild(celdaRecetas);

            const celdaAcciones = document.createElement('td');
            const acciones = document.createElement('div');
            const botonDetalles = document.createElement('button');
            const iconoDetalles = document.createElement('i');
            const enlaceEditar = document.createElement('a');
            const iconoEditar = document.createElement('i');

            acciones.className = 'acciones';
            botonDetalles.type = 'button';
            botonDetalles.className = 'btn btn-detalles';
            botonDetalles.dataset.bsToggle = 'modal';
            botonDetalles.dataset.bsTarget = '#modalDetalles';
            Object.assign(botonDetalles.dataset, datos);
            iconoDetalles.className = 'bi bi-eye';
            botonDetalles.append(iconoDetalles, document.createTextNode(' Detalles'));

            enlaceEditar.href = `/PF_Farmacia_WEB/pacientes/editar/${encodeURIComponent(paciente.id)}`;
            enlaceEditar.className = 'btn btn-editar';
            enlaceEditar.title = 'Editar paciente';
            iconoEditar.className = 'bi bi-pencil-square';
            enlaceEditar.appendChild(iconoEditar);
            acciones.append(botonDetalles, enlaceEditar);

            if (esAdministrador) {
                const formulario = document.createElement('form');
                const idInput = document.createElement('input');
                const botonEliminar = document.createElement('button');
                const iconoEliminar = document.createElement('i');

                formulario.action = '/PF_Farmacia_WEB/frontend/scripts/procesar_bajas_pacientes.php';
                formulario.method = 'POST';
                formulario.className = 'd-inline';
                formulario.addEventListener('submit', function (evento) {
                    if (!confirmarEliminacion(Number(paciente.recetas), nombreCompleto)) {
                        evento.preventDefault();
                    }
                });

                idInput.type = 'hidden';
                idInput.name = 'id_Paciente';
                idInput.value = paciente.id;

                const versionInput = document.createElement('input');
                versionInput.type = 'hidden';
                versionInput.name = 'version';
                versionInput.value = paciente.version;
                botonEliminar.type = 'submit';
                botonEliminar.className = 'btn btn-eliminar';
                botonEliminar.title = 'Eliminar paciente';
                iconoEliminar.className = 'bi bi-trash3';
                botonEliminar.appendChild(iconoEliminar);
                formulario.append(idInput, versionInput, botonEliminar);
                acciones.appendChild(formulario);
            }

            celdaAcciones.appendChild(acciones);
            fila.appendChild(celdaAcciones);

            return fila;

        }

        async function cargarPacientes() {

            try {

                mensajeCarga.className = 'alert alert-info';
                mensajeCarga.textContent = 'Cargando pacientes...';
                mensajeCarga.style.display = 'block';

                const [respuesta] = await Promise.all([
                    fetch('/PF_Farmacia_WEB/frontend/scripts/obtener_pacientes.php'),
                    new Promise(resolve => setTimeout(resolve, 500))
                ]);

                if (!respuesta.ok) {
                    throw new Error('No fue posible obtener los pacientes.');
                }

                const resultado = await respuesta.json();

                if (!resultado.success) {
                    throw new Error(resultado.mensaje || 'Error al consultar pacientes.');
                }

                tablaPacientes.replaceChildren();

                if (resultado.pacientes.length === 0) {
                    const filaVacia = document.createElement('tr');
                    const mensaje = crearCelda('No hay pacientes registrados.', 'text-center py-4');
                    filaVacia.dataset.emptyState = 'true';
                    mensaje.colSpan = 7;
                    filaVacia.appendChild(mensaje);
                    tablaPacientes.appendChild(filaVacia);
                } else {
                    resultado.pacientes.forEach(function (paciente) {
                        tablaPacientes.appendChild(crearFilaPaciente(paciente));
                    });
                }

                totalPacientes.textContent = resultado.pacientes.length;
                registrosVisibles.textContent = resultado.pacientes.length;
                mensajeCarga.style.display = 'none';
                aplicarFiltroPacientes();
            } catch (error) {

                console.error(error);

                mensajeCarga.className = 'alert alert-danger';
                mensajeCarga.textContent = error.message;
                tablaPacientes.replaceChildren();
                totalPacientes.textContent = '0';
                registrosVisibles.textContent = '0';
            }

        }

        cargarPacientes();

    </script>

</body>
</html>
