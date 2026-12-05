<?php

namespace App\Interfaces;

interface DashboardRepositoryInterface {

    public function obtenerResumen();

    public function obtenerReporteRecetas(
        $fechaInicio,
        $fechaFin,
        $idMedico = null,
        $idPaciente = null
    );

    public function listarRecetasDetalladas();

    public function obtenerTotalRecetasPaciente($idPaciente);

    public function obtenerTotalRecetasMedico($idMedico);

    public function obtenerRecetasPorMes();

    public function obtenerRecetasPorMedico();

    public function obtenerActividadAuditoria($limite = 10);
}
