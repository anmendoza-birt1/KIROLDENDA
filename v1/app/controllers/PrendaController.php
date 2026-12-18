<?php

namespace App\Controllers;

use App\Models\Prenda;
use App\Utils\CsvDataHandler;

class PrendaController
{
    private CsvDataHandler $dataHandler;

    public function __construct()
    {
        $this->dataHandler = new CsvDataHandler(CSV_PRENDAS);
    }

    public function getAllPrendas(): array
    {
        $prendas = $this->dataHandler->getAll();
        $data = array_map(
            static fn(Prenda $prenda): array => $prenda->toArray(),
            $prendas
        );

        return ['status' => 200, 'body' => $data];
    }

    public function getPrendaById(int|string $id): array
    {
        $parsed = $this->parseId($id);
        if (is_array($parsed)) {
            return $parsed;
        }

        $prenda = $this->dataHandler->findById($parsed);
        if ($prenda === null) {
            return [
                'status' => 404,
                'body' => ['error' => "No se encontró ninguna prenda con el id {$parsed}."]
            ];
        }

        return ['status' => 200, 'body' => $prenda->toArray()];
    }

    public function createPrenda(?array $data = null): array
    {
        $payload = $data ?? $this->getJsonBody();
        if (isset($payload['status'], $payload['body']) && count($payload) === 2 && is_int($payload['status'])) {
            return $payload;
        }

        $errors = $this->validate($payload, isUpdate: false);
        if ($errors !== []) {
            return [
                'status' => 400,
                'body' => ['error' => 'Datos de entrada no válidos.', 'errors' => $errors]
            ];
        }

        $nuevaPrenda = $this->dataHandler->create($payload);
        return ['status' => 201, 'body' => $nuevaPrenda->toArray()];
    }

    public function updatePrenda(int|string $id, ?array $data = null): array
    {
        $parsed = $this->parseId($id);
        if (is_array($parsed)) {
            return $parsed;
        }

        $payload = $data ?? $this->getJsonBody();
        if (isset($payload['status'], $payload['body']) && count($payload) === 2 && is_int($payload['status'])) {
            return $payload;
        }

        $errors = $this->validate($payload, isUpdate: true);
        if ($errors !== []) {
            return [
                'status' => 400,
                'body' => ['error' => 'Datos de actualización no válidos.', 'errors' => $errors]
            ];
        }

        $actualizada = $this->dataHandler->update($parsed, $payload);
        if ($actualizada === null) {
            return [
                'status' => 404,
                'body' => ['error' => "No se encontró ninguna prenda con el id {$parsed}."]
            ];
        }

        return ['status' => 200, 'body' => $actualizada->toArray()];
    }

    public function deletePrenda(int|string $id): array
    {
        $parsed = $this->parseId($id);
        if (is_array($parsed)) {
            return $parsed;
        }

        $eliminada = $this->dataHandler->delete($parsed);
        if (!$eliminada) {
            return [
                'status' => 404,
                'body' => ['error' => "No se encontró ninguna prenda con el id {$parsed}."]
            ];
        }

        return ['status' => 204, 'body' => null];
    }

    private function parseId(int|string $id): int|array
    {
        $idStr = (string) $id;
        if (!ctype_digit($idStr) || (int) $idStr <= 0) {
            return [
                'status' => 400,
                'body' => ['error' => 'El parámetro id debe ser un número entero positivo.']
            ];
        }

        return (int) $idStr;
    }

    private function getJsonBody(): array
    {
        $rawBody = file_get_contents('php://input');
        if ($rawBody === false || trim($rawBody) === '') {
            return [
                'status' => 400,
                'body' => ['error' => 'El cuerpo de la petición JSON no puede estar vacío.']
            ];
        }

        $decoded = json_decode($rawBody, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return [
                'status' => 400,
                'body' => ['error' => 'JSON malformado en el cuerpo de la petición.']
            ];
        }

        return $decoded;
    }

    /**
     * Valida campos obligatorios y tipos básicos de la entidad Prenda.
     *
     * @return array<string, string>
     */
    private function validate(array $data, bool $isUpdate): array
    {
        $errors = [];
        $requiredFields = ['nombre', 'categoria', 'talla', 'precio', 'stock'];

        if (!$isUpdate) {
            foreach ($requiredFields as $field) {
                if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
                    $errors[$field] = "El campo '{$field}' es obligatorio.";
                }
            }
        }

        if (isset($data['nombre']) && trim((string) $data['nombre']) === '') {
            $errors['nombre'] = 'El nombre no puede estar vacío.';
        }

        if (isset($data['categoria']) && trim((string) $data['categoria']) === '') {
            $errors['categoria'] = 'La categoría no puede estar vacía.';
        }

        if (isset($data['talla']) && trim((string) $data['talla']) === '') {
            $errors['talla'] = 'La talla no puede estar vacía.';
        }

        if (isset($data['precio']) && (!is_numeric($data['precio']) || (float) $data['precio'] < 0)) {
            $errors['precio'] = 'El precio debe ser un número mayor o igual a 0.';
        }

        if (isset($data['stock']) && (filter_var($data['stock'], FILTER_VALIDATE_INT) === false || (int) $data['stock'] < 0)) {
            $errors['stock'] = 'El stock debe ser un número entero mayor o igual a 0.';
        }

        if (isset($data['activa']) && filter_var($data['activa'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === null) {
            $errors['activa'] = 'El campo activa debe ser booleano (true/false o 1/0).';
        }

        return $errors;
    }
}