<?php

declare(strict_types=1);

namespace Insef\Excel;

use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

/**
 * Lee todas las pestañas de un .xlsx como valores crudos.
 * Conserva los renglones vacíos para que los números de renglón coincidan con Excel.
 */
final class WorkbookReader
{
    /**
     * @return array<string,list<list<mixed>>> nombre de pestaña => renglones (índice 0 = renglón 1 de Excel)
     */
    public function read(string $path, int $maxRowsPerSheet): array
    {
        if (!is_file($path) || filesize($path) === 0) {
            throw new RuntimeException('El archivo está vacío o no existe.');
        }
        $zipCheck = @fopen($path, 'rb');
        $magic = $zipCheck ? fread($zipCheck, 4) : '';
        if ($zipCheck) {
            fclose($zipCheck);
        }
        if ($magic !== "PK\x03\x04") {
            throw new RuntimeException('El archivo no es un libro de Excel (.xlsx) válido.');
        }

        $options = new Options();
        $options->SHOULD_FORMAT_DATES = false;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($options);
        $reader->open($path);

        $sheets = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $rows = [];
                foreach ($sheet->getRowIterator() as $row) {
                    // Para fórmulas se usa el resultado guardado en el archivo (lo que Excel muestra).
                    $rows[] = array_map(
                        static fn ($cell) => $cell instanceof FormulaCell ? $cell->getComputedValue() : $cell->getValue(),
                        $row->getCells()
                    );
                    if (count($rows) > $maxRowsPerSheet + 1) {
                        throw new RuntimeException('La pestaña "' . $sheet->getName() . '" excede el límite de renglones.');
                    }
                }
                // Renglones vacíos al final (formato sin datos) no cuentan.
                while ($rows !== [] && self::isEmptyRow($rows[array_key_last($rows)])) {
                    array_pop($rows);
                }
                $sheets[$sheet->getName()] = $rows;
            }
        } finally {
            $reader->close();
        }
        return $sheets;
    }

    /** @param list<mixed> $row */
    private static function isEmptyRow(array $row): bool
    {
        foreach ($row as $v) {
            if ($v !== null && !(is_string($v) && trim($v) === '')) {
                return false;
            }
        }
        return true;
    }
}
