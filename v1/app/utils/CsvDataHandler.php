<?php

namespace App\Utils;

use App\Models\Prenda;

class CsvDataHandler
{
    public static function readPrendas(): array
    {
        $handle = fopen(CSV_PRENDAS, mode: 'r');

        if ($handle === false) {
            die('Failed to open the file.');
        }

        $headers = fgetcsv(stream: $handle, length: 0, separator: ',', enclosure: '"', escape: '\\');

        $prendas = [];

       while (($row = fgetcsv(stream: $handle, length: 0, separator: ',', enclosure: '"', escape: '\\')) !== false) {
            if ($row === [null] || $row === false || count($row) !== count($headers)) {
                continue;
            }

            $data = array_combine(keys: $headers, values: $row);
            $prendas[] = new Prenda(
                id: (int) $data['id'],
                nombre: $data['nombre'],
                categoria: $data['categoria'],
                talla: $data['talla'],
                precio: (int) $data['precio'],
                stock: (int) $data['stock']
            );
        }

        fclose(stream: $handle);

        return $prendas;
    }

    public static function writePrenda(array $prenda): void
    {
        $handle = fopen(CSV_PRENDAS, 'a');

        if ($handle === false) {
            die('Failed to open the file.');
        }

        fputcsv($handle, $prenda, separator: ',', enclosure: '"', escape: '\\');

        fclose($handle);
    }

    /** @return Prenda[] */
    public function getAll(): array
    {
        return self::readPrendas();
    }

    public function findById(int $id): ?Prenda
    {
        foreach (self::readPrendas() as $prenda) {
            if ($this->extractId($prenda) === $id) {
                return $prenda;
            }
        }

        return null;
    }

    public function create(array $data): Prenda
    {
        $prendas = self::readPrendas();
        $maxId = 0;

        foreach ($prendas as $prenda) {
            $currentId = $this->extractId($prenda);
            if ($currentId > $maxId) {
                $maxId = $currentId;
            }
        }

        $nextId = $maxId + 1;
        $nuevaPrenda = new Prenda(
            id: $nextId,
            nombre: (string) $data['nombre'],
            categoria: (string) $data['categoria'],
            talla: (string) $data['talla'],
            precio: (int) $data['precio'],
            stock: (int) $data['stock']
        );

        self::writePrenda([
            $nuevaPrenda->getId(),
            $nuevaPrenda->getNombre(),
            $nuevaPrenda->getCategoria(),
            $nuevaPrenda->getTalla(),
            $nuevaPrenda->getPrecio(),
            $nuevaPrenda->getStock(),
        ]);

        return $nuevaPrenda;
    }

    public function update(int $id, array $data): ?Prenda
    {
        $prendas = self::readPrendas();
        $actualizada = null;
        $listaFinal = [];

        foreach ($prendas as $prenda) {
            if ($this->extractId($prenda) === $id) {
                $actualizada = new Prenda(
                    id: $id,
                    nombre: isset($data['nombre']) ? (string) $data['nombre'] : $prenda->getNombre(),
                    categoria: isset($data['categoria']) ? (string) $data['categoria'] : $prenda->getCategoria(),
                    talla: isset($data['talla']) ? (string) $data['talla'] : $prenda->getTalla(),
                    precio: isset($data['precio']) ? (int) $data['precio'] : $prenda->getPrecio(),
                    stock: isset($data['stock']) ? (int) $data['stock'] : $prenda->getStock()
                );
                $listaFinal[] = $actualizada;
            } else {
                $listaFinal[] = $prenda;
            }
        }

        if ($actualizada === null) {
            return null;
        }

        $this->rewriteCsv($listaFinal);

        return $actualizada;
    }

    public function delete(int $id): bool
    {
        $prendas = self::readPrendas();
        $filtradas = array_values(array_filter(
            $prendas,
            fn(Prenda $prenda): bool => $this->extractId($prenda) !== $id
        ));

        if (count($filtradas) === count($prendas)) {
            return false;
        }

        $this->rewriteCsv($filtradas);

        return true;
    }

    private function extractId(Prenda $prenda): int
    {
        if (method_exists($prenda, 'getId')) {
            return (int) $prenda->getId();
        }

        return (int) $prenda->id;
    }

    /** @param Prenda[] $prendas */
    private function rewriteCsv(array $prendas): void
    {
        $handle = fopen(CSV_PRENDAS, 'w');

        if ($handle === false) {
            die('Failed to open the file.');
        }

        fputcsv($handle, ['id', 'nombre', 'categoria', 'talla', 'precio', 'stock'], separator: ',', enclosure: '"', escape: '\\');

        foreach ($prendas as $prenda) {
            fputcsv($handle, [
                $prenda->getId(),
                $prenda->getNombre(),
                $prenda->getCategoria(),
                $prenda->getTalla(),
                $prenda->getPrecio(),
                $prenda->getStock(),
            ]);
        }

        fclose($handle);
    }
}