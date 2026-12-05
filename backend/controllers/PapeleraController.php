<?php

namespace App\Controllers;

use App\Services\PapeleraService;

class PapeleraController {

    private $papeleraService;

    public function __construct(PapeleraService $papeleraService) {
        $this->papeleraService = $papeleraService;
    }

    public function listarEliminados($filtros = []) {
        return $this->papeleraService->listarEliminados($filtros);
    }

    public function buscarPorId($idAuditoria) {
        return $this->papeleraService->buscarPorId($idAuditoria);
    }

    public function restaurar($idAuditoria, $idUsuario, $nombreUsuario) {
        return $this->papeleraService->restaurar(
            $idAuditoria,
            $idUsuario,
            $nombreUsuario
        );
    }
}
