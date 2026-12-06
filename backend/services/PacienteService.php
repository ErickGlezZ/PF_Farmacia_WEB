<?php

namespace App\Services;

use App\Models\Paciente;
use App\Interfaces\PacienteRepositoryInterface;
use App\Interfaces\MedicoRepositoryInterface;
use App\Support\ConcurrencyVersion;

class PacienteService {

    private $pacienteRepository;
    private $medicoRepository;

    public function __construct(
        PacienteRepositoryInterface $pacienteRepository,
        MedicoRepositoryInterface $medicoRepository
    ) {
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

        if (
            !is_numeric($id) ||
            (int) $id <= 0 ||
            (string)(int)$id !== (string)$id
        ) {
            throw new \InvalidArgumentException(
                "El ID del paciente no es válido."
            );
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

        if (!is_numeric($id) || (int)$id <= 0) {
            throw new \InvalidArgumentException(
                "El ID del paciente es obligatorio."
            );
        }

        $this->validarPaciente($paciente);
        $this->validarVersion($paciente->getVersion());

        return $this->pacienteRepository->actualizar($paciente);
    }

    // Eliminar paciente
    public function eliminarPaciente($id, $idUsuario, $nombreUsuario, $version) {

        if (
            !is_numeric($id) ||
            (int) $id <= 0 ||
            (string)(int)$id !== (string)$id
        ) {
            throw new \InvalidArgumentException(
                "El ID del paciente no es válido."
            );
        }

        if (
            !is_numeric($idUsuario) ||
            (int)$idUsuario <= 0
        ) {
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

        return $this->pacienteRepository->eliminar(
            (int)$id,
            (int)$idUsuario,
            trim($nombreUsuario),
            $version
        );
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

        if (strlen($termino) < 2) {
            return [];
        }

        return $this->pacienteRepository->buscarPorNombre($termino);
    }

    // Validar información del paciente
    private function validarPaciente(Paciente $paciente) {

        // Obtener y limpiar datos
        $ssn = trim($paciente->getSSN());
        $nombre = trim($paciente->getNombre());
        $primerApe = trim($paciente->getPrimerApe());
        $segundoApe = trim($paciente->getSegundoApe());
        $calle = trim($paciente->getCalle());
        $numero = trim($paciente->getNumero());
        $colonia = trim($paciente->getColonia());
        $codigoPostal = trim($paciente->getCodigoPostal());

        // Validar campos obligatorios
        $campos = [
            'SSN' => $ssn,
            'Nombre' => $nombre,
            'Primer_Ape' => $primerApe,
            'Segundo_Ape' => $segundoApe,
            'Calle' => $calle,
            'Numero' => $numero,
            'Colonia' => $colonia,
            'Codigo_Postal' => $codigoPostal
        ];

        foreach ($campos as $nombreCampo => $valor) {

            if ($valor === '') {
                throw new \InvalidArgumentException(
                    "El campo $nombreCampo es obligatorio."
                );
            }

        }

        // Validar SSN
        if (!preg_match('/^[0-9]{3}-[0-9]{3}-[0-9]{3}$/', $ssn)) {

            throw new \InvalidArgumentException(
                "El SSN debe contener 9 números con el formato XXX-XXX-XXX."
            );
        }

        // Validar nombre
        if (!preg_match('/^[\p{L}\s]+$/u', $nombre)) {

            throw new \InvalidArgumentException(
                "El nombre solo debe contener letras y espacios. No escribas números ni caracteres especiales."
            );
        }

        // Validar primer apellido
        if (!preg_match('/^[\p{L}\s]+$/u', $primerApe)) {

            throw new \InvalidArgumentException(
                "El primer apellido solo debe contener letras y espacios."
            );
        }

        // Validar segundo apellido
        if (!preg_match('/^[\p{L}\s]+$/u', $segundoApe)) {

            throw new \InvalidArgumentException(
                "El segundo apellido solo debe contener letras y espacios."
            );
        }

        // Validar edad
        $edad = $paciente->getEdad();

        if (
            filter_var($edad, FILTER_VALIDATE_INT) === false ||
            (int)$edad < 1 ||
            (int)$edad > 120
        ) {
            throw new \InvalidArgumentException(
                "La edad debe ser un número entero entre 1 y 120."
            );
        }

        // Validar calle
        if (!preg_match('/^[\p{L}\s]+$/u', $calle)) {

            throw new \InvalidArgumentException(
                "La calle debe contener letras y espacios. No se permiten números ni caracteres especiales."
            );
        }

        // Validar número del domicilio
        if (!preg_match('/^[0-9]+(?:-[a-zA-Z0-9]+| [a-zA-Z]+)?$/', $numero)) {
            throw new \InvalidArgumentException(
                "Formato incorrecto. Ejemplos: 14-A o 205 Bis."
            );
        }

        // Validar colonia
        if (!preg_match('/^[\p{L}\s.]+$/u', $colonia)) {

            throw new \InvalidArgumentException(
                "La colonia solo permite letras, espacios y puntos."
            );
        }

        // Validar código postal
        if (!preg_match('/^[0-9]{5}$/', $codigoPostal)) {

            throw new \InvalidArgumentException(
                "El código postal debe contener exactamente 5 números."
            );
        }

        // Validar longitudes máximas
        $longitudes = [
            'Nombre' => [$nombre, 50],
            'Primer_Ape' => [$primerApe, 50],
            'Segundo_Ape' => [$segundoApe, 50],
            'Calle' => [$calle, 100],
            'Numero' => [$numero, 10],
            'Colonia' => [$colonia, 50]
        ];

        foreach ($longitudes as $campo => $datos) {

            $valor = $datos[0];
            $maximo = $datos[1];

            if (mb_strlen($valor, 'UTF-8') > $maximo) {

                throw new \InvalidArgumentException(
                    "El campo $campo no debe superar los $maximo caracteres."
                );
            }
        }

        // Validar médico de cabecera (opcional)
        $idMedico = $paciente->getIdMedicoCabecera();

        if ($idMedico !== null && $idMedico !== '') {

            if (
                !is_numeric($idMedico) ||
                (int)$idMedico <= 0 ||
                (int)$idMedico != $idMedico
            ) {
                throw new \InvalidArgumentException(
                    "El médico de cabecera seleccionado no es válido."
                );
            }

            // Verificar que el médico exista
            $medico = $this->medicoRepository->buscarPorId(
                (int)$idMedico
            );

            if ($medico === null) {

                throw new \InvalidArgumentException(
                    "El médico de cabecera seleccionado no existe."
                );
            }
        }
    }

    private function validarVersion($version) {
        if (!ConcurrencyVersion::isValid($version)) {
            throw new \InvalidArgumentException(
                "La versión del paciente no es válida. Recarga e inténtalo de nuevo."
            );
        }
    }
}
