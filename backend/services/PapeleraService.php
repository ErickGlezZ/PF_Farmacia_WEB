<?php

namespace App\Services;

use App\Interfaces\PapeleraRepositoryInterface;
use InvalidArgumentException;

class PapeleraService {

    private $papeleraRepository;

    public function __construct(PapeleraRepositoryInterface $papeleraRepository) {
        $this->papeleraRepository = $papeleraRepository;
    }

    public function listarEliminados($filtros = []) {
        return $this->papeleraRepository->listarEliminados($filtros);
    }

    public function buscarPorId($idAuditoria) {

        if (!filter_var($idAuditoria, FILTER_VALIDATE_INT) || $idAuditoria <= 0) {
            throw new InvalidArgumentException('ID de auditoría no válido.');
        }

        return $this->papeleraRepository->buscarPorId($idAuditoria);
    }

    public function restaurar($idAuditoria, $idUsuario, $nombreUsuario) {

        if (!filter_var($idAuditoria, FILTER_VALIDATE_INT) || $idAuditoria <= 0) {
            throw new InvalidArgumentException('ID de auditoría no válido.');
        }

        if (!filter_var($idUsuario, FILTER_VALIDATE_INT) || $idUsuario <= 0) {
            throw new InvalidArgumentException('Usuario no válido.');
        }

        $nombreUsuario = trim($nombreUsuario);

        if ($nombreUsuario === '' || mb_strlen($nombreUsuario) > 50) {
            throw new InvalidArgumentException('Nombre de usuario no válido.');
        }

        return $this->papeleraRepository->restaurar(
            (int) $idAuditoria,
            (int) $idUsuario,
            $nombreUsuario
        );
    }
}
