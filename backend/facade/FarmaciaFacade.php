<?php

namespace App\facade;

use App\Config\Conexion;

use App\DAO\MedicoDAO;
use App\DAO\PacienteDAO;
use App\DAO\RecetaDAO;
use App\DAO\UsuarioDAO;
use App\DAO\RecuperacionPasswordDAO;
use App\DAO\PapeleraDAO;
use App\DAO\DashboardDAO;

use App\Services\MedicoService;
use App\Services\PacienteService;
use App\Services\RecetaService;
use App\Services\UsuarioService;
use App\Services\RecuperacionPasswordService;
use App\Services\PapeleraService;
use App\Services\DashboardService;

use App\Controllers\MedicoController;
use App\Controllers\PacienteController;
use App\Controllers\RecetaController;
use App\Controllers\UsuarioController;
use App\Controllers\RecuperacionPasswordController;
use App\Controllers\PapeleraController;
use App\Controllers\DashboardController;

class FarmaciaFacade {

    private $medicoController;
    private $pacienteController;
    private $recetaController;
    private $usuarioController;
    private $recuperacionPasswordController;
    private $papeleraController;
    private $dashboardController;

    public function __construct() {

        // Obtener conexión a la base de datos
        $conexionBD = Conexion::getInstance();
        $conexion = $conexionBD->getConnection();

        // Configurar módulo de Médicos
        $medicoDAO = new MedicoDAO($conexion);
        $medicoService = new MedicoService($medicoDAO);
        $this->medicoController = new MedicoController($medicoService);

        // Configurar módulo de Pacientes
        $pacienteDAO = new PacienteDAO($conexion);
        $pacienteService = new PacienteService($pacienteDAO, $medicoDAO);
        $this->pacienteController = new PacienteController($pacienteService);

        // Configurar módulo de Recetas
        $recetaDAO = new RecetaDAO($conexion);
        $recetaService = new RecetaService($recetaDAO);
        $this->recetaController = new RecetaController($recetaService);

        // Configurar módulo de Usuarios
        $usuarioDAO = new UsuarioDAO($conexion);
        $usuarioService = new UsuarioService($usuarioDAO);
        $this->usuarioController = new UsuarioController($usuarioService);

        // Configurar módulo de recuperación de contraseñas
        $recuperacionDAO = new RecuperacionPasswordDAO($conexion);

        $recuperacionService = new RecuperacionPasswordService(
            $usuarioDAO,
            $recuperacionDAO
        );

        $this->recuperacionPasswordController = new RecuperacionPasswordController($recuperacionService);

        $papeleraDAO = new PapeleraDAO($conexion);

        $papeleraService = new PapeleraService($papeleraDAO);

        $this->papeleraController = new PapeleraController($papeleraService);


        // =====================================
        // CONFIGURAR MÓDULO DE DASHBOARD
        // =====================================

        $dashboardDAO = new DashboardDAO($conexion);

        $dashboardService = new DashboardService($dashboardDAO);

        $this->dashboardController = new DashboardController(
            $dashboardService
        );
    }

    // =====================================
    // MÉTODOS DEL MÓDULO DE MÉDICOS
    // =====================================

    public function registrarMedico($datos) {
        return $this->medicoController->registrar($datos);
    }

    public function consultarMedico($id) {
        return $this->medicoController->consultar($id);
    }

    public function listarMedicos() {
        return $this->medicoController->listar();
    }

    public function actualizarMedico($datos) {
        return $this->medicoController->actualizar($datos);
    }

    public function eliminarMedico($id, $idUsuario, $nombreUsuario, $version) {
        return $this->medicoController->eliminar(
            $id,
            $idUsuario,
            $nombreUsuario,
            $version
        );
    }

    public function filtrarMedicos($filtros) {
        return $this->medicoController->filtrar($filtros);
    }

    public function buscarMedicosPorNombre($termino) {
        return $this->medicoController->buscarPorNombre($termino);
    }

    // =====================================
    // MÉTODOS DEL MÓDULO DE PACIENTES
    // =====================================

    public function registrarPaciente($datos) {
        return $this->pacienteController->registrar($datos);
    }

    public function consultarPaciente($id) {
        return $this->pacienteController->consultar($id);
    }

    public function listarPacientes() {
        return $this->pacienteController->listar();
    }

    public function actualizarPaciente($datos) {
        return $this->pacienteController->actualizar($datos);
    }

    public function eliminarPaciente($id, $idUsuario, $nombreUsuario, $version) {

        return $this->pacienteController->eliminar(
            $id,
            $idUsuario,
            $nombreUsuario,
            $version
        );
    }

    public function filtrarPacientes($filtros) {
        return $this->pacienteController->filtrar($filtros);
    }

    // Buscar pacientes por nombre o apellidos
    public function buscarPacientesPorNombre($termino) {
        return $this->pacienteController->buscarPorNombre($termino);
    }

    // =====================================
    // MÉTODOS DEL MÓDULO DE RECETAS
    // =====================================

    public function registrarReceta($datos) {
        return $this->recetaController->registrar($datos);
    }

    public function consultarReceta($id) {
        return $this->recetaController->consultar($id);
    }

    public function listarRecetas() {
        return $this->recetaController->listar();
    }

    public function actualizarReceta($datos) {
        return $this->recetaController->actualizar($datos);
    }

    public function eliminarReceta($id, $idUsuario, $nombreUsuario, $version) {
        return $this->recetaController->eliminar(
            $id,
            $idUsuario,
            $nombreUsuario,
            $version
        );
    }

    public function filtrarRecetas($filtros) {
        return $this->recetaController->filtrar($filtros);
    }

    public function contarRecetasPaciente($idPaciente) {
        return $this->recetaController->contarPorPaciente($idPaciente);
    }

    
    // =====================================
    // MÉTODOS DEL MÓDULO DE USUARIOS
    // =====================================

    public function registrarUsuario($nombre, $usuario, $password, $rol) {
        return $this->usuarioController->registrar(
            $nombre,
            $usuario,
            $password,
            $rol
        );
    }

    public function consultarUsuario($id) {
        return $this->usuarioController->consultar($id);
    }

    public function listarUsuarios() {
        return $this->usuarioController->listar();
    }

    public function actualizarEmpleado($id, $nombre, $usuario, $password = null) {
        return $this->usuarioController->actualizar(
            $id,
            $nombre,
            $usuario,
            $password
        );
    }

    public function cambiarEstadoUsuario($id, $estado) {
        return $this->usuarioController->cambiarEstado(
            $id,
            $estado
        );
    }

    public function autenticarUsuario($usuario, $password) {
        return $this->usuarioController->autenticar(
            $usuario,
            $password
        );
    }

    
    // =====================================
    // MÉTODOS DEL MÓDULO DE RECUPERACIÓN
    // =====================================

    public function solicitarRecuperacionPassword($usuario) {
        return $this->recuperacionPasswordController->solicitar($usuario);
    }

    public function validarTokenRecuperacion($token) {
        return $this->recuperacionPasswordController->validarToken($token);
    }

    public function restablecerPassword($token, $password, $confirmacion) {
        return $this->recuperacionPasswordController->restablecer(
            $token,
            $password,
            $confirmacion
        );
    }

    // =====================================
    // MÉTODOS DEL MÓDULO DE PAPELERA
    // =====================================

    // Listar registros eliminados
    public function listarPapelera($filtros = []) {
        return $this->papeleraController->listarEliminados($filtros);
    }

    // Consultar un registro de auditoría
    public function buscarRegistroPapelera($idAuditoria) {
        return $this->papeleraController->buscarPorId($idAuditoria);
    }

    // Restaurar registro individual o agrupado
    public function restaurarPapelera($idAuditoria, $idUsuario, $nombreUsuario) {
        return $this->papeleraController->restaurar(
            $idAuditoria,
            $idUsuario,
            $nombreUsuario
        );
    }

    // =====================================
// MÉTODOS DEL MÓDULO DE DASHBOARD
// =====================================

// Obtener indicadores generales
public function obtenerResumenDashboard() {
    return $this->dashboardController->obtenerResumen();
}

// Obtener reporte de recetas por periodo
public function obtenerReporteRecetas(
    $fechaInicio,
    $fechaFin,
    $idMedico = null,
    $idPaciente = null
) {
    return $this->dashboardController->obtenerReporteRecetas(
        $fechaInicio,
        $fechaFin,
        $idMedico,
        $idPaciente
    );
}

// Listar recetas mediante la vista
public function listarRecetasDetalladas() {
    return $this->dashboardController->listarRecetasDetalladas();
}

// Obtener total de recetas por paciente
public function obtenerTotalRecetasPaciente($idPaciente) {
    return $this->dashboardController
        ->obtenerTotalRecetasPaciente($idPaciente);
}

// Obtener total de recetas por médico
public function obtenerTotalRecetasMedico($idMedico) {
    return $this->dashboardController
        ->obtenerTotalRecetasMedico($idMedico);
}

// Obtener datos para gráfica mensual
public function obtenerRecetasPorMes() {
    return $this->dashboardController->obtenerRecetasPorMes();
}

// Obtener datos para gráfica por médico
public function obtenerRecetasPorMedico() {
    return $this->dashboardController->obtenerRecetasPorMedico();
}

// Obtener actividad de auditoría
public function obtenerActividadAuditoria($limite = 10) {
    return $this->dashboardController
        ->obtenerActividadAuditoria($limite);
}

    

    
}
