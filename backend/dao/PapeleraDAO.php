<?php

namespace App\DAO;

use PDO;
use RuntimeException;
use App\Interfaces\PapeleraRepositoryInterface;

class PapeleraDAO implements PapeleraRepositoryInterface {

    private $conexion;

    public function __construct(PDO $conexion) {
        $this->conexion = $conexion;
    }

    // Listar registros eliminados
    public function listarEliminados($filtros = []) {

        $sql = "SELECT *
                FROM auditoria_eliminaciones
                WHERE estado = 'Eliminado'";

        $parametros = [];

        if (!empty($filtros['tabla_origen'])) {

            $tablasPermitidas = [
                'medicos',
                'pacientes',
                'recetas'
            ];

            if (!in_array($filtros['tabla_origen'], $tablasPermitidas, true)) {
                throw new RuntimeException('Tipo de registro no válido.');
            }

            $sql .= " AND tabla_origen = :tabla";
            $parametros[':tabla'] = $filtros['tabla_origen'];
        }

        $sql .= " ORDER BY fecha_eliminacion DESC, id_auditoria DESC";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($parametros);

        return $consulta->fetchAll();
    }

    // Buscar registro de auditoría
    public function buscarPorId($idAuditoria) {

        $sql = "SELECT *
                FROM auditoria_eliminaciones
                WHERE id_auditoria = :id";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id' => $idAuditoria
        ]);

        return $consulta->fetch() ?: null;
    }

    // Restaurar registro individual o agrupado
    public function restaurar($idAuditoria, $idUsuario, $nombreUsuario) {

        if ($this->conexion->inTransaction()) {
            throw new RuntimeException(
                'Ya existe una transacción activa en esta conexión.'
            );
        }

        try {

            $this->conexion->beginTransaction();

            // Obtener y bloquear el registro de auditoría
            $consulta = $this->conexion->prepare(
                "SELECT *
                 FROM auditoria_eliminaciones
                 WHERE id_auditoria = :id
                 FOR UPDATE"
            );

            $consulta->execute([
                ':id' => $idAuditoria
            ]);

            $registro = $consulta->fetch();

            if (!$registro || $registro['estado'] !== 'Eliminado') {
                throw new RuntimeException(
                    'El registro no existe o ya fue restaurado.'
                );
            }

            $registrosRestaurar = [];

            /*
             * Si se selecciona un paciente o una de sus recetas
             * eliminadas por paciente, se restaura toda la operación.
             */
            if (
                $registro['tabla_origen'] === 'pacientes' ||
                (
                    $registro['tabla_origen'] === 'recetas' &&
                    $registro['tipo_eliminacion'] === 'POR_PACIENTE'
                )
            ) {

                $consultaGrupo = $this->conexion->prepare(
                    "SELECT *
                     FROM auditoria_eliminaciones
                     WHERE id_operacion = :operacion
                       AND estado = 'Eliminado'
                       AND (
                           tabla_origen = 'pacientes'
                           OR (
                               tabla_origen = 'recetas'
                               AND tipo_eliminacion = 'POR_PACIENTE'
                           )
                       )
                     ORDER BY
                       CASE
                           WHEN tabla_origen = 'pacientes' THEN 0
                           ELSE 1
                       END,
                       id_auditoria ASC
                     FOR UPDATE"
                );

                $consultaGrupo->execute([
                    ':operacion' => $registro['id_operacion']
                ]);

                $registrosRestaurar = $consultaGrupo->fetchAll();

                $tienePaciente = false;

                foreach ($registrosRestaurar as $item) {
                    if ($item['tabla_origen'] === 'pacientes') {
                        $tienePaciente = true;
                    }
                }

                if (!$tienePaciente) {
                    throw new RuntimeException(
                        'No se encontró el registro principal del paciente.'
                    );
                }

            } else {

                $registrosRestaurar[] = $registro;
            }

            // Restaurar primero los registros principales
            foreach ($registrosRestaurar as $item) {

                if ($item['tabla_origen'] === 'medicos') {
                    $this->restaurarMedico($item);
                }

                if ($item['tabla_origen'] === 'pacientes') {
                    $this->restaurarPaciente($item);
                }

                if ($item['tabla_origen'] === 'recetas') {
                    $this->restaurarReceta($item);
                }
            }

            // Actualizar auditoría sin eliminar su historial
            $ids = array_column($registrosRestaurar, 'id_auditoria');

            $marcadores = implode(
                ',',
                array_fill(0, count($ids), '?')
            );

            $sqlActualizar = "
                UPDATE auditoria_eliminaciones
                SET
                    estado = 'Restaurado',
                    fecha_restauracion = NOW(),
                    id_usuario_restauracion = ?,
                    usuario_restauracion = ?
                WHERE id_auditoria IN ($marcadores)
                  AND estado = 'Eliminado'
            ";

            $parametros = array_merge(
                [$idUsuario, $nombreUsuario],
                $ids
            );

            $actualizar = $this->conexion->prepare($sqlActualizar);
            $actualizar->execute($parametros);

            if ($actualizar->rowCount() !== count($ids)) {
                throw new RuntimeException(
                    'No fue posible actualizar todos los registros de auditoría.'
                );
            }

            $this->conexion->commit();

            return [
                'exito' => true,
                'cantidad' => count($ids)
            ];

        } catch (\Throwable $e) {

            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;
        }
    }

    // Restaurar médico
    private function restaurarMedico($registro) {

        $datos = $this->decodificarDatos($registro);

        $this->verificarIdDisponible(
            'medicos',
            'id_Medico',
            $datos['id_Medico']
        );

        $this->verificarSSNDisponible('medicos', $datos['SSN']);

        $sql = "INSERT INTO medicos (
                    id_Medico,
                    SSN,
                    Nombre,
                    Primer_Ap,
                    Segundo_Ape,
                    Especialidad,
                    `Años_Experiencia`
                ) VALUES (
                    :id,
                    :ssn,
                    :nombre,
                    :primer_ap,
                    :segundo_ape,
                    :especialidad,
                    :experiencia
                )";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id' => $datos['id_Medico'],
            ':ssn' => $datos['SSN'],
            ':nombre' => $datos['Nombre'],
            ':primer_ap' => $datos['Primer_Ap'],
            ':segundo_ape' => $datos['Segundo_Ape'],
            ':especialidad' => $datos['Especialidad'],
            ':experiencia' => $datos['Años_Experiencia']
        ]);
    }

    // Restaurar paciente
    private function restaurarPaciente($registro) {

        $datos = $this->decodificarDatos($registro);

        $this->verificarIdDisponible(
            'pacientes',
            'id_Paciente',
            $datos['id_Paciente']
        );

        $this->verificarSSNDisponible($datos['SSN']);

        /*
         * El médico de cabecera puede haber sido eliminado
         * después de eliminar al paciente.
         *
         * Si ya no existe, se restaura el paciente sin médico.
         */
        $medico = $datos['id_Medico_Cabecera'];

        if ($medico !== null) {

            $consulta = $this->conexion->prepare(
                "SELECT COUNT(*)
                 FROM medicos
                 WHERE id_Medico = :id"
            );

            $consulta->execute([
                ':id' => $medico
            ]);

            if ((int) $consulta->fetchColumn() === 0) {
                $medico = null;
            }
        }

        $sql = "INSERT INTO pacientes (
                    id_Paciente,
                    SSN,
                    Nombre,
                    Primer_Ape,
                    Segundo_Ape,
                    Edad,
                    id_Medico_Cabecera,
                    Calle,
                    Numero,
                    Colonia,
                    Codigo_Postal
                ) VALUES (
                    :id,
                    :ssn,
                    :nombre,
                    :primer_ape,
                    :segundo_ape,
                    :edad,
                    :medico,
                    :calle,
                    :numero,
                    :colonia,
                    :codigo_postal
                )";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id' => $datos['id_Paciente'],
            ':ssn' => $datos['SSN'],
            ':nombre' => $datos['Nombre'],
            ':primer_ape' => $datos['Primer_Ape'],
            ':segundo_ape' => $datos['Segundo_Ape'],
            ':edad' => $datos['Edad'],
            ':medico' => $medico,
            ':calle' => $datos['Calle'],
            ':numero' => $datos['Numero'],
            ':colonia' => $datos['Colonia'],
            ':codigo_postal' => $datos['Codigo_Postal']
        ]);
    }

    // Restaurar receta
    private function restaurarReceta($registro) {

        $datos = $this->decodificarDatos($registro);

        $this->verificarIdDisponible(
            'recetas',
            'ID_Receta',
            $datos['ID_Receta']
        );

        // Verificar que el médico exista
        $medico = $this->conexion->prepare(
            "SELECT COUNT(*) FROM medicos WHERE id_Medico = :id"
        );

        $medico->execute([
            ':id' => $datos['id_Medico']
        ]);

        if ((int) $medico->fetchColumn() === 0) {
            throw new RuntimeException(
                'No se puede restaurar la receta porque su médico no existe.'
            );
        }

        // Verificar que el paciente exista
        $paciente = $this->conexion->prepare(
            "SELECT COUNT(*) FROM pacientes WHERE id_Paciente = :id"
        );

        $paciente->execute([
            ':id' => $datos['id_Paciente']
        ]);

        if ((int) $paciente->fetchColumn() === 0) {
            throw new RuntimeException(
                'No se puede restaurar la receta porque su paciente no existe.'
            );
        }

        $sql = "INSERT INTO recetas (
                    ID_Receta,
                    id_Medico,
                    id_Paciente,
                    Medicamento,
                    Fecha,
                    Cantidad,
                    Unidad,
                    Indicaciones
                ) VALUES (
                    :id,
                    :medico,
                    :paciente,
                    :medicamento,
                    :fecha,
                    :cantidad,
                    :unidad,
                    :indicaciones
                )";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id' => $datos['ID_Receta'],
            ':medico' => $datos['id_Medico'],
            ':paciente' => $datos['id_Paciente'],
            ':medicamento' => $datos['Medicamento'],
            ':fecha' => $datos['Fecha'],
            ':cantidad' => $datos['Cantidad'],
            ':unidad' => $datos['Unidad'],
            ':indicaciones' => $datos['Indicaciones']
        ]);
    }

    // Decodificar JSON
    private function decodificarDatos($registro) {

        $datos = json_decode(
            $registro['datos_eliminados'],
            true
        );

        if (!is_array($datos) || json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException(
                'Los datos guardados en auditoría no son válidos.'
            );
        }

        return $datos;
    }

    // Verificar que un ID no esté ocupado
    private function verificarIdDisponible($tabla, $campo, $id) {

        $tablas = [
            'medicos' => 'id_Medico',
            'pacientes' => 'id_Paciente',
            'recetas' => 'ID_Receta'
        ];

        if (!isset($tablas[$tabla]) || $tablas[$tabla] !== $campo) {
            throw new RuntimeException('Identificador no válido.');
        }

        $sql = "SELECT COUNT(*) FROM $tabla WHERE $campo = :id";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([':id' => $id]);

        if ((int) $consulta->fetchColumn() > 0) {
            throw new RuntimeException(
                "No se puede restaurar: el ID $id ya está ocupado en $tabla."
            );
        }
    }

    // Verificar que un SSN no esté ocupado
    private function verificarSSNDisponible($ssn) {

        $consulta = $this->conexion->prepare(
            "SELECT COUNT(*) FROM (
                SELECT SSN FROM medicos WHERE SSN = :ssn_medico
                UNION ALL
                SELECT SSN FROM pacientes WHERE SSN = :ssn_paciente
            ) AS registros"
        );

        $consulta->execute([
            ':ssn_medico' => $ssn,
            ':ssn_paciente' => $ssn
        ]);

        if ((int) $consulta->fetchColumn() > 0) {
            throw new RuntimeException(
                'No se puede restaurar: el SSN ya está registrado.'
            );
        }
    }
}
