<?php

namespace App\Services;

use App\Models\Medico;
use App\Interfaces\MedicoRepositoryInterface;

class MedicoService {

    private $medicoRepository;

    public function __construct(MedicoRepositoryInterface $medicoRepository) {
        $this->medicoRepository = $medicoRepository;
    }

    // Registrar médico
    public function registrarMedico(Medico $medico) {

        $this->validarMedico($medico);

        return $this->medicoRepository->guardar($medico);
    }

    // Consultar médico por ID
    public function consultarMedico($id) {

        if (!is_numeric($id) || (int) $id <= 0 || (int) $id != $id) {
            throw new \InvalidArgumentException("El ID no es válido.");
        }

        return $this->medicoRepository->buscarPorId($id);
    }

    // Listar médicos
    public function listarMedicos() {

        return $this->medicoRepository->listar();
    }

    // Actualizar médico
    public function actualizarMedico(Medico $medico) {

        if (
            !is_numeric($medico->getIdMedico()) ||
            (int) $medico->getIdMedico() <= 0
        ) {
            throw new \InvalidArgumentException("El ID del médico no es válido.");
        }

        $this->validarMedico($medico);
        $this->validarVersion($medico->getVersion());

        return $this->medicoRepository->actualizar($medico);
    }

    // Eliminar médico
    public function eliminarMedico($id, $idUsuario, $nombreUsuario, $version) {

        if (
            !is_numeric($id) ||
            (int)$id <= 0 ||
            (string)(int)$id !== (string)$id
        ) {
            throw new \InvalidArgumentException(
                "El ID del médico no es válido."
            );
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

        return $this->medicoRepository->eliminar(
            (int)$id,
            (int)$idUsuario,
            trim($nombreUsuario),
            $version
        );
    }

    // Buscar médicos por filtros
    public function filtrarMedicos($filtros) {

        return $this->medicoRepository->buscarPorFiltros($filtros);
    }

    // Buscar médicos por nombre o apellidos
    public function buscarPorNombre($termino) {

        if (!is_string($termino)) {
            throw new \InvalidArgumentException("El término de búsqueda no es válido.");
        }

        $termino = trim($termino);

        // Evitar consultas con búsquedas demasiado cortas
        if (mb_strlen($termino, 'UTF-8') < 2) {
            return [];
        }

        return $this->medicoRepository->buscarPorNombre($termino);
    }

    // ==========================================
    // VALIDAR INFORMACIÓN DEL MÉDICO
    // ==========================================

    private function validarMedico(Medico $medico) {

        $campos = [
            'SSN' => $medico->getSSN(),
            'Nombre' => $medico->getNombre(),
            'Primer_Ap' => $medico->getPrimerAp(),
            'Segundo_Ape' => $medico->getSegundoApe(),
            'Especialidad' => $medico->getEspecialidad()
        ];

        // ==========================================
        // VALIDAR CAMPOS OBLIGATORIOS
        // ==========================================

        foreach ($campos as $nombre => $valor) {

            if (!is_string($valor) || trim($valor) === '') {
                throw new \InvalidArgumentException(
                    "El campo $nombre es obligatorio."
                );
            }

        }

        // ==========================================
        // VALIDAR SSN
        // ==========================================

        if (!preg_match('/^[0-9]{3}-[0-9]{3}-[0-9]{3}$/', $campos['SSN'])) {

            throw new \InvalidArgumentException(
                "El SSN debe contener 9 números con el formato XXX-XXX-XXX."
            );

        }

        // ==========================================
        // VALIDAR NOMBRE Y APELLIDOS
        // ==========================================

        foreach (['Nombre', 'Primer_Ap', 'Segundo_Ape'] as $campo) {

            $valor = trim($campos[$campo]);

            if (!preg_match('/^[\p{L}\s]+$/u', $valor)) {

                throw new \InvalidArgumentException(
                    "El campo $campo solo debe contener letras y espacios."
                );

            }

            if (mb_strlen($valor, 'UTF-8') > 50) {

                throw new \InvalidArgumentException(
                    "El campo $campo no debe superar los 50 caracteres."
                );

            }

        }

        // ==========================================
        // VALIDAR ESPECIALIDAD
        // ==========================================

        $especialidadesPermitidas = [
            'Medicina General',
            'Cardiología',
            'Dermatología',
            'Pediatría',
            'Ginecología y Obstetricia',
            'Neurología',
            'Oftalmología',
            'Traumatología y Ortopedia',
            'Psiquiatría',
            'Urología',
            'Gastroenterología',
            'Endocrinología',
            'Oncología',
            'Neumología',
            'Nefrología',
            'Otorrinolaringología',
            'Cirugía General',
            'Medicina Interna',
            'Anestesiología',
            'Radiología'
        ];

        $especialidad = trim($campos['Especialidad']);

        if (!in_array($especialidad, $especialidadesPermitidas, true)) {

            throw new \InvalidArgumentException(
                "La especialidad seleccionada no es válida."
            );

        }

        if (mb_strlen($especialidad, 'UTF-8') > 50) {

            throw new \InvalidArgumentException(
                "La especialidad no debe superar los 50 caracteres."
            );

        }

        // ==========================================
        // VALIDAR AÑOS DE EXPERIENCIA
        // ==========================================

        $experiencia = $medico->getAñosExperiencia();

        if (
            $experiencia === null ||
            $experiencia === '' ||
            !is_numeric($experiencia)
        ) {

            throw new \InvalidArgumentException(
                "Los años de experiencia son obligatorios y deben ser numéricos."
            );

        }

        if ((int) $experiencia != $experiencia) {

            throw new \InvalidArgumentException(
                "Los años de experiencia deben ser un número entero."
            );

        }

        if ((int) $experiencia < 1 || (int) $experiencia > 80) {

            throw new \InvalidArgumentException(
                "Los años de experiencia deben estar entre 1 y 80."
            );

        }

    }

    private function validarVersion($version) {
        if (
            !is_string($version) ||
            !preg_match('/^[a-f0-9]{64}$/', $version)
        ) {
            throw new \InvalidArgumentException(
                "La versión del médico no es válida. Recarga el listado e inténtalo de nuevo."
            );
        }
    }

}
