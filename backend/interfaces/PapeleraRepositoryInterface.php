<?php

namespace App\Interfaces;

interface PapeleraRepositoryInterface {

    // Listar registros eliminados.
    public function listarEliminados($filtros = []);

    // Consultar los detalles de un registro de auditoría.
    public function buscarPorId($idAuditoria);

    // Restaurar un registro o una operación agrupada.
    public function restaurar($idAuditoria, $idUsuario, $nombreUsuario);
}
