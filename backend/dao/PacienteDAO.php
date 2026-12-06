<?php

namespace App\DAO;

use PDO;
use App\Models\Paciente;
use App\Interfaces\PacienteRepositoryInterface;
use App\Exceptions\ConcurrentModificationException;
use App\Support\ConcurrencyVersion;
use App\Support\MySqlAdvisoryLock;

class PacienteDAO implements PacienteRepositoryInterface {

    private $conexion;

    public function __construct(PDO $conexion) {
        $this->conexion = $conexion;
    }

    // Registrar paciente
    public function guardar($paciente) {

        $nombreBloqueo = MySqlAdvisoryLock::acquire(
            $this->conexion,
            'pat',
            $paciente->getSSN()
        );

        try {
            $this->conexion->beginTransaction();

            $consultaExistente = $this->conexion->prepare(
                "SELECT id_Paciente FROM pacientes WHERE SSN = :ssn LIMIT 1 FOR UPDATE"
            );
            $consultaExistente->execute([':ssn' => $paciente->getSSN()]);

            if ($consultaExistente->fetchColumn() !== false) {
                throw new \DomainException(
                    "Ya existe un paciente registrado con ese SSN."
                );
            }

            $sql = "INSERT INTO pacientes
                    (SSN, Nombre, Primer_Ape, Segundo_Ape, Edad,
                    id_Medico_Cabecera, Calle, Numero, Colonia, Codigo_Postal)
                    VALUES
                    (:ssn, :nombre, :primer_ap, :segundo_ape, :edad,
                    :medico, :calle, :numero, :colonia, :codigo_postal)";

            $consulta = $this->conexion->prepare($sql);
            $consulta->execute([
                ':ssn' => $paciente->getSSN(),
                ':nombre' => $paciente->getNombre(),
                ':primer_ap' => $paciente->getPrimerApe(),
                ':segundo_ape' => $paciente->getSegundoApe(),
                ':edad' => $paciente->getEdad(),
                ':medico' => $paciente->getIdMedicoCabecera(),
                ':calle' => $paciente->getCalle(),
                ':numero' => $paciente->getNumero(),
                ':colonia' => $paciente->getColonia(),
                ':codigo_postal' => $paciente->getCodigoPostal()
            ]);

            $paciente->setIdPaciente($this->conexion->lastInsertId());
            $this->conexion->commit();

            return $paciente;
        } catch (\Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw $e;
        } finally {
            MySqlAdvisoryLock::release($this->conexion, $nombreBloqueo);
        }
    }

    // Buscar paciente por ID
    public function buscarPorId($id) {

        $sql = "SELECT * FROM pacientes
                WHERE id_Paciente = :id";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([':id' => $id]);

        $fila = $consulta->fetch();

        if (!$fila) {
            return null;
        }

        return $this->crearObjetoPaciente($fila);
    }

    // Listar pacientes
    public function listar() {

        $sql = "SELECT * FROM pacientes
                ORDER BY id_Paciente ASC";

        $consulta = $this->conexion->query($sql);
        $filas = $consulta->fetchAll();

        $pacientes = [];

        foreach ($filas as $fila) {
            $pacientes[] = $this->crearObjetoPaciente($fila);
        }

        return $pacientes;
    }

    // Actualizar paciente
    public function actualizar($paciente) {

        try {
            $this->conexion->beginTransaction();

            $consultaActual = $this->conexion->prepare(
                "SELECT * FROM pacientes WHERE id_Paciente = :id FOR UPDATE"
            );
            $consultaActual->execute([':id' => $paciente->getIdPaciente()]);
            $filaActual = $consultaActual->fetch();

            if (!$filaActual) {
                $this->conexion->commit();
                return false;
            }

            if (
                !hash_equals(
                    $this->versionDeFila($filaActual),
                    $paciente->getVersion()
                )
            ) {
                throw new ConcurrentModificationException(
                    "Otro usuario modificó este paciente. Se muestran los datos actuales; revisa los cambios antes de volver a guardar."
                );
            }

            $sql = "UPDATE pacientes SET
                    Nombre = :nombre,
                    Primer_Ape = :primer_ap,
                    Segundo_Ape = :segundo_ape,
                    Edad = :edad,
                    id_Medico_Cabecera = :medico,
                    Calle = :calle,
                    Numero = :numero,
                    Colonia = :colonia,
                    Codigo_Postal = :codigo_postal
                    WHERE id_Paciente = :id";

            $consulta = $this->conexion->prepare($sql);
            $consulta->execute([
                ':nombre' => $paciente->getNombre(),
                ':primer_ap' => $paciente->getPrimerApe(),
                ':segundo_ape' => $paciente->getSegundoApe(),
                ':edad' => $paciente->getEdad(),
                ':medico' => $paciente->getIdMedicoCabecera(),
                ':calle' => $paciente->getCalle(),
                ':numero' => $paciente->getNumero(),
                ':colonia' => $paciente->getColonia(),
                ':codigo_postal' => $paciente->getCodigoPostal(),
                ':id' => $paciente->getIdPaciente()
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

    // Eliminar paciente y registrar auditoría de sus recetas
    public function eliminar($id, $idUsuario, $nombreUsuario, $version) {

        $operacion = $this->generarUUID();
        $consultaSSN = $this->conexion->prepare(
            "SELECT SSN FROM pacientes WHERE id_Paciente = :id"
        );
        $consultaSSN->execute([':id' => $id]);
        $ssn = $consultaSSN->fetchColumn();

        if ($ssn === false) {
            return false;
        }

        $nombreBloqueo = MySqlAdvisoryLock::acquire(
            $this->conexion,
            'pat',
            $ssn
        );

        try {

            // Iniciar transacción
            $this->conexion->beginTransaction();

            $consultaActual = $this->conexion->prepare(
                "SELECT * FROM pacientes WHERE id_Paciente = :id FOR UPDATE"
            );
            $consultaActual->execute([':id' => $id]);
            $filaActual = $consultaActual->fetch();

            if (!$filaActual) {
                $this->conexion->commit();
                return false;
            }

            if (!hash_equals($this->versionDeFila($filaActual), $version)) {
                throw new ConcurrentModificationException(
                    "Otro usuario modificó este paciente. Recarga el listado antes de eliminarlo."
                );
            }

            // Configurar variables de sesión de MySQL para los triggers
            $sqlVariables = "
                SET
                    @id_usuario_actual = :id_usuario,
                    @nombre_usuario_actual = :nombre_usuario,
                    @id_operacion = :id_operacion,
                    @tipo_eliminacion_receta = 'POR_PACIENTE'
            ";

            $consultaVariables = $this->conexion->prepare($sqlVariables);

            $consultaVariables->execute([
                ':id_usuario' => $idUsuario,
                ':nombre_usuario' => $nombreUsuario,
                ':id_operacion' => $operacion
            ]);

            // Eliminar primero las recetas explícitamente.
            // Esto permite que se ejecute el trigger de recetas.
            $sqlRecetas = "
                DELETE FROM recetas
                WHERE id_Paciente = :id
            ";

            $consultaRecetas = $this->conexion->prepare($sqlRecetas);
            $consultaRecetas->execute([':id' => $id]);

            // Eliminar al paciente.
            // El trigger del paciente utilizará el mismo id_operacion.
            $sqlPaciente = "
                DELETE FROM pacientes
                WHERE id_Paciente = :id
            ";

            $consultaPaciente = $this->conexion->prepare($sqlPaciente);
            $consultaPaciente->execute([':id' => $id]);

            // Verificar que realmente se haya eliminado el paciente
            if ($consultaPaciente->rowCount() !== 1) {

                $this->conexion->rollBack();

                return false;
            }

            // Confirmar la operación completa
            $this->conexion->commit();

            return true;

        } catch (\Throwable $e) {

            // Deshacer todos los cambios si ocurrió un error
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;

        } finally {

            // Limpiar las variables de sesión de MySQL.
            // Es importante porque pueden permanecer en la conexión.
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

            MySqlAdvisoryLock::release($this->conexion, $nombreBloqueo);
        }
    }

    // Generar UUID para agrupar la operación de eliminación
    private function generarUUID() {

        $datos = random_bytes(16);

        // Establecer versión 4
        $datos[6] = chr((ord($datos[6]) & 0x0f) | 0x40);

        // Establecer variante RFC 4122
        $datos[8] = chr((ord($datos[8]) & 0x3f) | 0x80);

        return sprintf(
            '%s-%s-%s-%s-%s',
            bin2hex(substr($datos, 0, 4)),
            bin2hex(substr($datos, 4, 2)),
            bin2hex(substr($datos, 6, 2)),
            bin2hex(substr($datos, 8, 2)),
            bin2hex(substr($datos, 10, 6))
        );
    }

    // Buscar pacientes por filtros
    public function buscarPorFiltros($filtros) {

        $sql = "SELECT * FROM pacientes WHERE 1 = 1";
        $parametros = [];

        if (!empty($filtros['SSN'])) {
            $sql .= " AND SSN LIKE :ssn";
            $parametros[':ssn'] = '%' . $filtros['SSN'] . '%';
        }

        if (!empty($filtros['Nombre'])) {
            $sql .= " AND Nombre LIKE :nombre";
            $parametros[':nombre'] = '%' . $filtros['Nombre'] . '%';
        }

        if (!empty($filtros['Primer_Ape'])) {
            $sql .= " AND Primer_Ape LIKE :primer_ap";
            $parametros[':primer_ap'] = '%' . $filtros['Primer_Ape'] . '%';
        }

        if (!empty($filtros['Segundo_Ape'])) {
            $sql .= " AND Segundo_Ape LIKE :segundo_ap";
            $parametros[':segundo_ap'] = '%' . $filtros['Segundo_Ape'] . '%';
        }

        if (!empty($filtros['Codigo_Postal'])) {
            $sql .= " AND Codigo_Postal LIKE :codigo_postal";
            $parametros[':codigo_postal'] = '%' . $filtros['Codigo_Postal'] . '%';
        }

        if (!empty($filtros['id_Medico_Cabecera'])) {
            $sql .= " AND id_Medico_Cabecera = :medico";
            $parametros[':medico'] = $filtros['id_Medico_Cabecera'];
        }

        $sql .= " ORDER BY id_Paciente ASC";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($parametros);

        $filas = $consulta->fetchAll();
        $pacientes = [];

        foreach ($filas as $fila) {
            $pacientes[] = $this->crearObjetoPaciente($fila);
        }

        return $pacientes;
    }


    // Buscar pacientes por nombre o apellidos
    public function buscarPorNombre($termino) {

        $sql = "SELECT *
                FROM pacientes
                WHERE Nombre LIKE :nombre
                   OR Primer_Ape LIKE :primer_ap
                   OR Segundo_Ape LIKE :segundo_ape
                ORDER BY Nombre ASC
                LIMIT 10";

        $busqueda = '%' . $termino . '%';

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':nombre' => $busqueda,
            ':primer_ap' => $busqueda,
            ':segundo_ape' => $busqueda
        ]);

        $filas = $consulta->fetchAll();

        $pacientes = [];

        foreach ($filas as $fila) {
            $pacientes[] = $this->crearObjetoPaciente($fila);
        }

        return $pacientes;
    }


    // Convertir registro de la BD en objeto Paciente
    private function crearObjetoPaciente($fila) {

        return new Paciente(
            $fila['SSN'],
            $fila['Nombre'],
            $fila['Primer_Ape'],
            $fila['Segundo_Ape'],
            $fila['Edad'],
            $fila['id_Medico_Cabecera'],
            $fila['Calle'],
            $fila['Numero'],
            $fila['Colonia'],
            $fila['Codigo_Postal'],
            $fila['id_Paciente'],
            $this->versionDeFila($fila)
        );
    }

    private function versionDeFila($fila) {
        return ConcurrencyVersion::fromRow($fila, [
            'id_Paciente',
            'SSN',
            'Nombre',
            'Primer_Ape',
            'Segundo_Ape',
            'Edad',
            'id_Medico_Cabecera',
            'Calle',
            'Numero',
            'Colonia',
            'Codigo_Postal'
        ]);
    }
}
