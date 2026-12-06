<?php

namespace App\Controllers;

use App\Services\MedicoService;
use App\Models\Medico;

class MedicoController {

    private $medicoService;

    public function __construct(MedicoService $medicoService) {
        $this->medicoService = $medicoService;
    }

    public function registrar($datos) {

        $medico = new Medico(
            $datos['SSN'],
            $datos['Nombre'],
            $datos['Primer_Ap'],
            $datos['Segundo_Ape'],
            $datos['Especialidad'],
            $datos['Años_Experiencia']
        );

        return $this->medicoService->registrarMedico($medico);
    }

    public function eliminar($id, $idUsuario, $nombreUsuario, $version) {
        return $this->medicoService->eliminarMedico(
            $id,
            $idUsuario,
            $nombreUsuario,
            $version
        );
    }

    public function actualizar($datos) {

        $medico = new Medico(
            $datos['SSN'],
            $datos['Nombre'],
            $datos['Primer_Ap'],
            $datos['Segundo_Ape'],
            $datos['Especialidad'],
            $datos['Años_Experiencia'],
            $datos['id_Medico'],
            $datos['version'] ?? null
        );

        return $this->medicoService->actualizarMedico($medico);
    }

    public function consultar($id) {
        return $this->medicoService->consultarMedico($id);
    }

    public function listar() {
        return $this->medicoService->listarMedicos();
    }

    public function filtrar($filtros) {
        return $this->medicoService->filtrarMedicos($filtros);
    }

    // Buscar médicos por nombre o apellidos
    public function buscarPorNombre($termino) {
        return $this->medicoService->buscarPorNombre($termino);
    }

}
