<?php

session_start();

require_once dirname(__DIR__, 3) . '/backend/config/Autoload.php';

use App\facade\FarmaciaFacade;
use App\Middleware\AuthMiddleware;

// Proteger el dashboard
AuthMiddleware::requireRole(
    ['Administrador', 'Empleado'],
    '../login.php'
);

// Recuperar datos anteriores, si existen
$datosReceta = $_SESSION['datos_receta'] ?? [];

// Limpiar datos guardados en sesión
unset($_SESSION['datos_receta']);

// Crear la fachada
$farmacia = new FarmaciaFacade();

// Recuperar médico y paciente anteriores, si existen
$medicoAnterior = !empty($datosReceta['id_Medico']) ? $farmacia->consultarMedico($datosReceta['id_Medico']) : null;

$pacienteAnterior = !empty($datosReceta['id_Paciente']) ? $farmacia->consultarPaciente($datosReceta['id_Paciente']) : null;

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrar receta | Farmacias R-X</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- CSS personalizado -->
    <link rel="stylesheet" href="../../css/dashboard.css">
    <link rel="stylesheet" href="../../css/listados.css">
    <link rel="stylesheet" href="../../css/registrar.css">

</head>

<body>

    <div class="contenedor">

        <!-- MENÚ LATERAL -->
        <aside class="sidebar">

            <div class="sidebar-logo">
                <i class="bi bi-capsule-pill"></i>
                <span>Farmacias R-X</span>
            </div>

            <div class="sidebar-menu">

                <p class="menu-titulo">MENÚ PRINCIPAL</p>

                <a href="../dashboard.php" class="menu-enlace">
                    <i class="bi bi-house-door"></i>
                    <span>Inicio</span>
                </a>

                <a href="../medicos/consultar.php" class="menu-enlace">
                    <i class="bi bi-person-badge"></i>
                    <span>Médicos</span>
                </a>

                <a href="../pacientes/consultar.php" class="menu-enlace">
                    <i class="bi bi-people"></i>
                    <span>Pacientes</span>
                </a>

                <a href="consultar.php" class="menu-enlace activo">
                    <i class="bi bi-file-medical"></i>
                    <span>Recetas</span>
                </a>

            </div>

            <div class="sidebar-footer">

                <a href="../login.php" class="menu-enlace">
                    <i class="bi bi-box-arrow-left"></i>
                    <span>Cerrar sesión</span>
                </a>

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

                <div>
                    <h1>Registrar receta</h1>
                    <p>Ingresa la información de la nueva receta médica.</p>
                </div>

                <div class="usuario-info">
                    <i class="bi bi-person-circle"></i>
                    <span>Administrador</span>
                </div>

            </header>


            <!-- FORMULARIO -->
            <section class="seccion-registro">

                <div class="registro-superior">

                    <div>
                        <a href="consultar.php" class="volver-listado">
                            <i class="bi bi-arrow-left"></i>
                            Volver al listado
                        </a>

                        <h2>Información de la receta</h2>

                        <p>
                            Completa los siguientes campos para registrar una receta médica.
                        </p>
                    </div>

                </div>


                <div class="formulario-contenedor">

                    <div class="formulario-encabezado">

                        <div class="icono-formulario">
                            <i class="bi bi-file-medical"></i>
                        </div>

                        <div>
                            <h3>Datos de la receta médica</h3>
                            <p>Los campos marcados con * son obligatorios.</p>
                        </div>

                    </div>


                    <form action="../../scripts/procesar_altas_recetas.php" method="POST">


                        <!-- RELACIÓN MÉDICO Y PACIENTE -->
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
                                        value="<?= htmlspecialchars(
                                            (string)($datosReceta['id_Medico'] ?? ''),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                    >

                                    <div
                                        id="sugerencias_medicos"
                                        class="list-group mt-1"
                                    ></div>

                                    <small class="text-muted">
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
                                        value="<?= htmlspecialchars(
                                            (string)($datosReceta['id_Paciente'] ?? ''),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                    >

                                    <div
                                        id="sugerencias_pacientes"
                                        class="list-group mt-1"
                                    ></div>

                                    <small class="text-muted">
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

                                <div class="col-md-6">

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
                                        value="<?= htmlspecialchars($datosReceta['Medicamento'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                                        required
                                        value="<?= htmlspecialchars($datosReceta['Fecha'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-6">

                                    <label for="Cantidad" class="form-label">
                                        Cantidad *
                                    </label>

                                    <input
                                        type="number"
                                        class="form-control"
                                        id="Cantidad"
                                        name="Cantidad"
                                        min="1"
                                        step="1"
                                        placeholder="Ej. 2"
                                        required
                                        value="<?= htmlspecialchars($datosReceta['Cantidad'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                </div>


                                <div class="col-md-6">

                                    <label for="Unidad" class="form-label">
                                        Unidad *
                                    </label>

                                    <select
                                        class="form-select"
                                        id="Unidad"
                                        name="Unidad"
                                        required
                                    >

                                        <option value="">
                                            Selecciona una unidad
                                        </option>

                                        <?php
                                            $unidades = [
                                                'Tabletas',
                                                'Cápsulas',
                                                'Mililitros',
                                                'Gotas',
                                                'Piezas',
                                                'Sobres',
                                                'Aplicaciones'
                                            ];
                                        ?>

                                        <?php foreach ($unidades as $unidad): ?>

                                            <option
                                                value="<?= htmlspecialchars($unidad, ENT_QUOTES, 'UTF-8') ?>"
                                                <?= (($datosReceta['Unidad'] ?? '') === $unidad) ? 'selected' : '' ?>
                                            >
                                                <?= htmlspecialchars($unidad, ENT_QUOTES, 'UTF-8') ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                            </div>

                        </div>


                        <!-- INDICACIONES -->
                        <div class="grupo-formulario">

                            <h4>
                                <i class="bi bi-clipboard2-pulse"></i>
                                Indicaciones médicas
                            </h4>

                            <div class="row g-3">

                                <div class="col-12">

                                    <label for="Indicaciones" class="form-label">
                                        Indicaciones *
                                    </label>

                                    <textarea
                                        class="form-control"
                                        id="Indicaciones"
                                        name="Indicaciones"
                                        maxlength="100"
                                        rows="3"
                                        placeholder="Escribe las indicaciones del medicamento..."
                                        required
                                    ><?= htmlspecialchars($datosReceta['Indicaciones'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                                    <small class="form-text">
                                        Máximo 100 caracteres.
                                    </small>

                                </div>

                            </div>

                        </div>


                        <!-- BOTONES -->
                        <div class="formulario-acciones">

                            <a href="consultar.php" class="btn btn-cancelar">
                                Cancelar
                            </a>

                            <button type="submit" class="btn btn-guardar">
                                <i class="bi bi-check-lg"></i>
                                Guardar receta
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

            // Temporizadores independientes para cada búsqueda
            let temporizadorMedico;
            let temporizadorPaciente;

            // Controlar solicitudes anteriores
            let controladorMedico;
            let controladorPaciente;


            // ==========================================
            // FUNCIÓN PARA MOSTRAR SUGERENCIAS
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

                // Si cambia el texto, se invalida la selección anterior
                idMedico.value = '';
                buscarMedico.setCustomValidity('');
                sugerenciasMedicos.replaceChildren();

                const termino = buscarMedico.value.trim();

                if (termino.length < 2) {
                    return;
                }

                temporizadorMedico = setTimeout(async function () {

                    if (controladorMedico) {
                        controladorMedico.abort();
                    }

                    controladorMedico = new AbortController();

                    try {

                        const respuesta = await fetch(
                            '../../scripts/buscar_medicos.php?q=' + encodeURIComponent(termino),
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

                // Si cambia el texto, se invalida la selección anterior
                idPaciente.value = '';
                buscarPaciente.setCustomValidity('');
                sugerenciasPacientes.replaceChildren();

                const termino = buscarPaciente.value.trim();

                if (termino.length < 2) {
                    return;
                }

                temporizadorPaciente = setTimeout(async function () {

                    if (controladorPaciente) {
                        controladorPaciente.abort();
                    }

                    controladorPaciente = new AbortController();

                    try {

                        const respuesta = await fetch(
                            '../../scripts/buscar_pacientes.php?q=' + encodeURIComponent(termino),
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
            // VALIDAR SELECCIONES ANTES DE REGISTRAR
            // ==========================================

            formulario.addEventListener('submit', function (evento) {

                if (!idMedico.value) {

                    evento.preventDefault();

                    buscarMedico.setCustomValidity(
                        'Debes seleccionar un médico de las sugerencias.'
                    );

                    buscarMedico.reportValidity();

                    return;
                }

                if (!idPaciente.value) {

                    evento.preventDefault();

                    buscarPaciente.setCustomValidity(
                        'Debes seleccionar un paciente de las sugerencias.'
                    );

                    buscarPaciente.reportValidity();

                }

            });

        });
    </script>


</body>
</html>
