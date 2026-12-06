<?php

session_start();

// Cargar el autoload
require_once __DIR__ . '/../../../backend/config/autoload.php';

use App\Middleware\AuthMiddleware;

// Proteger el listado
AuthMiddleware::requireRole(
    ['Administrador', 'Empleado'],
    '/PF_Farmacia_WEB/login'
);

// Identificar si el usuario es administrador
$esAdministrador = ($_SESSION['rol'] ?? '') === 'Administrador';

date_default_timezone_set('America/Mexico_City');
$fechaActual = date('d/m/Y');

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

    <title>Médicos | Farmacias R-X</title>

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
                <div class="user-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>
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
                Cargando médicos...
            </div>


            <!-- ENCABEZADO -->
            <header class="encabezado">
                <div class="encabezado-titulo">
                    <span class="breadcrumb-text">FARMACIAS R-X / MÉDICOS</span>
                    <h1>Médicos</h1>
                    <p>Administración y gestión de médicos registrados.</p>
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


            <!-- CONTENIDO DEL LISTADO -->
            <section class="seccion-medicos">

                <div class="medicos-superior">

                    <div>
                        <h2>Listado de médicos</h2>
                        <p>Consulta y administra la información de los médicos.</p>
                    </div>

                    <a href="/PF_Farmacia_WEB/medicos/registrar" class="btn btn-agregar">
                        <i class="bi bi-plus-lg"></i>
                        Agregar médico
                    </a>

                </div>


                <!-- BUSCADOR Y FILTROS -->
                <div class="medicos-herramientas">

                    <div class="filtros-medicos">

                        <!-- BARRA DE BÚSQUEDA -->
                        <div class="buscador-medicos">

                            <i class="bi bi-search"></i>

                            <input
                                type="text"
                                id="buscarMedico"
                                class="form-control"
                                placeholder="Buscar médico..."
                            >

                        </div>


                        <!-- SELECTOR DE CAMPO -->
                        <div class="selector-filtro">

                            <select
                                id="filtroMedico"
                                class="form-select"
                                aria-label="Seleccionar campo de búsqueda"
                            >

                                <option value="">Búsqueda general</option>
                                <option value="id">ID</option>
                                <option value="nombre">Nombre</option>
                                <option value="primerAp">Primer apellido</option>
                                <option value="segundoAp">Segundo apellido</option>
                                <option value="ssn">SSN</option>
                                <option value="especialidad">Especialidad</option>
                                <option value="experiencia">Años de experiencia</option>

                            </select>

                        </div>


                        <!-- BOTÓN LIMPIAR -->
                        <button
                            type="button"
                            id="limpiarFiltros"
                            class="btn btn-outline-secondary btn-limpiar"
                        >

                            <i class="bi bi-eraser"></i>
                            Limpiar filtros

                        </button>

                    </div>


                    <span class="total-registros">
                        <i class="bi bi-person-badge"></i>
                        Médicos registrados: <span id="totalMedicos">0
                        </span>

                </div>


                <!-- TABLA -->
                <div class="tabla-contenedor">

                    <div class="table-responsive">

                        <table class="table tabla-medicos align-middle">

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Médico</th>
                                    <th>SSN</th>
                                    <th>Especialidad</th>
                                    <th>Experiencia</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>

                            <tbody id="tablaMedicos">
                                <!-- Los médicos se cargarán mediante fetch() -->
                            </tbody>

                        </table>

                    </div>


                    <!-- PIE DE TABLA -->
                    <div class="tabla-pie">

                        <span>
                            Mostrando <strong id="registrosVisibles">0</strong> médicos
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
                        <h5 class="modal-title">Detalles del médico</h5>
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
                            <i class="bi bi-person-badge"></i>
                        </div>

                        <div>
                            <h5 id="detalleNombre">Nombre del médico</h5>
                            <span id="detalleEspecialidad">Especialidad</span>
                        </div>

                    </div>

                    <div class="detalle-datos">

                        <div class="detalle-item">
                            <span>ID del médico</span>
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
                            <span>Especialidad</span>
                            <strong id="detalleEspecialidadCampo">-</strong>
                        </div>

                        <div class="detalle-item">
                            <span>Años de experiencia</span>
                            <strong id="detalleExperiencia">-</strong>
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


    <!-- FUNCIONALIDAD CON UMBRELLA JS -->
    <script>

        const esAdministrador = <?= $esAdministrador ? 'true' : 'false' ?>;
        /* ==========================================
        CONSULTAR MÉDICOS CON FETCH
        ========================================== */

        const totalMedicos = document.getElementById('totalMedicos');
        const registrosVisibles = document.getElementById('registrosVisibles');
        const mensajeCarga = document.getElementById('mensajeCarga');

        async function cargarMedicos() {

            try {

                mensajeCarga.className = 'alert alert-info';
                mensajeCarga.textContent = 'Cargando médicos...';
                mensajeCarga.style.display = 'block';

                const [respuesta] = await Promise.all([
                    fetch('/PF_Farmacia_WEB/frontend/scripts/obtener_medicos.php'),

                    new Promise(resolve => setTimeout(resolve, 500))
                ]);

                if (!respuesta.ok) {
                    throw new Error('No fue posible obtener los médicos.');
                }

                const datos = await respuesta.json();

                if (!datos.success) {
                    throw new Error(datos.mensaje || 'Error al consultar médicos.');
                }

                // Limpiar tabla
                tabla.innerHTML = '';

                // Actualizar contador
                totalMedicos.textContent = datos.medicos.length;

                // Si no existen médicos
                if (datos.medicos.length === 0) {

                    tabla.innerHTML = `
                        <tr data-empty-state="true">
                            <td colspan="6" class="text-center py-4">
                                No hay médicos registrados.
                            </td>
                        </tr>
                    `;

                    registrosVisibles.textContent = '0';
                    mensajeCarga.style.display = 'none';
                    return;
                }

                // Crear filas
                datos.medicos.forEach(medico => {

                    const fila = document.createElement('tr');

                    // Datos para los filtros
                    fila.dataset.id = medico.id;
                    fila.dataset.nombre = medico.nombre;
                    fila.dataset.primerAp = medico.primerAp;
                    fila.dataset.segundoAp = medico.segundoAp;
                    fila.dataset.ssn = medico.ssn;
                    fila.dataset.especialidad = medico.especialidad;
                    fila.dataset.experiencia = medico.experiencia;

                    const iniciales = (
                        (medico.nombre[0] || '') +
                        (medico.primerAp[0] || '')
                    ).toUpperCase();

                    // Primera celda: ID
                    const celdaId = document.createElement('td');
                    celdaId.textContent = medico.id;

                    // Segunda celda: Nombre y avatar
                    const celdaNombre = document.createElement('td');

                    const contenedorNombre = document.createElement('div');
                    contenedorNombre.className = 'medico-nombre';

                    const avatar = document.createElement('div');
                    avatar.className = 'avatar-medico';
                    avatar.textContent = iniciales;

                    const informacion = document.createElement('div');

                    const nombre = document.createElement('strong');
                    nombre.textContent = `${medico.nombre} ${medico.primerAp}`;

                    const apellido = document.createElement('small');
                    apellido.textContent = medico.segundoAp;

                    informacion.append(nombre, apellido);
                    contenedorNombre.append(avatar, informacion);
                    celdaNombre.append(contenedorNombre);

                    // Tercera celda: SSN
                    const celdaSSN = document.createElement('td');
                    celdaSSN.textContent = medico.ssn;

                    // Cuarta celda: Especialidad
                    const celdaEspecialidad = document.createElement('td');

                    const etiqueta = document.createElement('span');
                    etiqueta.className = 'especialidad';
                    etiqueta.textContent = medico.especialidad;

                    celdaEspecialidad.append(etiqueta);

                    // Quinta celda: Experiencia
                    const celdaExperiencia = document.createElement('td');
                    celdaExperiencia.textContent = `${medico.experiencia} años`;

                    // Sexta celda: Acciones
                    const celdaAcciones = document.createElement('td');

                    const acciones = document.createElement('div');
                    acciones.className = 'acciones';

                    // Botón detalles
                    const botonDetalles = document.createElement('button');

                    botonDetalles.type = 'button';
                    botonDetalles.className = 'btn btn-detalles';
                    botonDetalles.dataset.bsToggle = 'modal';
                    botonDetalles.dataset.bsTarget = '#modalDetalles';

                    botonDetalles.dataset.id = medico.id;
                    botonDetalles.dataset.ssn = medico.ssn;
                    botonDetalles.dataset.nombre = medico.nombre;
                    botonDetalles.dataset.primerAp = medico.primerAp;
                    botonDetalles.dataset.segundoAp = medico.segundoAp;
                    botonDetalles.dataset.especialidad = medico.especialidad;
                    botonDetalles.dataset.experiencia = medico.experiencia;

                    const iconoDetalles = document.createElement('i');
                    iconoDetalles.className = 'bi bi-eye';

                    botonDetalles.append(iconoDetalles, document.createTextNode(' Detalles'));

                    // Botón editar
                    const botonEditar = document.createElement('a');

                    botonEditar.href = `/PF_Farmacia_WEB/medicos/editar/${encodeURIComponent(medico.id)}`;
                    botonEditar.className = 'btn btn-editar';
                    botonEditar.title = 'Editar médico';

                    const iconoEditar = document.createElement('i');
                    iconoEditar.className = 'bi bi-pencil-square';

                    botonEditar.append(iconoEditar);

                    acciones.append(botonDetalles, botonEditar);

                    // Eliminar: únicamente administradores
                    if (esAdministrador) {

                        const formulario = document.createElement('form');

                        formulario.action = '/PF_Farmacia_WEB/frontend/scripts/procesar_bajas_medicos.php';
                        formulario.method = 'POST';
                        formulario.className = 'd-inline';

                        const idOculto = document.createElement('input');

                        idOculto.type = 'hidden';
                        idOculto.name = 'id_Medico';
                        idOculto.value = medico.id;

                        const versionOculta = document.createElement('input');
                        versionOculta.type = 'hidden';
                        versionOculta.name = 'version';
                        versionOculta.value = medico.version;

                        const botonEliminar = document.createElement('button');

                        botonEliminar.type = 'submit';
                        botonEliminar.className = 'btn btn-eliminar';
                        botonEliminar.title = 'Eliminar médico';

                        const iconoEliminar = document.createElement('i');
                        iconoEliminar.className = 'bi bi-trash3';

                        botonEliminar.append(iconoEliminar);

                        formulario.append(idOculto, versionOculta, botonEliminar);

                        // Confirmación de eliminación
                        formulario.addEventListener('submit', function(evento) {

                            if (!confirm('¿Estás seguro de eliminar este médico?')) {
                                evento.preventDefault();
                            }

                        });

                        acciones.append(formulario);

                    }

                    celdaAcciones.append(acciones);

                    // Agregar celdas a la fila
                    fila.append(
                        celdaId,
                        celdaNombre,
                        celdaSSN,
                        celdaEspecialidad,
                        celdaExperiencia,
                        celdaAcciones
                    );

                    tabla.append(fila);

                });

                mensajeCarga.style.display = 'none';

                // Aplicar filtros actuales
                aplicarFiltro();

            } catch (error) {

                console.error(error);

                mensajeCarga.className = 'alert alert-danger';
                mensajeCarga.textContent = error.message;

                tabla.innerHTML = '';

                totalMedicos.textContent = '0';
                registrosVisibles.textContent = '0';

            }

        }


        /* ==========================================
        BUSCADOR, FILTROS Y DETALLES DE MÉDICOS
        ========================================== */

        // Obtener los elementos principales
        const buscador = document.getElementById('buscarMedico');
        const filtro = document.getElementById('filtroMedico');
        const botonLimpiar = document.getElementById('limpiarFiltros');
        const tabla = document.getElementById('tablaMedicos');
        const modalDetalles = document.getElementById('modalDetalles');


        // ==========================================
        // NORMALIZAR TEXTO
        // Permite buscar sin importar acentos o mayúsculas
        // ==========================================

        function normalizarTexto(texto) {

            return texto
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();

        }


        // ==========================================
        // APLICAR BÚSQUEDA Y FILTROS
        // ==========================================

        function aplicarFiltro() {

        const texto = normalizarTexto(buscador.value);
        const campo = filtro.value;

        if (!tabla) {
            return;
        }

        let visibles = 0;

        u('#tablaMedicos tr').each(function (fila) {

            if (fila.dataset.emptyState === 'true') {
                return;
            }

            const datos = fila.dataset;
            let contenido = '';

            if (campo === '') {
                contenido = fila.textContent;
            } else {
                contenido = datos[campo] || '';
            }

            const coincide = normalizarTexto(contenido).includes(texto);

            fila.style.display = coincide ? '' : 'none';

            if (coincide) {
                visibles++;
            }

        });

        registrosVisibles.textContent = visibles;

    }


    // ==========================================
    // EVENTOS DEL BUSCADOR Y SELECTOR
    // ==========================================

    if (buscador && filtro && tabla) {

        buscador.addEventListener('input', aplicarFiltro);

        filtro.addEventListener('change', aplicarFiltro);

    }


    // ==========================================
    // LIMPIAR FILTROS
    // ==========================================

    if (botonLimpiar) {

        botonLimpiar.addEventListener('click', function () {

            // Vaciar el texto de búsqueda
            buscador.value = '';

            // Regresar a búsqueda general
            filtro.value = '';

            // Mostrar nuevamente todos los médicos
            aplicarFiltro();

            // Colocar el cursor en el buscador
            buscador.focus();

        });

    }


    // ==========================================
    // DETALLES DEL MÉDICO
    // ==========================================

    if (modalDetalles) {

        modalDetalles.addEventListener('show.bs.modal', function (evento) {

            const boton = evento.relatedTarget;

            if (!boton) {
                return;
            }

            // Leer los atributos del botón seleccionado
            const datos = boton.dataset;

            // Actualizar información del modal
            document.getElementById('detalleId').textContent = datos.id || '-';

            document.getElementById('detalleSSN').textContent = datos.ssn || '-';

            document.getElementById('detalleNombre').textContent =
                (datos.nombre || '') + ' ' + (datos.primerAp || '');

            document.getElementById('detalleEspecialidad').textContent =
                datos.especialidad || '-';

            document.getElementById('detalleNombreCampo').textContent =
                datos.nombre || '-';

            document.getElementById('detallePrimerAp').textContent =
                datos.primerAp || '-';

            document.getElementById('detalleSegundoAp').textContent =
                datos.segundoAp || '-';

            document.getElementById('detalleEspecialidadCampo').textContent =
                datos.especialidad || '-';

            document.getElementById('detalleExperiencia').textContent =
                (datos.experiencia || '0') + ' años';

        });

    }
    cargarMedicos();

    </script>

</body>
</html>
