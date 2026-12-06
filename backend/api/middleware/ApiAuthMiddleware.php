<?php

namespace App\Api\middleware;

use App\Config\JWT;
use App\facade\FarmaciaFacade;

class ApiAuthMiddleware
{
    /**
     * Autenticar una solicitud de Android.
     *
     * Devuelve los datos del usuario si está autenticado.
     * Devuelve null si el token o la cuenta no son válidos.
     */
    public static function autenticar(): ?array
    {
        try {

            // Obtener el encabezado Authorization.
            $encabezado = $_SERVER['HTTP_AUTHORIZATION']
                ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
                ?? $_SERVER['REDIRECT_REDIRECT_HTTP_AUTHORIZATION']
                ?? '';

            // Intentar recuperar el encabezado mediante getallheaders().
            if (
                $encabezado === '' &&
                function_exists('getallheaders')
            ) {

                $encabezados = getallheaders();

                foreach ($encabezados as $nombre => $valor) {

                    if (strcasecmp($nombre, 'Authorization') === 0) {
                        $encabezado = $valor;
                        break;
                    }
                }
            }

            // Registrar únicamente si se recibió el encabezado.
            error_log(
                'API AUTH: encabezado recibido: '
                . ($encabezado !== '' ? 'SI' : 'NO')
            );

            // Comprobar que exista un token Bearer.
            if (
                !is_string($encabezado) ||
                !preg_match('/^Bearer\s+(.+)$/i', trim($encabezado), $coincidencias)
            ) {
                return null;
            }

            // Extraer el token.
            $token = trim($coincidencias[1]);

            if ($token === '') {
                return null;
            }

            // Validar firma, estructura, emisor y expiración del JWT.
            $payload = JWT::validar($token);

            error_log(
                'API AUTH: resultado JWT: '
                . ($payload !== null ? 'VALIDO' : 'INVALIDO')
            );

            // Rechazar tokens inválidos o vencidos.
            if ($payload === null) {
                return null;
            }

            // Rechazar tokens que no sean de acceso.
            // Los tokens de recuperación tienen el campo "tipo".
            if (isset($payload['tipo'])) {
                return null;
            }

            // Comprobar que el identificador del usuario sea válido.
            if (
                !isset($payload['sub']) ||
                !is_int($payload['sub']) ||
                $payload['sub'] <= 0
            ) {
                return null;
            }

            $idUsuario = $payload['sub'];

            // Consultar usuario en la base de datos.
            $farmacia = new FarmaciaFacade();

            $usuario = $farmacia->consultarUsuario($idUsuario);

            error_log(
                'API AUTH: usuario encontrado: '
                . ($usuario !== null ? 'SI' : 'NO')
            );

            // Comprobar existencia y estado de la cuenta.
            if (
                $usuario === null ||
                $usuario->getEstado() !== 1
            ) {
                return null;
            }

            // Comprobar que tenga un rol permitido.
            if (
                !in_array(
                    $usuario->getRol(),
                    ['Administrador', 'Empleado'],
                    true
                )
            ) {
                return null;
            }

            // Devolver información del usuario autenticado.
            return [
                'id' => $usuario->getIdUsuario(),
                'nombre' => $usuario->getNombre(),
                'usuario' => $usuario->getUsuario(),
                'rol' => $usuario->getRol()
            ];

        } catch (\Throwable $e) {

            error_log(
                'Error en ApiAuthMiddleware: ' . $e->getMessage()
            );

            return null;
        }
    }

    /**
     * Comprobar si el usuario tiene uno de los roles permitidos.
     */
    public static function requiereRol(array $usuario, array $roles): bool
    {
        return in_array(
            $usuario['rol'] ?? '',
            $roles,
            true
        );
    }
}
