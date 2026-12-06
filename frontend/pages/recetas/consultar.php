<?php

session_start();

require_once __DIR__ . '/../../../backend/config/autoload.php';

use App\Middleware\AuthMiddleware;

AuthMiddleware::requireRole(
    ['Administrador', 'Empleado'],
    '/PF_Farmacia_WEB/login'
);

$esAdministrador = ($_SESSION['rol'] ?? '') === 'Administrador';
$recetas = [];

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

    <title>Recetas | Farmacias R-X</title>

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
                Cargando recetas...
            </div>


            <!-- ENCABEZADO -->
            <header class="encabezado">
                <div class="encabezado-titulo">
                    <span class="breadcrumb-text">FARMACIAS R-X / RECETAS</span>
                    <h1>Recetas</h1>
                    <p>Administración y gestión de recetas médicas.</p>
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
                        <h2>Listado de recetas</h2>
                        <p>Consulta y administra las recetas registradas.</p>
                    </div>

                    <a href="/PF_Farmacia_WEB/recetas/registrar" class="btn btn-agregar">
                        <i class="bi bi-plus-lg"></i>
                        Agregar receta
                    </a>

                </div>


                <!-- BUSCADOR Y FILTROS -->
                <div class="medicos-herramientas">

                    <div class="filtros-medicos">

                        <div class="buscador-medicos">

                            <i class="bi bi-search"></i>

                            <input
                                type="text"
                                id="buscarReceta"
                                class="form-control"
                                placeholder="Buscar receta..."
                            >

                        </div>

                        <!-- SELECTOR DE FILTRO -->
                        <div class="selector-filtro">

                            <select
                                id="filtroReceta"
                                class="form-select"
                                aria-label="Seleccionar campo de búsqueda"
                            >

                                <option value="">Búsqueda general</option>
                                <option value="id">ID</option>
                                <option value="medicamento">Medicamento</option>
                                <option value="paciente">Paciente</option>
                                <option value="medico">Médico</option>
                                <option value="fecha">Fecha</option>
                                <option value="cantidad">Cantidad</option>
                                <option value="unidad">Unidad</option>
                                <option value="indicaciones">Indicaciones</option>

                            </select>

                        </div>

                        <!-- LIMPIAR FILTROS -->
                        <button
                            type="button"
                            id="limpiarFiltrosReceta"
                            class="btn btn-outline-secondary btn-limpiar"
                        >
                            <i class="bi bi-eraser"></i>
                            Limpiar filtros
                        </button>

                    </div>

                    <span class="total-registros">
                        <i class="bi bi-file-medical"></i>
                        Recetas registradas: <span id="totalRecetas">0</span>
                    </span>

                </div>


                <!-- TABLA -->
                <div class="tabla-contenedor">

                    <div class="table-responsive">

                        <table class="table tabla-medicos align-middle">

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Medicamento</th>
                                    <th>Paciente</th>
                                    <th>Médico</th>
                                    <th>Fecha</th>
                                    <th>Cantidad</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>

                            <tbody id="tablaRecetas">

                                <?php if (count($recetas) > 0): ?>

                                    <?php foreach ($recetas as $receta): ?>

                                        <?php

                                            // Obtener los datos de la receta
                                            $id = $receta->getIdReceta();
                                            $idMedico = $receta->getIdMedico();
                                            $idPaciente = $receta->getIdPaciente();
                                            $medicamento = $receta->getMedicamento();
                                            $fecha = $receta->getFecha();
                                            $cantidad = $receta->getCantidad();
                                            $unidad = $receta->getUnidad();
                                            $indicaciones = $receta->getIndicaciones();

                                            // Obtener nombres del médico y paciente
                                            $medicoTexto = $medicosPorId[$idMedico] ?? 'No disponible';

                                            $pacienteTexto = $pacientesPorId[$idPaciente] ?? 'No disponible';

                                            // Iniciales para el avatar
                                            $iniciales = strtoupper(
                                                substr($medicamento, 0, 1)
                                            );

                                        ?>

                                        <tr
                                            data-id="<?= htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8') ?>"
                                            data-medicamento="<?= htmlspecialchars($medicamento, ENT_QUOTES, 'UTF-8') ?>"
                                            data-paciente="<?= htmlspecialchars($pacienteTexto, ENT_QUOTES, 'UTF-8') ?>"
                                            data-medico="<?= htmlspecialchars($medicoTexto, ENT_QUOTES, 'UTF-8') ?>"
                                            data-fecha="<?= htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') ?>"
                                            data-cantidad="<?= htmlspecialchars((string)$cantidad, ENT_QUOTES, 'UTF-8') ?>"
                                            data-unidad="<?= htmlspecialchars($unidad, ENT_QUOTES, 'UTF-8') ?>"
                                            data-indicaciones="<?= htmlspecialchars($indicaciones, ENT_QUOTES, 'UTF-8') ?>"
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
                                                            <?= htmlspecialchars($medicamento, ENT_QUOTES, 'UTF-8') ?>
                                                        </strong>

                                                        <small>
                                                            <?= htmlspecialchars($indicaciones, ENT_QUOTES, 'UTF-8') ?>
                                                        </small>
                                                    </div>

                                                </div>

                                            </td>

                                            <td>
                                                <?= htmlspecialchars($pacienteTexto, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($medicoTexto, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars((string)$cantidad, ENT_QUOTES, 'UTF-8') ?>
                                                <?= htmlspecialchars($unidad, ENT_QUOTES, 'UTF-8') ?>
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
                                                        data-medicamento="<?= htmlspecialchars($medicamento, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-medico="<?= htmlspecialchars($medicoTexto, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-paciente="<?= htmlspecialchars($pacienteTexto, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-fecha="<?= htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-cantidad="<?= htmlspecialchars((string)$cantidad, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-unidad="<?= htmlspecialchars($unidad, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-indicaciones="<?= htmlspecialchars($indicaciones, ENT_QUOTES, 'UTF-8') ?>"
                                                    >
                                                        <i class="bi bi-eye"></i>
                                                        Detalles
                                                    </button>


                                                    <!-- BOTÓN EDITAR -->
                                                    <a
                                                        href="/PF_Farmacia_WEB/recetas/editar/<?= urlencode((string)$id) ?>"
                                                        class="btn btn-editar"
                                                        title="Editar receta"
                                                    >
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>


                                                    <!-- ELIMINAR: SOLO ADMINISTRADOR -->
                                                    <?php if ($esAdministrador): ?>

                                                        <form
                                                            action="/PF_Farmacia_WEB/frontend/scripts/procesar_bajas_recetas.php"
                                                            method="POST"
                                                            class="d-inline"
                                                            onsubmit="return confirm('¿Estás seguro de eliminar esta receta?');"
                                                        >

                                                            <input
                                                                type="hidden"
                                                                name="ID_Receta"
                                                                value="<?= htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8') ?>"
                                                            >

                                                            <button
                                                                type="submit"
                                                                class="btn btn-eliminar"
                                                                title="Eliminar receta"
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

                                    <!-- La tabla se completa desde obtener_recetas.php -->

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>


                    <!-- PIE DE TABLA -->
                    <div class="tabla-pie">

                        <span>
                            Mostrando <strong id="registrosVisibles">0</strong> recetas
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
                        <h5 class="modal-title">Detalles de la receta</h5>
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
                            <i class="bi bi-capsule"></i>
                        </div>

                        <div>
                            <h5 id="detalleMedicamento">Medicamento</h5>
                            <span id="detalleFecha">Fecha</span>
                        </div>

                    </div>

                    <div class="detalle-datos">

                        <div class="detalle-item">
                            <span>ID de la receta</span>
                            <strong id="detalleId">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Medicamento</span>
                            <strong id="detalleMedicamentoCampo">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Paciente</span>
                            <strong id="detallePaciente">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Médico</span>
                            <strong id="detalleMedico">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Fecha</span>
                            <strong id="detalleFechaCampo">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Cantidad</span>
                            <strong id="detalleCantidad">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Unidad</span>
                            <strong id="detalleUnidad">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Indicaciones</span>
                            <strong id="detalleIndicaciones">-</strong>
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
        const buscarReceta = document.getElementById('buscarReceta');
        const filtroReceta = document.getElementById('filtroReceta');
        const limpiarFiltrosReceta = document.getElementById('limpiarFiltrosReceta');
        const tablaRecetas = document.getElementById('tablaRecetas');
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
        function aplicarFiltroRecetas() {

            if (!tablaRecetas) return;

            const texto = normalizarTexto(buscarReceta.value);
            const campo = filtroReceta.value;

            u('#tablaRecetas tr').each(function (fila) {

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
        if (buscarReceta && filtroReceta && tablaRecetas) {

            buscarReceta.addEventListener('input', aplicarFiltroRecetas);

            filtroReceta.addEventListener('change', aplicarFiltroRecetas);

        }


        // LIMPIAR FILTROS
        if (limpiarFiltrosReceta) {

            limpiarFiltrosReceta.addEventListener('click', function () {

                buscarReceta.value = '';
                filtroReceta.value = '';

                aplicarFiltroRecetas();

                buscarReceta.focus();

            });

        }


        // CARGAR DATOS EN EL MODAL
        if (modalDetalles) {

            modalDetalles.addEventListener('show.bs.modal', function (evento) {

                const boton = evento.relatedTarget;

                if (!boton) return;

                const datos = boton.dataset;

                document.getElementById('detalleId').textContent = datos.id || '-';

                document.getElementById('detalleMedicamento').textContent =
                    datos.medicamento || '-';

                document.getElementById('detalleFecha').textContent =
                    datos.fecha || '-';

                document.getElementById('detalleMedicamentoCampo').textContent =
                    datos.medicamento || '-';

                document.getElementById('detallePaciente').textContent =
                    datos.paciente || '-';

                document.getElementById('detalleMedico').textContent =
                    datos.medico || '-';

                document.getElementById('detalleFechaCampo').textContent =
                    datos.fecha || '-';

                document.getElementById('detalleCantidad').textContent =
                    datos.cantidad || '-';

                document.getElementById('detalleUnidad').textContent =
                    datos.unidad || '-';

                document.getElementById('detalleIndicaciones').textContent =
                    datos.indicaciones || '-';

            });

        }

        const esAdministrador = <?= json_encode($esAdministrador) ?>;
        const totalRecetas = document.getElementById('totalRecetas');
        const registrosVisibles = document.getElementById('registrosVisibles');
        const mensajeCarga = document.getElementById('mensajeCarga');

        function crearCelda(texto, clase) {

            const celda = document.createElement('td');

            if (clase) celda.className = clase;
            celda.textContent = texto;

            return celda;

        }

        function crearFilaReceta(receta) {

            const fila = document.createElement('tr');
            const datos = {
                id: receta.id,
                medicamento: receta.medicamento,
                paciente: receta.paciente,
                medico: receta.medico,
                fecha: receta.fecha,
                cantidad: receta.cantidad,
                unidad: receta.unidad,
                indicaciones: receta.indicaciones,
                version: receta.version
            };

            Object.assign(fila.dataset, datos);
            fila.appendChild(crearCelda(receta.id));

            const celdaMedicamento = document.createElement('td');
            const contenedorMedicamento = document.createElement('div');
            const avatar = document.createElement('div');
            const textoMedicamento = document.createElement('div');
            const medicamento = document.createElement('strong');
            const indicaciones = document.createElement('small');

            contenedorMedicamento.className = 'medico-nombre';
            avatar.className = 'avatar-medico';
            avatar.textContent = receta.medicamento.charAt(0).toUpperCase();
            medicamento.textContent = receta.medicamento;
            indicaciones.textContent = receta.indicaciones;
            textoMedicamento.append(medicamento, indicaciones);
            contenedorMedicamento.append(avatar, textoMedicamento);
            celdaMedicamento.appendChild(contenedorMedicamento);
            fila.appendChild(celdaMedicamento);

            fila.appendChild(crearCelda(receta.paciente));
            fila.appendChild(crearCelda(receta.medico));
            fila.appendChild(crearCelda(receta.fecha));
            fila.appendChild(crearCelda(`${receta.cantidad} ${receta.unidad}`));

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

            enlaceEditar.href = `/PF_Farmacia_WEB/recetas/editar/${encodeURIComponent(receta.id)}`;
            enlaceEditar.className = 'btn btn-editar';
            enlaceEditar.title = 'Editar receta';
            iconoEditar.className = 'bi bi-pencil-square';
            enlaceEditar.appendChild(iconoEditar);
            acciones.append(botonDetalles, enlaceEditar);

            if (esAdministrador) {
                const formulario = document.createElement('form');
                const idInput = document.createElement('input');
                const botonEliminar = document.createElement('button');
                const iconoEliminar = document.createElement('i');

                formulario.action = '/PF_Farmacia_WEB/frontend/scripts/procesar_bajas_recetas.php';
                formulario.method = 'POST';
                formulario.className = 'd-inline';
                formulario.onsubmit = function () {
                    return confirm('¿Estás seguro de eliminar esta receta?');
                };

                idInput.type = 'hidden';
                idInput.name = 'ID_Receta';
                idInput.value = receta.id;

                const versionInput = document.createElement('input');
                versionInput.type = 'hidden';
                versionInput.name = 'version';
                versionInput.value = receta.version;
                botonEliminar.type = 'submit';
                botonEliminar.className = 'btn btn-eliminar';
                botonEliminar.title = 'Eliminar receta';
                iconoEliminar.className = 'bi bi-trash3';
                botonEliminar.appendChild(iconoEliminar);
                formulario.append(idInput, versionInput, botonEliminar);
                acciones.appendChild(formulario);
            }

            celdaAcciones.appendChild(acciones);
            fila.appendChild(celdaAcciones);

            return fila;

        }

        async function cargarRecetas() {

            try {

                mensajeCarga.className = 'alert alert-info';
                mensajeCarga.textContent = 'Cargando recetas...';
                mensajeCarga.style.display = 'block';

                const [respuesta] = await Promise.all([
                    fetch('/PF_Farmacia_WEB/frontend/scripts/obtener_recetas.php'),
                    new Promise(resolve => setTimeout(resolve, 500))
                ]);

                if (!respuesta.ok) {
                    throw new Error('No fue posible obtener las recetas.');
                }

                const resultado = await respuesta.json();

                if (!resultado.success) {
                    throw new Error(resultado.mensaje || 'Error al consultar recetas.');
                }

                tablaRecetas.replaceChildren();

                if (resultado.recetas.length === 0) {
                    const filaVacia = document.createElement('tr');
                    const mensaje = crearCelda('No hay recetas registradas.', 'text-center py-4');
                    filaVacia.dataset.emptyState = 'true';
                    mensaje.colSpan = 7;
                    filaVacia.appendChild(mensaje);
                    tablaRecetas.appendChild(filaVacia);
                } else {
                    resultado.recetas.forEach(function (receta) {
                        tablaRecetas.appendChild(crearFilaReceta(receta));
                    });
                }

                totalRecetas.textContent = resultado.recetas.length;
                registrosVisibles.textContent = resultado.recetas.length;
                mensajeCarga.style.display = 'none';
                aplicarFiltroRecetas();
            } catch (error) {

                console.error(error);

                mensajeCarga.className = 'alert alert-danger';
                mensajeCarga.textContent = error.message;
                tablaRecetas.replaceChildren();
                totalRecetas.textContent = '0';
                registrosVisibles.textContent = '0';
            }

        }

        cargarRecetas();


    </script>

</body>
</html>
