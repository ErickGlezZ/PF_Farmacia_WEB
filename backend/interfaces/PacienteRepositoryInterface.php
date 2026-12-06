<?php

namespace App\Interfaces;

interface PacienteRepositoryInterface {

    public function guardar($paciente);

    public function buscarPorId($id);

    public function listar();

    public function actualizar($paciente);

    //public function eliminar($id);
    public function eliminar($id, $idUsuario, $nombreUsuario, $version);

    public function buscarPorFiltros($filtros);

    // Buscar pacientes por nombre o apellidos
    public function buscarPorNombre($termino);

}
