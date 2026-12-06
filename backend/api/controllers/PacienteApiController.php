<?php

namespace App\Api\controllers;

use App\facade\FarmaciaFacade;
use App\Models\Paciente;
use App\Exceptions\ConcurrentModificationException;

class PacienteApiController
{
    private $farmacia;

    public function __construct()
    {
        $this->farmacia = new FarmaciaFacade();
    }

    /**
     * Procesar las solicitudes HTTP de pacientes.
     */
    public function procesar(
        string $metodo,
        ?int $id,
        array $datos,
        array $usuario
    ): array {

        try {

            switch ($metodo) {

                case 'GET':

                    if ($id !== null) {
                        return $this->consultar($id);
                    }

                    return $this->listar();

                case 'POST':

                    if ($id !== null) {
                        return $this->respuesta(
                            400,
                            false,
                            'No debes proporcionar un ID al registrar un paciente.'
                        );
                    }

                    return $this->registrar($datos);

                case 'PUT':

                    if ($id === null) {
                        return $this->respuesta(
                            400,
                            false,
                            'Debes proporcionar el ID del paciente que deseas actualizar.'
                        );
                    }

                    return $this->actualizar($id, $datos);

                case 'DELETE':

                    if ($id === null) {
                        return $this->respuesta(
                            400,
                            false,
                            'Debes proporcionar el ID del paciente que deseas eliminar.'
                        );
                    }

                    if (($usuario['rol'] ?? '') !== 'Administrador') {
                        return $this->respuesta(
                            403,
                            false,
                            'No tienes permisos para eliminar pacientes.'
                        );
                    }

                    return $this->eliminar($id, $datos, $usuario);

                default:

                    return $this->respuesta(
                        405,
                        false,
                        'Método HTTP no permitido.'
                    );
            }

        } catch (ConcurrentModificationException $e) {

            return $this->respuesta(
                409,
                false,
                $e->getMessage()
            );

        } catch (\DomainException $e) {

            return $this->respuesta(
                409,
                false,
                $e->getMessage()
            );

        } catch (\InvalidArgumentException $e) {

            return $this->respuesta(
                400,
                false,
                $e->getMessage()
            );

        } catch (\Throwable $e) {

            error_log(
                'Error en PacienteApiController: ' . $e->getMessage()
            );

            return $this->respuesta(
                500,
                false,
                'Ocurrió un error interno al procesar la solicitud.'
            );
        }
    }

    /**
     * Listar todos los pacientes.
     */
    private function listar(): array
    {
        $pacientes = $this->farmacia->listarPacientes();

        $datos = [];

        foreach ($pacientes as $paciente) {
            $datos[] = $this->convertirPaciente($paciente);
        }

        return $this->respuesta(
            200,
            true,
            'Pacientes consultados correctamente.',
            $datos
        );
    }

    /**
     * Consultar un paciente por ID.
     */
    private function consultar(int $id): array
    {
        $paciente = $this->farmacia->consultarPaciente($id);

        if ($paciente === null) {
            return $this->respuesta(
                404,
                false,
                'El paciente solicitado no existe.'
            );
        }

        return $this->respuesta(
            200,
            true,
            'Paciente consultado correctamente.',
            $this->convertirPaciente($paciente)
        );
    }

    /**
     * Registrar un paciente.
     */
    
private function registrar(array $datos): array
{
    $camposObligatorios = [
        'SSN',
        'Nombre',
        'Primer_Ape',
        'Segundo_Ape',
        'Edad',
        'Calle',
        'Numero',
        'Colonia',
        'Codigo_Postal'
    ];

    foreach ($camposObligatorios as $campo) {

        if (!array_key_exists($campo, $datos)) {
            return $this->respuesta(
                400,
                false,
                "El campo {$campo} es obligatorio."
            );
        }
    }

    if (!array_key_exists('id_Medico_Cabecera', $datos)) {
        $datos['id_Medico_Cabecera'] = null;
    }

    // Registrar paciente.
    $pacienteRegistrado = $this->farmacia->registrarPaciente($datos);

    // Recuperar nuevamente el registro desde la base de datos.
    // Así obtenemos su versión de concurrencia.
    $paciente = $this->farmacia->consultarPaciente(
        $pacienteRegistrado->getIdPaciente()
    );

    if ($paciente === null) {
        throw new \RuntimeException(
            'El paciente fue registrado, pero no se pudo recuperar.'
        );
    }

    return $this->respuesta(
        201,
        true,
        'Paciente registrado correctamente.',
        $this->convertirPaciente($paciente)
    );
}


    /**
     * Actualizar un paciente.
     *
     * El SSN es inmutable y se obtiene del registro existente.
     */
    private function actualizar(int $id, array $datos): array
    {
        $camposObligatorios = [
            'Nombre',
            'Primer_Ape',
            'Segundo_Ape',
            'Edad',
            'Calle',
            'Numero',
            'Colonia',
            'Codigo_Postal',
            'version'
        ];

        foreach ($camposObligatorios as $campo) {

            if (!array_key_exists($campo, $datos)) {
                return $this->respuesta(
                    400,
                    false,
                    "El campo {$campo} es obligatorio."
                );
            }
        }

        if (
            isset($datos['id_Paciente']) &&
            (string)$datos['id_Paciente'] !== (string)$id
        ) {
            return $this->respuesta(
                400,
                false,
                'El ID del paciente no coincide con el de la ruta.'
            );
        }

        // Consultar el registro actual para conservar su SSN.
        $pacienteActual = $this->farmacia->consultarPaciente($id);

        if ($pacienteActual === null) {
            return $this->respuesta(
                404,
                false,
                'El paciente que deseas actualizar no existe.'
            );
        }

        // El SSN nunca se toma del cuerpo de la petición.
        $datosPaciente = [
            'SSN' => $pacienteActual->getSSN(),
            'Nombre' => $datos['Nombre'],
            'Primer_Ape' => $datos['Primer_Ape'],
            'Segundo_Ape' => $datos['Segundo_Ape'],
            'Edad' => $datos['Edad'],
            'id_Medico_Cabecera' => $datos['id_Medico_Cabecera'] ?? null,
            'Calle' => $datos['Calle'],
            'Numero' => $datos['Numero'],
            'Colonia' => $datos['Colonia'],
            'Codigo_Postal' => $datos['Codigo_Postal'],
            'id_Paciente' => $id,
            'version' => $datos['version']
        ];

        $resultado = $this->farmacia->actualizarPaciente($datosPaciente);

        if (!$resultado) {
            return $this->respuesta(
                404,
                false,
                'No se pudo actualizar el paciente.'
            );
        }

        // Obtener los datos actualizados y su nueva versión.
        $pacienteActualizado = $this->farmacia->consultarPaciente($id);

        return $this->respuesta(
            200,
            true,
            'Paciente actualizado correctamente.',
            $this->convertirPaciente($pacienteActualizado)
        );
    }

    /**
     * Eliminar un paciente.
     */
    private function eliminar(
        int $id,
        array $datos,
        array $usuario
    ): array {

        if (
            !isset($datos['version']) ||
            !is_string($datos['version']) ||
            trim($datos['version']) === ''
        ) {
            return $this->respuesta(
                400,
                false,
                'Debes proporcionar la versión del paciente para eliminarlo.'
            );
        }

        $resultado = $this->farmacia->eliminarPaciente(
            $id,
            $usuario['id'],
            $usuario['nombre'],
            $datos['version']
        );

        if (!$resultado) {
            return $this->respuesta(
                404,
                false,
                'El paciente que deseas eliminar no existe.'
            );
        }

        return $this->respuesta(
            200,
            true,
            'Paciente eliminado correctamente.'
        );
    }

    /**
     * Convertir un objeto Paciente en un arreglo JSON.
     */
    private function convertirPaciente(Paciente $paciente): array
    {
        return [
            'id_Paciente' => $paciente->getIdPaciente(),
            'SSN' => $paciente->getSSN(),
            'Nombre' => $paciente->getNombre(),
            'Primer_Ape' => $paciente->getPrimerApe(),
            'Segundo_Ape' => $paciente->getSegundoApe(),
            'Edad' => $paciente->getEdad(),
            'id_Medico_Cabecera' => $paciente->getIdMedicoCabecera(),
            'Calle' => $paciente->getCalle(),
            'Numero' => $paciente->getNumero(),
            'Colonia' => $paciente->getColonia(),
            'Codigo_Postal' => $paciente->getCodigoPostal(),
            'version' => $paciente->getVersion()
        ];
    }

    /**
     * Construir una respuesta uniforme.
     */
    private function respuesta(
        int $status,
        bool $ok,
        string $mensaje,
        $datos = null
    ): array {

        $body = [
            'ok' => $ok,
            'mensaje' => $mensaje
        ];

        if ($datos !== null) {
            $body['datos'] = $datos;
        }

        return [
            'status' => $status,
            'body' => $body
        ];
    }
}
