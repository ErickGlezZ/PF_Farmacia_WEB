<?php

namespace App\Controllers;

use App\Services\DashboardService;

class DashboardController {

    private $dashboardService;

    public function __construct(
        DashboardService $dashboardService
    ) {
        $this->dashboardService = $dashboardService;
    }

    public function obtenerResumen() {
        return $this->dashboardService->obtenerResumen();
    }

    public function obtenerReporteRecetas(
        $fechaInicio,
        $fechaFin,
        $idMedico = null,
        $idPaciente = null
    ) {
        return $this->dashboardService->obtenerReporteRecetas(
            $fechaInicio,
            $fechaFin,
            $idMedico,
            $idPaciente
        );
    }

    public function listarRecetasDetalladas() {
        return $this->dashboardService->listarRecetasDetalladas();
    }

    public function obtenerTotalRecetasPaciente($idPaciente) {
        return $this->dashboardService
            ->obtenerTotalRecetasPaciente($idPaciente);
    }

    public function obtenerTotalRecetasMedico($idMedico) {
        return $this->dashboardService
            ->obtenerTotalRecetasMedico($idMedico);
    }

    public function obtenerRecetasPorMes() {
        return $this->dashboardService->obtenerRecetasPorMes();
    }

    public function obtenerRecetasPorMedico() {
        return $this->dashboardService->obtenerRecetasPorMedico();
    }

    public function obtenerActividadAuditoria($limite = 10) {
        return $this->dashboardService
            ->obtenerActividadAuditoria($limite);
    }
}
