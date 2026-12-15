<?php

namespace Zan\DoctrineRestBundle\ExcelImport;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelTemplateImporter
{
    public function import(BaseExcelImportTemplate $template, Worksheet $worksheet, ExcelImportContext $importContext): void
    {
        $columns = $template->getColumns();
        $columnKeys = $columns->getKeys();

        // Early exit if there isn't at least one data row
        if (!$columnKeys || $worksheet->getHighestRow() < 2) {
            return;
        }

        // Formatting can extend through XFD. Bound both iterators before they create empty cells.
        $endColumn = Coordinate::stringFromColumnIndex(min(
            count($columnKeys),
            Coordinate::columnIndexFromString($worksheet->getHighestColumn())
        ));

        // Pass 1 - find the last row with a value in a template column.
        $lastRowIndex = 0;
        foreach ($worksheet->getRowIterator(2) as $row) {
            foreach ($row->getCellIterator('A', $endColumn) as $cell) {
                // Consider it a valid row if there's anything "non-empty" in the cell
                if (
                    $cell->getValue() !== null
                    && $cell->getValue() !== ''
                ) {
                    $lastRowIndex = $row->getRowIndex();
                    break;
                }
            }
        }

        // Pass 2 - Read data by iterating 1-based rows starting at row 2 (skip header row)
        foreach ($worksheet->getRowIterator(2) as $row) {
            // Stop iterating if we've hit the end of valid data (see pass 1 above)
            if ($row->getRowIndex() > $lastRowIndex) break;

            $cellIterator = $row->getCellIterator('A', $endColumn);
            // Iterate all cells regardless of whether they have values so we stay in sync with columns
            $cellIterator->setIterateOnlyExistingCells(false);

            $importContext->setCurrRowNumber($row->getRowIndex());

            $excelValues = [];
            $humanReadableValues = [];
            $colIdx = 0; // 0-based for working with the php columns array
            foreach ($cellIterator as $cell) {
                $templateColumn = $columns->get($columnKeys[$colIdx]);
                if (!$templateColumn) throw new \LogicException('Failed to resolve column ' . $columnKeys[$colIdx]);

                $excelValues[$templateColumn->getId()] = $cell->getValue();
                $humanReadableValues[$templateColumn->getId()] = $templateColumn->getHumanReadableValue($cell);

                $colIdx++;
            }

            $importContext->appendRawValues($excelValues);
            $importContext->appendHumanReadableValues($humanReadableValues);

            // Send the raw row to the template for processing
            $template->processRow($importContext, $excelValues);
        }
    }
}