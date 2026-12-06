<?php

namespace App\Api\controllers;

use App\facade\FarmaciaFacade;
use App\Config\JWT;

class AuthApiController
{
    /**
     * Procesar el inicio de sesión desde Android.
     */
    public function login(array $datos): array
    {
        // Obtener credenciales.
        $usuario = $datos['usuario'] ?? '';
        $password = $datos['password'] ?? '';

        // Validar que los campos sean cadenas.
        if (!is_string($usuario) || !is_string($password)) {
            return [
                'status' => 400,
                'body' => [
                    'ok' => false,
                    'mensaje' => 'Los datos proporcionados no son válidos.'
                ]
            ];
        }

        // Validar campos obligatorios.
        if (trim($usuario) === '' || $password === '') {
            return [
                'status' => 400,
                'body' => [
                    'ok' => false,
                    'mensaje' => 'El usuario y la contraseña son obligatorios.'
                ]
            ];
        }

        // Reutilizar la autenticación existente.
        $farmacia = new FarmaciaFacade();

        $usuarioAutenticado = $farmacia->autenticarUsuario(
            trim($usuario),
            $password
        );

        // Verificar credenciales.
        if (!$usuarioAutenticado) {
            return [
                'status' => 401,
                'body' => [
                    'ok' => false,
                    'mensaje' => 'Usuario o contraseña incorrectos.'
                ]
            ];
        }

        // Verificar que la cuenta esté activa.
        if ($usuarioAutenticado->getEstado() !== 1) {
            return [
                'status' => 401,
                'body' => [
                    'ok' => false,
                    'mensaje' => 'La cuenta se encuentra desactivada.'
                ]
            ];
        }

        // Obtener identificador.
        $idUsuario = $usuarioAutenticado->getIdUsuario();

        if (!$idUsuario || $idUsuario <= 0) {
            throw new \RuntimeException(
                'No se pudo obtener el identificador del usuario autenticado.'
            );
        }

        // Generar JWT utilizando la clase existente.
        $token = JWT::generar($idUsuario);

        // Respuesta para Android.
        return [
            'status' => 200,
            'body' => [
                'ok' => true,
                'mensaje' => 'Inicio de sesión exitoso.',
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => 300,
                'usuario' => [
                    'id' => $idUsuario,
                    'nombre' => $usuarioAutenticado->getNombre(),
                    'usuario' => $usuarioAutenticado->getUsuario(),
                    'rol' => $usuarioAutenticado->getRol()
                ]
            ]
        ];
    }
}
