<?php

namespace PhpOffice\PhpSpreadsheet\Calculation\LookupRef;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Exception;
use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Calculation\MathTrig\Helpers;
use PhpOffice\PhpSpreadsheet\Cell\AddressRange;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Validations;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class Offset
{
    /**
     * OFFSET.
     *
     * Returns a reference to a range that is a specified number of rows and columns from a cell or range of cells.
     * The reference that is returned can be a single cell or a range of cells. You can specify the number of rows and
     * the number of columns to be returned.
     *
     * Excel Function:
     *        =OFFSET(cellAddress, rows, cols, [height], [width])
     *
     * @param null|string $cellAddress The reference from which you want to base the offset.
     *                                     Reference must refer to a cell or range of adjacent cells;
     *                                     otherwise, OFFSET returns the #VALUE! error value.
     * @param mixed $rows The number of rows, up or down, that you want the upper-left cell to refer to.
     *                        Using 5 as the rows argument specifies that the upper-left cell in the
     *                        reference is five rows below reference. Rows can be positive (which means
     *                        below the starting reference) or negative (which means above the starting
     *                        reference).
     * @param mixed $columns The number of columns, to the left or right, that you want the upper-left cell
     *                           of the result to refer to. Using 5 as the cols argument specifies that the
     *                           upper-left cell in the reference is five columns to the right of reference.
     *                           Cols can be positive (which means to the right of the starting reference)
     *                           or negative (which means to the left of the starting reference).
     * @param mixed $height The height, in number of rows, that you want the returned reference to be.
     *                          If it is negative, the returned reference extends upwards.
     * @param mixed $width The width, in number of columns, that you want the returned reference to be.
     *                         If it is negative, the returned reference extends to the left.
     *
     * @return array<mixed>|string An array containing a cell or range of cells, or a string on error
     */
    public static function OFFSET(?string $cellAddress = null, mixed $rows = 0, mixed $columns = 0, mixed $height = null, mixed $width = null, ?Cell $cell = null): string|array
    {
        if ($cellAddress === null || $cellAddress === '') {
            return ExcelError::VALUE();
        }

        if (!is_object($cell)) {
            return ExcelError::REF();
        }

        try {
            $rows = self::validateInt($rows);
            $columns = self::validateInt($columns);
            $height = self::validateSize($height);
            $width = self::validateSize($width);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        $sheet = $cell->getParent()?->getParent(); // worksheet
        if ($sheet !== null) {
            $cellAddress = Validations::definedNameToCoordinate($cellAddress, $sheet);
        }

        [$cellAddress, $worksheet] = self::extractWorksheet($cellAddress, $cell);

        $startCell = $endCell = $cellAddress;
        if (strpos($cellAddress, ':')) {
            [$startCell, $endCell] = explode(':', $cellAddress);
        }
        [$startCellColumn, $startCellRow] = Coordinate::indexesFromString($startCell);
        [$endCellColumn, $endCellRow] = Coordinate::indexesFromString($endCell);

        [$startCellRow, $endCellRow] = self::moveAndResize($startCellRow, $endCellRow, $rows, $height);
        [$startCellColumn, $endCellColumn] = self::moveAndResize($startCellColumn, $endCellColumn, $columns, $width);

        if (
            $startCellRow <= 0
            || $startCellColumn <= 0
            || $endCellRow > AddressRange::MAX_ROW
            || $endCellColumn > AddressRange::MAX_COLUMN_INT
        ) {
            return ExcelError::REF();
        }

        $startCellColumn = Coordinate::stringFromColumnIndex($startCellColumn);
        $endCellColumn = Coordinate::stringFromColumnIndex($endCellColumn);

        $cellAddress = "{$startCellColumn}{$startCellRow}";
        if (($startCellColumn != $endCellColumn) || ($startCellRow != $endCellRow)) {
            $cellAddress .= ":{$endCellColumn}{$endCellRow}";
        }

        return self::extractRequiredCells($worksheet, $cellAddress);
    }

    /** @return mixed[] */
    private static function extractRequiredCells(?Worksheet $worksheet, string $cellAddress): array
    {
        return Calculation::getInstance($worksheet?->getParent())
            ->extractCellRange($cellAddress, $worksheet, false);
    }

    /** @return array{string, ?Worksheet} */
    private static function extractWorksheet(?string $cellAddress, Cell $cell): array
    {
        $cellAddress = self::assessCellAddress($cellAddress ?? '', $cell);

        $sheetName = '';
        if (str_contains($cellAddress, '!')) {
            [$sheetName, $cellAddress] = Worksheet::extractSheetTitle($cellAddress, true, true);
        }

        $worksheet = ($sheetName !== '')
            ? $cell->getWorksheet()->getParentOrThrow()->getSheetByName($sheetName)
            : $cell->getWorksheet();

        return [$cellAddress, $worksheet];
    }

    private static function assessCellAddress(string $cellAddress, Cell $cell): string
    {
        if (preg_match('/^' . Calculation::CALCULATION_REGEXP_DEFINEDNAME . '$/mui', $cellAddress) !== false) {
            $cellAddress = Functions::expandDefinedName($cellAddress, $cell);
        }

        return $cellAddress;
    }

    private static function validateInt(mixed $value): int
    {
        return (int) Helpers::validateNumericNullBool($value);
    }

    /**
     * Height or width, or null if it is omitted.
     */
    private static function validateSize(mixed $value): ?int
    {
        $value = Functions::flattenSingleValue($value);
        if ($value === null) {
            return null;
        }
        $value = self::validateInt($value);
        if ($value === 0) {
            throw new Exception(ExcelError::REF());
        }

        return $value;
    }

    /**
     * Move the first and last row (or column) of a range by an offset, and apply the new height (or width).
     *
     * @return array{int, int} new first and last row (or column)
     */
    private static function moveAndResize(int $first, int $last, int $offset, ?int $size): array
    {
        $first += $offset;
        if ($size === null) {
            return [$first, $last + $offset];
        }

        return ($size < 0) ? [$first + $size + 1, $first] : [$first, $first + $size - 1];
    }
}
