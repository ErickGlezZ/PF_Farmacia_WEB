<?php

namespace App\Services;

use App\Models\Receta;
use App\Interfaces\RecetaRepositoryInterface;
use App\Support\ConcurrencyVersion;

class RecetaService {

    private $recetaRepository;

    public function __construct(RecetaRepositoryInterface $recetaRepository) {
        $this->recetaRepository = $recetaRepository;
    }

    // Registrar receta
    public function registrarReceta(Receta $receta) {
        $this->validarReceta($receta);
        return $this->recetaRepository->guardar($receta);
    }

    // Consultar receta por ID
    public function consultarReceta($id) {

        if (!is_numeric($id) || (int)$id <= 0 || (string)(int)$id !== (string)$id) {
            throw new \InvalidArgumentException("El ID de la receta no es válido.");
        }

        return $this->recetaRepository->buscarPorId($id);
    }

    // Listar recetas
    public function listarRecetas() {
        return $this->recetaRepository->listar();
    }

    // Actualizar receta
    public function actualizarReceta(Receta $receta) {

        $id = $receta->getIdReceta();

        if (!is_numeric($id) || (int)$id <= 0 || (int)$id != $id) {
            throw new \InvalidArgumentException("El ID de la receta no es válido.");
        }

        $this->validarReceta($receta);
        $this->validarVersion($receta->getVersion());

        return $this->recetaRepository->actualizar($receta);
    }

    // Eliminar receta
    public function eliminarReceta($id, $idUsuario, $nombreUsuario, $version) {

        if (!is_numeric($id) || (int)$id <= 0 || (string)(int)$id !== (string)$id) {
            throw new \InvalidArgumentException("El ID de la receta no es válido.");
        }

        if (!is_numeric($idUsuario) || (int)$idUsuario <= 0) {
            throw new \InvalidArgumentException(
                "No se pudo identificar al usuario que realiza la eliminación."
            );
        }

        if (
            !is_string($nombreUsuario) ||
            trim($nombreUsuario) === '' ||
            mb_strlen($nombreUsuario, 'UTF-8') > 50
        ) {
            throw new \InvalidArgumentException(
                "El nombre del usuario para la auditoría no es válido."
            );
        }

        $this->validarVersion($version);

        return $this->recetaRepository->eliminar(
            (int)$id,
            (int)$idUsuario,
            trim($nombreUsuario),
            $version
        );
    }

    // Buscar recetas por filtros
    public function filtrarRecetas($filtros) {
        return $this->recetaRepository->buscarPorFiltros($filtros);
    }

    // Contar recetas relacionadas con un paciente
    public function contarPorPaciente($idPaciente) {

        if (!is_numeric($idPaciente) || (int)$idPaciente <= 0 || (int)$idPaciente != $idPaciente) {
            throw new \InvalidArgumentException("El ID del paciente no es válido.");
        }

        return $this->recetaRepository->contarPorPaciente((int)$idPaciente);
    }

    // Validar información de la receta
    private function validarReceta(Receta $receta) {

        // ==========================================
        // VALIDAR CAMPOS OBLIGATORIOS
        // ==========================================

        $campos = [
            'Medicamento' => $receta->getMedicamento(),
            'Unidad' => $receta->getUnidad(),
            'Indicaciones' => $receta->getIndicaciones()
        ];

        foreach ($campos as $nombre => $valor) {

            if (!is_string($valor) || trim($valor) === '') {
                throw new \InvalidArgumentException("El campo $nombre es obligatorio.");
            }

        }

        // ==========================================
        // VALIDAR MÉDICO
        // ==========================================

        $idMedico = $receta->getIdMedico();

        if (
            !is_numeric($idMedico) ||
            (int)$idMedico <= 0 ||
            (int)$idMedico != $idMedico
        ) {
            throw new \InvalidArgumentException("El médico seleccionado no es válido.");
        }

        // ==========================================
        // VALIDAR PACIENTE
        // ==========================================

        $idPaciente = $receta->getIdPaciente();

        if (
            !is_numeric($idPaciente) ||
            (int)$idPaciente <= 0 ||
            (int)$idPaciente != $idPaciente
        ) {
            throw new \InvalidArgumentException("El paciente seleccionado no es válido.");
        }

        // ==========================================
        // VALIDAR MEDICAMENTO
        // ==========================================

        $medicamento = trim($receta->getMedicamento());

        if (!preg_match('/^[\p{L}\s]+$/u', $medicamento)) {
            throw new \InvalidArgumentException(
                "El medicamento solo puede contener letras y espacios."
            );
        }

        if (mb_strlen($medicamento, 'UTF-8') > 100) {
            throw new \InvalidArgumentException(
                "El medicamento no debe superar los 100 caracteres."
            );
        }

        // ==========================================
        // VALIDAR CANTIDAD
        // ==========================================

        $cantidad = $receta->getCantidad();

        if (
            !is_numeric($cantidad) ||
            !preg_match('/^[0-9]+$/', (string)$cantidad) ||
            !filter_var($cantidad, FILTER_VALIDATE_INT) ||
            (int)$cantidad <= 0
        ) {
            throw new \InvalidArgumentException(
                "La cantidad debe ser un número entero positivo."
            );
        }

        // ==========================================
        // VALIDAR UNIDAD
        // ==========================================

        $unidadesPermitidas = [
            'Tabletas',
            'Cápsulas',
            'Mililitros (ml)',
            'Miligramos (mg)',
            'Gramos (g)',
            'Inyecciones',
            'Disparadores',
            'Gotas',
            'Piezas',
            'Sobres',
            'Aplicaciones'
        ];

        if (!in_array($receta->getUnidad(), $unidadesPermitidas, true)) {
            throw new \InvalidArgumentException(
                "La unidad seleccionada no es válida."
            );
        }

        // ==========================================
        // VALIDAR INDICACIONES
        // ==========================================

        $indicaciones = trim($receta->getIndicaciones());

        if (!preg_match('/^[\p{L}\p{N}\s]+$/u', $indicaciones)) {
            throw new \InvalidArgumentException(
                "Las indicaciones solo pueden contener letras, números y espacios."
            );
        }

        if (mb_strlen($indicaciones, 'UTF-8') > 100) {
            throw new \InvalidArgumentException(
                "Las indicaciones no deben superar los 100 caracteres."
            );
        }

        // ==========================================
        // VALIDAR FECHA
        // ==========================================

        $fecha = $receta->getFecha();

        if (!is_string($fecha) || trim($fecha) === '') {
            throw new \InvalidArgumentException(
                "La fecha de la receta es obligatoria."
            );
        }

        $zonaHoraria = new \DateTimeZone('America/Mexico_City');

        $fechaValida = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $fecha,
            $zonaHoraria
        );

        $erroresFecha = \DateTimeImmutable::getLastErrors();

        if (
            !$fechaValida ||
            ($erroresFecha !== false && (
                $erroresFecha['warning_count'] > 0 ||
                $erroresFecha['error_count'] > 0
            )) ||
            $fechaValida->format('Y-m-d') !== $fecha
        ) {
            throw new \InvalidArgumentException(
                "La fecha de la receta no es válida."
            );
        }

        // Obtener fecha actual
        $hoy = new \DateTimeImmutable('today', $zonaHoraria);

        // No permitir fechas futuras
        if ($fechaValida > $hoy) {
            throw new \InvalidArgumentException(
                "No se permiten fechas futuras."
            );
        }

        // No permitir fechas con más de 5 años
        $fechaMinima = $hoy->modify('-5 years');

        if ($fechaValida < $fechaMinima) {
            throw new \InvalidArgumentException(
                "La fecha no puede tener más de 5 años de antigüedad."
            );
        }

    }

    private function validarVersion($version) {
        if (!ConcurrencyVersion::isValid($version)) {
            throw new \InvalidArgumentException(
                "La versión de la receta no es válida. Recarga e inténtalo de nuevo."
            );
        }
    }
}
