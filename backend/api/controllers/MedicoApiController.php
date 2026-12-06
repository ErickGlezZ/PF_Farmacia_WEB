<?php

namespace App\Api\controllers;

use App\facade\FarmaciaFacade;
use App\Models\Medico;
use App\Exceptions\ConcurrentModificationException;
use App\Exceptions\EntityInUseException;

class MedicoApiController
{
    private $farmacia;

    public function __construct()
    {
        $this->farmacia = new FarmaciaFacade();
    }

    /**
     * Procesar las operaciones disponibles para Médicos.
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
                            'No debes enviar un ID en la ruta al registrar un médico.'
                        );
                    }

                    return $this->registrar($datos);

                case 'PUT':

                    if ($id === null) {
                        return $this->respuesta(
                            400,
                            false,
                            'Debes indicar el ID del médico que deseas actualizar.'
                        );
                    }

                    return $this->actualizar($id, $datos);

                case 'DELETE':

                    if ($id === null) {
                        return $this->respuesta(
                            400,
                            false,
                            'Debes indicar el ID del médico que deseas eliminar.'
                        );
                    }

                    // Solo el administrador puede eliminar.
                    if ($usuario['rol'] !== 'Administrador') {
                        return $this->respuesta(
                            403,
                            false,
                            'No tienes permisos para eliminar médicos.'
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

        } catch (\InvalidArgumentException $e) {

            return $this->respuesta(
                400,
                false,
                $e->getMessage()
            );

        } catch (ConcurrentModificationException $e) {

            return $this->respuesta(
                409,
                false,
                $e->getMessage()
            );

        } catch (EntityInUseException $e) {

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

        } catch (\Throwable $e) {

            error_log(
                'Error en MedicoApiController: ' . $e->getMessage()
            );

            return $this->respuesta(
                500,
                false,
                'Ocurrió un error interno al procesar la solicitud.'
            );
        }
    }

    /**
     * Listar todos los médicos.
     */
    private function listar(): array
    {
        $medicos = $this->farmacia->listarMedicos();

        $resultado = [];

        foreach ($medicos as $medico) {
            $resultado[] = $this->convertirMedico($medico);
        }

        return [
            'status' => 200,
            'body' => [
                'ok' => true,
                'mensaje' => 'Médicos consultados correctamente.',
                'total' => count($resultado),
                'medicos' => $resultado
            ]
        ];
    }

    /**
     * Consultar un médico por ID.
     */
    private function consultar(int $id): array
    {
        $medico = $this->farmacia->consultarMedico($id);

        if ($medico === null) {
            return $this->respuesta(
                404,
                false,
                'No se encontró el médico solicitado.'
            );
        }

        return [
            'status' => 200,
            'body' => [
                'ok' => true,
                'mensaje' => 'Médico consultado correctamente.',
                'medico' => $this->convertirMedico($medico)
            ]
        ];
    }

    /**
     * Registrar un médico.
     */
    private function registrar(array $datos): array
    {
        $camposObligatorios = [
            'SSN',
            'Nombre',
            'Primer_Ap',
            'Segundo_Ape',
            'Especialidad',
            'Años_Experiencia'
        ];

        foreach ($camposObligatorios as $campo) {

            if (!array_key_exists($campo, $datos)) {
                throw new \InvalidArgumentException(
                    "Falta el campo obligatorio: {$campo}."
                );
            }
        }

        $medico = $this->farmacia->registrarMedico($datos);

        return [
            'status' => 201,
            'body' => [
                'ok' => true,
                'mensaje' => 'Médico registrado correctamente.',
                'medico' => $this->convertirMedico($medico)
            ]
        ];
    }

    /**
     * Actualizar un médico.
     */
    private function actualizar(int $id, array $datos): array
    {
        $camposObligatorios = [
            'SSN',
            'Nombre',
            'Primer_Ap',
            'Segundo_Ape',
            'Especialidad',
            'Años_Experiencia',
            'version'
        ];

        foreach ($camposObligatorios as $campo) {

            if (!array_key_exists($campo, $datos)) {
                throw new \InvalidArgumentException(
                    "Falta el campo obligatorio: {$campo}."
                );
            }
        }

        // El ID de la ruta es la referencia principal.
        if (
            isset($datos['id_Medico']) &&
            (string) $datos['id_Medico'] !== (string) $id
        ) {
            throw new \InvalidArgumentException(
                'El ID de la ruta no coincide con el ID enviado.'
            );
        }

        $datos['id_Medico'] = $id;

        $actualizado = $this->farmacia->actualizarMedico($datos);

        if (!$actualizado) {
            return $this->respuesta(
                404,
                false,
                'No se encontró el médico que deseas actualizar.'
            );
        }

        // Consultar nuevamente para devolver la versión vigente.
        $medicoActualizado = $this->farmacia->consultarMedico($id);

        return [
            'status' => 200,
            'body' => [
                'ok' => true,
                'mensaje' => 'Médico actualizado correctamente.',
                'medico' => $this->convertirMedico($medicoActualizado)
            ]
        ];
    }

    /**
     * Eliminar un médico.
     *
     * Los datos del usuario se obtienen del middleware,
     * nunca del cuerpo enviado por Android.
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
            throw new \InvalidArgumentException(
                'Debes enviar la versión actual del médico.'
            );
        }

        $eliminado = $this->farmacia->eliminarMedico(
            $id,
            $usuario['id'],
            $usuario['nombre'],
            $datos['version']
        );

        if (!$eliminado) {
            return $this->respuesta(
                404,
                false,
                'No se encontró el médico que deseas eliminar.'
            );
        }

        return [
            'status' => 200,
            'body' => [
                'ok' => true,
                'mensaje' => 'Médico eliminado correctamente.'
            ]
        ];
    }

    /**
     * Convertir el modelo Medico a un arreglo JSON.
     */
    private function convertirMedico(Medico $medico): array
    {
        return [
            'id_Medico' => $medico->getIdMedico(),
            'SSN' => $medico->getSSN(),
            'Nombre' => $medico->getNombre(),
            'Primer_Ap' => $medico->getPrimerAp(),
            'Segundo_Ape' => $medico->getSegundoApe(),
            'Especialidad' => $medico->getEspecialidad(),
            'Años_Experiencia' => $medico->getAñosExperiencia(),
            'version' => $medico->getVersion()
        ];
    }

    /**
     * Construir una respuesta HTTP uniforme.
     */
    private function respuesta(
        int $status,
        bool $ok,
        string $mensaje
    ): array {

        return [
            'status' => $status,
            'body' => [
                'ok' => $ok,
                'mensaje' => $mensaje
            ]
        ];
    }
}
