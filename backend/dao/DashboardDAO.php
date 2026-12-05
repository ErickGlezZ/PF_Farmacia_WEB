<?php

namespace App\DAO;

use PDO;
use RuntimeException;
use App\Interfaces\DashboardRepositoryInterface;

class DashboardDAO implements DashboardRepositoryInterface {

    private $conexion;

    public function __construct(PDO $conexion) {
        $this->conexion = $conexion;
    }

    // =====================================
    // RESUMEN GENERAL
    // =====================================

    public function obtenerResumen() {

        $consulta = $this->conexion->query(
            "CALL sp_obtener_resumen_dashboard()"
        );

        $resultado = $consulta->fetch(PDO::FETCH_ASSOC);

        $consulta->closeCursor();

        return $resultado ?: [];
    }

    // =====================================
    // REPORTE DE RECETAS POR PERIODO
    // =====================================

    public function obtenerReporteRecetas(
        $fechaInicio,
        $fechaFin,
        $idMedico = null,
        $idPaciente = null
    ) {

        $consulta = $this->conexion->prepare(
            "CALL sp_reporte_recetas_periodo(
                :fecha_inicio,
                :fecha_fin,
                :id_medico,
                :id_paciente
            )"
        );

        $consulta->execute([
            ':fecha_inicio' => $fechaInicio,
            ':fecha_fin' => $fechaFin,
            ':id_medico' => $idMedico,
            ':id_paciente' => $idPaciente
        ]);

        $resultado = $consulta->fetchAll(PDO::FETCH_ASSOC);

        $consulta->closeCursor();

        return $resultado;
    }

    // =====================================
    // RECETAS DETALLADAS
    // =====================================

    public function listarRecetasDetalladas() {

        $sql = "SELECT *
                FROM vw_recetas_detalladas
                ORDER BY Fecha DESC, ID_Receta DESC";

        $consulta = $this->conexion->query($sql);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // =====================================
    // TOTAL DE RECETAS POR PACIENTE
    // =====================================

    public function obtenerTotalRecetasPaciente($idPaciente) {

        $consulta = $this->conexion->prepare(
            "SELECT fn_total_recetas_paciente(:id_paciente)"
        );

        $consulta->execute([
            ':id_paciente' => $idPaciente
        ]);

        return (int) $consulta->fetchColumn();
    }

    // =====================================
    // TOTAL DE RECETAS POR MÉDICO
    // =====================================

    public function obtenerTotalRecetasMedico($idMedico) {

        $consulta = $this->conexion->prepare(
            "SELECT fn_total_recetas_medico(:id_medico)"
        );

        $consulta->execute([
            ':id_medico' => $idMedico
        ]);

        return (int) $consulta->fetchColumn();
    }

    // =====================================
    // RECETAS POR MES
    // =====================================

    public function obtenerRecetasPorMes() {

        $sql = "SELECT
                    DATE_FORMAT(Fecha, '%Y-%m') AS periodo,
                    DATE_FORMAT(Fecha, '%b %Y') AS mes,
                    COUNT(*) AS total
                FROM recetas
                WHERE Fecha >= DATE_SUB(
                    DATE_FORMAT(CURDATE(), '%Y-%m-01'),
                    INTERVAL 5 MONTH
                )
                GROUP BY
                    YEAR(Fecha),
                    MONTH(Fecha),
                    DATE_FORMAT(Fecha, '%Y-%m'),
                    DATE_FORMAT(Fecha, '%b %Y')
                ORDER BY periodo ASC";

        $consulta = $this->conexion->query($sql);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // =====================================
    // RECETAS POR MÉDICO
    // =====================================

    public function obtenerRecetasPorMedico() {

        $sql = "SELECT
                    m.id_Medico,
                    m.Nombre,
                    m.Primer_Ap,
                    m.Segundo_Ape,
                    COUNT(r.ID_Receta) AS total_recetas
                FROM medicos m
                LEFT JOIN recetas r
                    ON m.id_Medico = r.id_Medico
                GROUP BY
                    m.id_Medico,
                    m.Nombre,
                    m.Primer_Ap,
                    m.Segundo_Ape
                ORDER BY total_recetas DESC, m.Nombre ASC";

        $consulta = $this->conexion->query($sql);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // =====================================
    // ACTIVIDAD DE AUDITORÍA
    // =====================================

    public function obtenerActividadAuditoria($limite = 10) {

        $limite = (int) $limite;

        if ($limite < 1 || $limite > 100) {
            $limite = 10;
        }

        $sql = "SELECT
                    id_auditoria,
                    id_operacion,
                    tabla_origen,
                    id_registro,
                    tipo_eliminacion,
                    nombre_usuario,
                    fecha_eliminacion,
                    estado,
                    fecha_restauracion,
                    usuario_restauracion
                FROM auditoria_eliminaciones
                ORDER BY fecha_eliminacion DESC, id_auditoria DESC
                LIMIT :limite";

        $consulta = $this->conexion->prepare($sql);

        $consulta->bindValue(':limite', $limite, PDO::PARAM_INT);

        $consulta->execute();

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }
}
