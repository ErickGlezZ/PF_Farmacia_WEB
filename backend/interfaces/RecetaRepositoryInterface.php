<?php

namespace App\Interfaces;

interface RecetaRepositoryInterface {

    public function guardar($receta);

    public function buscarPorId($id);

    public function listar();

    public function actualizar($receta);

    public function eliminar($id, $idUsuario, $nombreUsuario, $version);

    public function buscarPorFiltros($filtros);

    public function contarPorPaciente($idPaciente);

}
