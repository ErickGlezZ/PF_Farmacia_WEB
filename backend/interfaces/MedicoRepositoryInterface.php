<?php

namespace App\Interfaces;

interface MedicoRepositoryInterface {

    public function guardar($medico);

    public function buscarPorId($id);

    public function listar();

    public function actualizar($medico);

    public function eliminar($id, $idUsuario, $nombreUsuario, $version);

    public function buscarPorFiltros($filtros);

    // Buscar médicos por nombre o apellidos
    public function buscarPorNombre($termino);
}
