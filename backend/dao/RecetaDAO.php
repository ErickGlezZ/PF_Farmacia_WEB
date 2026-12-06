<?php

namespace App\DAO;

use PDO;
use App\Models\Receta;
use App\Interfaces\RecetaRepositoryInterface;
use App\Exceptions\ConcurrentModificationException;
use App\Support\ConcurrencyVersion;

class RecetaDAO implements RecetaRepositoryInterface {

    private $conexion;

    public function __construct(PDO $conexion) {
        $this->conexion = $conexion;
    }

    // Registrar receta
    public function guardar($receta) {

        try {
            $this->conexion->beginTransaction();

            $sql = "INSERT INTO recetas
                    (id_Medico, id_Paciente, Medicamento, Fecha,
                    Cantidad, Unidad, Indicaciones)
                    VALUES
                    (:medico, :paciente, :medicamento, :fecha,
                    :cantidad, :unidad, :indicaciones)";

            $consulta = $this->conexion->prepare($sql);
            $consulta->execute([
                ':medico' => $receta->getIdMedico(),
                ':paciente' => $receta->getIdPaciente(),
                ':medicamento' => $receta->getMedicamento(),
                ':fecha' => $receta->getFecha(),
                ':cantidad' => $receta->getCantidad(),
                ':unidad' => $receta->getUnidad(),
                ':indicaciones' => $receta->getIndicaciones()
            ]);

            $receta->setIdReceta($this->conexion->lastInsertId());
            $this->conexion->commit();

            return $receta;
        } catch (\Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    // Buscar receta por ID
    public function buscarPorId($id) {

        $sql = "SELECT * FROM recetas
                WHERE ID_Receta = :id";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([':id' => $id]);

        $fila = $consulta->fetch();

        if (!$fila) {
            return null;
        }

        return $this->crearObjetoReceta($fila);
    }

    // Listar recetas
    public function listar() {

        $sql = "SELECT * FROM recetas
                ORDER BY ID_Receta ASC";

        $consulta = $this->conexion->query($sql);
        $filas = $consulta->fetchAll();

        $recetas = [];

        foreach ($filas as $fila) {
            $recetas[] = $this->crearObjetoReceta($fila);
        }

        return $recetas;
    }

    // Actualizar receta
    public function actualizar($receta) {

        try {
            $this->conexion->beginTransaction();

            $consultaActual = $this->conexion->prepare(
                "SELECT * FROM recetas WHERE ID_Receta = :id FOR UPDATE"
            );
            $consultaActual->execute([':id' => $receta->getIdReceta()]);
            $filaActual = $consultaActual->fetch();

            if (!$filaActual) {
                $this->conexion->commit();
                return false;
            }

            if (
                !hash_equals(
                    $this->versionDeFila($filaActual),
                    $receta->getVersion()
                )
            ) {
                throw new ConcurrentModificationException(
                    "Otro usuario modificó esta receta. Se muestran los datos actuales; revisa los cambios antes de volver a guardar."
                );
            }

            $sql = "UPDATE recetas SET
                    id_Medico = :medico,
                    id_Paciente = :paciente,
                    Medicamento = :medicamento,
                    Fecha = :fecha,
                    Cantidad = :cantidad,
                    Unidad = :unidad,
                    Indicaciones = :indicaciones
                    WHERE ID_Receta = :id";

            $consulta = $this->conexion->prepare($sql);
            $consulta->execute([
                ':medico' => $receta->getIdMedico(),
                ':paciente' => $receta->getIdPaciente(),
                ':medicamento' => $receta->getMedicamento(),
                ':fecha' => $receta->getFecha(),
                ':cantidad' => $receta->getCantidad(),
                ':unidad' => $receta->getUnidad(),
                ':indicaciones' => $receta->getIndicaciones(),
                ':id' => $receta->getIdReceta()
            ]);

            $this->conexion->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        }
    }

    // Eliminar receta y registrar quién realizó la eliminación
    public function eliminar($id, $idUsuario, $nombreUsuario, $version) {

        $idOperacion = $this->generarUUID();

        try {

            $this->conexion->beginTransaction();

            $consultaActual = $this->conexion->prepare(
                "SELECT * FROM recetas WHERE ID_Receta = :id FOR UPDATE"
            );
            $consultaActual->execute([':id' => $id]);
            $filaActual = $consultaActual->fetch();

            if (!$filaActual) {
                $this->conexion->commit();
                return false;
            }

            if (!hash_equals($this->versionDeFila($filaActual), $version)) {
                throw new ConcurrentModificationException(
                    "Otro usuario modificó esta receta. Recarga el listado antes de eliminarla."
                );
            }

            // Identificar al usuario que realiza la eliminación
            $sqlVariables = "
                SET
                    @id_usuario_actual = :id_usuario,
                    @nombre_usuario_actual = :nombre_usuario,
                    @id_operacion = :id_operacion,
                    @tipo_eliminacion_receta = 'INDIVIDUAL'
            ";

            $consultaVariables = $this->conexion->prepare($sqlVariables);

            $consultaVariables->execute([
                ':id_usuario' => $idUsuario,
                ':nombre_usuario' => $nombreUsuario,
                ':id_operacion' => $idOperacion
            ]);

            // Eliminar receta
            $sql = "
                DELETE FROM recetas
                WHERE ID_Receta = :id
            ";

            $consulta = $this->conexion->prepare($sql);
            $consulta->execute([':id' => $id]);

            $eliminado = $consulta->rowCount() === 1;

            $this->conexion->commit();

            return $eliminado;

        } catch (\Throwable $e) {

            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;

        } finally {

            // Limpiar variables de sesión MySQL
            try {

                $this->conexion->exec("
                    SET
                        @id_usuario_actual = NULL,
                        @nombre_usuario_actual = NULL,
                        @id_operacion = NULL,
                        @tipo_eliminacion_receta = NULL
                ");

            } catch (\Throwable $errorLimpieza) {

                error_log(
                    'Error al limpiar variables de auditoría: ' .
                    $errorLimpieza->getMessage()
                );
            }
        }
    }

    private function generarUUID() {

        $datos = random_bytes(16);

        $datos[6] = chr((ord($datos[6]) & 0x0f) | 0x40);
        $datos[8] = chr((ord($datos[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($datos), 4));
    }

    // Buscar recetas por filtros
    public function buscarPorFiltros($filtros) {

        $sql = "SELECT * FROM recetas WHERE 1 = 1";
        $parametros = [];

        if (!empty($filtros['ID_Receta'])) {
            $sql .= " AND ID_Receta = :id";
            $parametros[':id'] = $filtros['ID_Receta'];
        }

        if (!empty($filtros['id_Medico'])) {
            $sql .= " AND id_Medico = :medico";
            $parametros[':medico'] = $filtros['id_Medico'];
        }

        if (!empty($filtros['id_Paciente'])) {
            $sql .= " AND id_Paciente = :paciente";
            $parametros[':paciente'] = $filtros['id_Paciente'];
        }

        if (!empty($filtros['Medicamento'])) {
            $sql .= " AND Medicamento LIKE :medicamento";
            $parametros[':medicamento'] = '%' . $filtros['Medicamento'] . '%';
        }

        if (!empty($filtros['Fecha'])) {
            $sql .= " AND Fecha = :fecha";
            $parametros[':fecha'] = $filtros['Fecha'];
        }

        $sql .= " ORDER BY ID_Receta ASC";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($parametros);

        $filas = $consulta->fetchAll();
        $recetas = [];

        foreach ($filas as $fila) {
            $recetas[] = $this->crearObjetoReceta($fila);
        }

        return $recetas;
    }

    // Contar recetas relacionadas con un paciente
    public function contarPorPaciente($idPaciente) {

        $sql = "SELECT COUNT(*) 
                FROM recetas
                WHERE id_Paciente = :idPaciente";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':idPaciente' => $idPaciente
        ]);

        return (int) $consulta->fetchColumn();
    }

    // Convertir registro de la BD en objeto Receta
    private function crearObjetoReceta($fila) {

        return new Receta(
            $fila['id_Medico'],
            $fila['id_Paciente'],
            $fila['Medicamento'],
            $fila['Fecha'],
            $fila['Cantidad'],
            $fila['Unidad'],
            $fila['Indicaciones'],
            $fila['ID_Receta'],
            $this->versionDeFila($fila)
        );
    }

    private function versionDeFila($fila) {
        return ConcurrencyVersion::fromRow($fila, [
            'ID_Receta',
            'id_Medico',
            'id_Paciente',
            'Medicamento',
            'Fecha',
            'Cantidad',
            'Unidad',
            'Indicaciones'
        ]);
    }
}
