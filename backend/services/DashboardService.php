<?php

namespace App\Services;

use App\Interfaces\DashboardRepositoryInterface;
use InvalidArgumentException;

class DashboardService {

    private $dashboardRepository;

    public function __construct(
        DashboardRepositoryInterface $dashboardRepository
    ) {
        $this->dashboardRepository = $dashboardRepository;
    }

    // =====================================
    // RESUMEN GENERAL
    // =====================================

    public function obtenerResumen() {
        return $this->dashboardRepository->obtenerResumen();
    }

    // =====================================
    // REPORTE POR PERIODO
    // =====================================

    public function obtenerReporteRecetas(
        $fechaInicio,
        $fechaFin,
        $idMedico = null,
        $idPaciente = null
    ) {

        $inicio = \DateTime::createFromFormat('!Y-m-d', $fechaInicio);
        $fin = \DateTime::createFromFormat('!Y-m-d', $fechaFin);

        if (
            !$inicio ||
            !$fin ||
            $inicio->format('Y-m-d') !== $fechaInicio ||
            $fin->format('Y-m-d') !== $fechaFin
        ) {
            throw new InvalidArgumentException(
                'Las fechas del reporte no tienen un formato válido.'
            );
        }

        if ($fechaInicio > $fechaFin) {
            throw new InvalidArgumentException(
                'La fecha inicial no puede ser posterior a la fecha final.'
            );
        }

        if ($idMedico !== null) {
            $idMedico = filter_var(
                $idMedico,
                FILTER_VALIDATE_INT
            );

            if ($idMedico === false || $idMedico <= 0) {
                throw new InvalidArgumentException(
                    'El médico seleccionado no es válido.'
                );
            }
        }

        if ($idPaciente !== null) {
            $idPaciente = filter_var(
                $idPaciente,
                FILTER_VALIDATE_INT
            );

            if ($idPaciente === false || $idPaciente <= 0) {
                throw new InvalidArgumentException(
                    'El paciente seleccionado no es válido.'
                );
            }
        }

        return $this->dashboardRepository->obtenerReporteRecetas(
            $fechaInicio,
            $fechaFin,
            $idMedico,
            $idPaciente
        );
    }

    // =====================================
    // RECETAS DETALLADAS
    // =====================================

    public function listarRecetasDetalladas() {
        return $this->dashboardRepository->listarRecetasDetalladas();
    }

    // =====================================
    // FUNCIONES DE MYSQL
    // =====================================

    public function obtenerTotalRecetasPaciente($idPaciente) {

        $this->validarIdentificador($idPaciente);

        return $this->dashboardRepository
            ->obtenerTotalRecetasPaciente((int) $idPaciente);
    }

    public function obtenerTotalRecetasMedico($idMedico) {

        $this->validarIdentificador($idMedico);

        return $this->dashboardRepository
            ->obtenerTotalRecetasMedico((int) $idMedico);
    }

    // =====================================
    // DATOS PARA GRÁFICAS
    // =====================================

    public function obtenerRecetasPorMes() {
        return $this->dashboardRepository->obtenerRecetasPorMes();
    }

    public function obtenerRecetasPorMedico() {
        return $this->dashboardRepository->obtenerRecetasPorMedico();
    }

    // =====================================
    // ACTIVIDAD DE AUDITORÍA
    // =====================================

    public function obtenerActividadAuditoria($limite = 10) {

        $limite = filter_var(
            $limite,
            FILTER_VALIDATE_INT
        );

        if ($limite === false || $limite < 1 || $limite > 100) {
            $limite = 10;
        }

        return $this->dashboardRepository
            ->obtenerActividadAuditoria($limite);
    }

    // =====================================
    // VALIDACIÓN DE IDENTIFICADORES
    // =====================================

    private function validarIdentificador($id) {

        if (
            filter_var($id, FILTER_VALIDATE_INT) === false ||
            (int) $id <= 0
        ) {
            throw new InvalidArgumentException(
                'El identificador proporcionado no es válido.'
            );
        }
    }
}
