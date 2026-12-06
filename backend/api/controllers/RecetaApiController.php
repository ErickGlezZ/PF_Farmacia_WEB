<?php

namespace App\Api\controllers;

use App\facade\FarmaciaFacade;
use App\Models\Receta;
use App\Exceptions\ConcurrentModificationException;

class RecetaApiController
{
    private $farmacia;

    public function __construct()
    {
        $this->farmacia = new FarmaciaFacade();
    }

    /**
     * Procesar las solicitudes HTTP de la API de recetas.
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
                            'No debes especificar un ID para registrar una receta.'
                        );
                    }

                    return $this->registrar($datos);

                case 'PUT':

                    if ($id === null) {
                        return $this->respuesta(
                            400,
                            false,
                            'Debes especificar el ID de la receta que deseas actualizar.'
                        );
                    }

                    return $this->actualizar($id, $datos);

                case 'DELETE':

                    if ($id === null) {
                        return $this->respuesta(
                            400,
                            false,
                            'Debes especificar el ID de la receta que deseas eliminar.'
                        );
                    }

                    if (($usuario['rol'] ?? null) !== 'Administrador') {
                        return $this->respuesta(
                            403,
                            false,
                            'No tienes permisos para eliminar recetas.'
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
                'Error en RecetaApiController: ' . $e->getMessage()
            );

            return $this->respuesta(
                500,
                false,
                'Ocurrió un error interno al procesar la solicitud.'
            );
        }
    }

    /**
     * Listar todas las recetas.
     */
    private function listar(): array
    {
        $recetas = $this->farmacia->listarRecetas();

        $resultado = [];

        foreach ($recetas as $receta) {
            $resultado[] = $this->convertirReceta($receta);
        }

        return $this->respuesta(
            200,
            true,
            'Recetas consultadas correctamente.',
            $resultado
        );
    }

    /**
     * Consultar una receta por ID.
     */
    private function consultar(int $id): array
    {
        $receta = $this->farmacia->consultarReceta($id);

        if ($receta === null) {
            return $this->respuesta(
                404,
                false,
                'La receta solicitada no existe.'
            );
        }

        return $this->respuesta(
            200,
            true,
            'Receta consultada correctamente.',
            $this->convertirReceta($receta)
        );
    }

    /**
     * Registrar una receta.
     */
    private function registrar(array $datos): array
    {
        $camposObligatorios = [
            'id_Medico',
            'id_Paciente',
            'Medicamento',
            'Fecha',
            'Cantidad',
            'Unidad',
            'Indicaciones'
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

        $recetaRegistrada = $this->farmacia->registrarReceta($datos);

        // Recuperar la receta para obtener su versión de concurrencia.
        $receta = $this->farmacia->consultarReceta(
            $recetaRegistrada->getIdReceta()
        );

        if ($receta === null) {
            throw new \RuntimeException(
                'La receta fue registrada, pero no se pudo recuperar.'
            );
        }

        return $this->respuesta(
            201,
            true,
            'Receta registrada correctamente.',
            $this->convertirReceta($receta)
        );
    }

    /**
     * Actualizar una receta.
     */
    private function actualizar(int $id, array $datos): array
    {
        $camposObligatorios = [
            'id_Medico',
            'id_Paciente',
            'Medicamento',
            'Fecha',
            'Cantidad',
            'Unidad',
            'Indicaciones',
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
            isset($datos['ID_Receta']) &&
            (string)$datos['ID_Receta'] !== (string)$id
        ) {
            return $this->respuesta(
                400,
                false,
                'El ID del cuerpo de la solicitud no coincide con el de la URL.'
            );
        }

        $datos['ID_Receta'] = $id;

        $actualizado = $this->farmacia->actualizarReceta($datos);

        if (!$actualizado) {
            return $this->respuesta(
                404,
                false,
                'La receta que intentas actualizar no existe.'
            );
        }

        // Recuperar los datos y la versión más recientes.
        $receta = $this->farmacia->consultarReceta($id);

        if ($receta === null) {
            return $this->respuesta(
                404,
                false,
                'La receta ya no se encuentra disponible.'
            );
        }

        return $this->respuesta(
            200,
            true,
            'Receta actualizada correctamente.',
            $this->convertirReceta($receta)
        );
    }

    /**
     * Eliminar una receta.
     */
    private function eliminar(
        int $id,
        array $datos,
        array $usuario
    ): array {

        if (
            !isset($datos['version']) ||
            !is_string($datos['version'])
        ) {
            return $this->respuesta(
                400,
                false,
                'Debes proporcionar la versión actual de la receta.'
            );
        }

        $eliminado = $this->farmacia->eliminarReceta(
            $id,
            $usuario['id'],
            $usuario['nombre'],
            $datos['version']
        );

        if (!$eliminado) {
            return $this->respuesta(
                404,
                false,
                'La receta que intentas eliminar no existe.'
            );
        }

        return $this->respuesta(
            200,
            true,
            'Receta eliminada correctamente.'
        );
    }

    /**
     * Convertir el modelo Receta en un arreglo para JSON.
     */
    private function convertirReceta(Receta $receta): array
    {
        return [
            'ID_Receta' => $receta->getIdReceta(),
            'id_Medico' => $receta->getIdMedico(),
            'id_Paciente' => $receta->getIdPaciente(),
            'Medicamento' => $receta->getMedicamento(),
            'Fecha' => $receta->getFecha(),
            'Cantidad' => $receta->getCantidad(),
            'Unidad' => $receta->getUnidad(),
            'Indicaciones' => $receta->getIndicaciones(),
            'version' => $receta->getVersion()
        ];
    }

    /**
     * Construir respuestas uniformes.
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
