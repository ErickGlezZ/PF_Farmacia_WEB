<?php

namespace App\Services;

use App\Models\Paciente;
use App\Interfaces\PacienteRepositoryInterface;
use App\Interfaces\MedicoRepositoryInterface;

class PacienteService {

    private $pacienteRepository;
    private $medicoRepository;

    public function __construct(
        PacienteRepositoryInterface $pacienteRepository, MedicoRepositoryInterface $medicoRepository) {
        $this->pacienteRepository = $pacienteRepository;
        $this->medicoRepository = $medicoRepository;
    }

    // Registrar paciente
    public function registrarPaciente(Paciente $paciente) {
        $this->validarPaciente($paciente);
        return $this->pacienteRepository->guardar($paciente);
    }

    // Consultar paciente por ID
    public function consultarPaciente($id) {

        if (!is_numeric($id) || (int) $id <= 0 || (string)(int)$id !== (string)$id) {
            throw new \InvalidArgumentException("El ID del paciente no es válido.");
        }

        return $this->pacienteRepository->buscarPorId($id);
    }

    // Listar pacientes
    public function listarPacientes() {
        return $this->pacienteRepository->listar();
    }

    // Actualizar paciente
    public function actualizarPaciente(Paciente $paciente) {

        $id = $paciente->getIdPaciente();

        if (!is_numeric($id) || (int) $id <= 0) {
            throw new \InvalidArgumentException("El ID del paciente es obligatorio.");
        }

        $this->validarPaciente($paciente);

        return $this->pacienteRepository->actualizar($paciente);
    }

    // Eliminar paciente
    public function eliminarPaciente($id) {

        if (!is_numeric($id) || (int) $id <= 0 || (string)(int)$id !== (string)$id) {
            throw new \InvalidArgumentException("El ID del paciente no es válido.");
        }

        return $this->pacienteRepository->eliminar($id);
    }

    // Buscar pacientes por filtros
    public function filtrarPacientes($filtros) {
        return $this->pacienteRepository->buscarPorFiltros($filtros);
    }

    // Buscar pacientes por nombre o apellidos
    public function buscarPorNombre($termino) {

        if (!is_string($termino)) {
            return [];
        }

        $termino = trim($termino);

        // Se requieren al menos 2 caracteres
        if (strlen($termino) < 2) {
            return [];
        }

        return $this->pacienteRepository->buscarPorNombre($termino);
    }

    // Validar información del paciente
    private function validarPaciente(Paciente $paciente) {

        $campos = [
            'SSN' => $paciente->getSSN(),
            'Nombre' => $paciente->getNombre(),
            'Primer_Ape' => $paciente->getPrimerApe(),
            'Segundo_Ape' => $paciente->getSegundoApe(),
            'Calle' => $paciente->getCalle(),
            'Numero' => $paciente->getNumero(),
            'Colonia' => $paciente->getColonia(),
            'Codigo_Postal' => $paciente->getCodigoPostal()
        ];

        foreach ($campos as $nombre => $valor) {

            if (!is_string($valor) || trim($valor) === '') {
                throw new \InvalidArgumentException("El campo $nombre es obligatorio.");
            }
        }

        // Validar formato SSN: XXX-XXX-XXX
        if (!preg_match('/^[0-9]{3}-[0-9]{3}-[0-9]{3}$/', $paciente->getSSN())) {
            throw new \InvalidArgumentException(
                "El SSN debe tener el formato XXX-XXX-XXX."
            );
        }

        // Validar edad
        $edad = $paciente->getEdad();

        if (!is_numeric($edad) || (int)$edad <= 0 || (int)$edad != $edad) {
            throw new \InvalidArgumentException("La edad debe ser un número entero mayor a cero.");
        }

        // Validar médico de cabecera (opcional)
        $idMedico = $paciente->getIdMedicoCabecera();

        if ($idMedico !== null && $idMedico !== '') {

        if (
            !is_numeric($idMedico) ||
            (int) $idMedico <= 0 ||
            (int) $idMedico != $idMedico
        ) {
            throw new \InvalidArgumentException(
                "El médico de cabecera seleccionado no es válido."
            );
        }

        // Verificar que el médico exista en la base de datos
        $medico = $this->medicoRepository->buscarPorId((int) $idMedico);

        if ($medico === null) {
            throw new \InvalidArgumentException(
                "El médico de cabecera seleccionado no existe."
            );
        }
    }

        // Validar código postal
        if (!preg_match('/^[0-9]{5}$/', $paciente->getCodigoPostal())) {
            throw new \InvalidArgumentException("El código postal debe contener exactamente 5 dígitos.");
        }

        // Validar longitudes máximas
        $longitudes = [
            'Nombre' => 50,
            'Primer_Ape' => 50,
            'Segundo_Ape' => 50,
            'Calle' => 100,
            'Numero' => 10,
            'Colonia' => 50
        ];

        foreach ($longitudes as $campo => $maximo) {

            if (strlen($campos[$campo]) > $maximo) {
                throw new \InvalidArgumentException("El campo $campo no debe superar los $maximo caracteres.");
            }
        }
    }
}
