<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation;

use PhpOffice\PhpSpreadsheet\Calculation\Exception as CalcExp;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

class MissingArgumentsTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerMissingArguments')]
    public function testMissingArguments(mixed $expected, string $formula): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('A1')->setValue($formula);
        $sheet->getCell('B1')->setValue(1);

        try {
            self::assertSame($expected, $sheet->getCell('A1')->getCalculatedValue());
        } catch (CalcExp $e) {
            self::assertSame('exception', $expected);
        }

        $spreadsheet->disconnectWorksheets();
    }

    public static function providerMissingArguments(): array
    {
        return [
            'argument missing at end' => [0, '=min(3,2,)'],
            'argument missing at beginning' => [0, '=mina(,3,2)'],
            'argument missing in middle' => [0, '=min(3,,2)'],
            'missing argument is not result' => [-2, '=min(3,-2,)'],
            'max with missing argument' => [0, '=max(-3,-2,)'],
            'maxa with missing argument' => [0, '=maxa(-3,-2,)'],
            'max with null cell' => [-2, '=max(-3,-2,Z1)'],
            'min with null cell' => [2, '=min(3,2,Z1)'],
            'product ignores null argument' => [6.0, '=product(3,2,)'],
            'embedded function' => [5, '=sum(3,2,min(3,2,))'],
            'unaffected embedded function' => [8, '=sum(3,2,max(3,2,))'],
            'if true missing at end' => [0, '=if(b1=1,min(3,2,),product(3,2,))'],
            'if false missing at end' => [6.0, '=if(b1=2,min(3,2,),product(3,2,))'],
            'if true missing in middle' => [0, '=if(b1=1,min(3,,2),product(3,,2))'],
            'if false missing in middle' => [6.0, '=if(b1=2,min(3,,2),product(3,,2))'],
            'if true missing at beginning' => [0, '=if(b1=1,min(,3,2),product(,3,2))'],
            'if false missing at beginning' => [6.0, '=if(b1=2,min(,3,2),product(,3,2))'],
            'if true nothing missing' => [2, '=if(b1=1,min(3,2),product(3,2))'],
            'if false nothing missing' => [6.0, '=if(b1=2,min(3,2),product(3,2))'],
            'if true empty arg' => [0, '=if(b1=1,)'],
            'if true omitted args' => ['exception', '=if(b1=1)'],
            'if true missing arg' => [0, '=if(b1=1,,6)'],
            'if false missing arg' => [0, '=if(b1=2,6,)'],
            'if false omitted arg' => [false, '=if(b1=2,6)'],
            'multiple ifs and omissions' => [0, '=IF(0<9,,IF(0=0,,1))'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerEmptyArgument')]
    public function testEmptyArgument(int|float $expected, string $formula): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[1, 2, 5, 9, 7], [2, 4, 3, 0, 6], [5, 0, 4]], null, 'B1', true);
        $sheet->getCell('A1')->setValue($formula);
        self::assertEqualsWithDelta($expected, $sheet->getCell('A1')->getCalculatedValue(), 1.0E-8);
        $spreadsheet->disconnectWorksheets();
    }

    public static function providerEmptyArgument(): array
    {
        return [
            'VLOOKUP finds an exact match' => [4, '=VLOOKUP(2,B1:C3,2,)'],
            'HLOOKUP finds an exact match in an unsorted row' => [6, '=HLOOKUP(7,B1:F2,2,)'],
            'MATCH finds an exact match in an unsorted row' => [4, '=MATCH(9,B1:F1,)'],
            'MATCH looks for 0' => [3, '=MATCH(,C1:C3,)'],
            'RANK is descending' => [1, '=RANK(5,B1:B3,)'],
            'RANK.EQ is descending' => [3, '=RANK.EQ(1,B1:B3,)'],
            'RANK of 0' => [1, '=RANK(,C1:C3,1)'],
            'SORT is ascending' => [3, '=INDEX(SORT(D1:D3,1,),1)'],
            'XIRR starts from its default guess' => [0.282487112, '=XIRR({-10,5,7},{40000,40100,40400},)'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerEmptyArgumentError')]
    public function testEmptyArgumentError(string $expected, string $formula): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[1, 2, 5, 9, 7], [2, 4, 3, 0, 6], [5, 0, 4]], null, 'B1', true);
        $sheet->getCell('A1')->setValue($formula);
        self::assertSame($expected, $sheet->getCell('A1')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }

    public static function providerEmptyArgumentError(): array
    {
        return [
            'VLOOKUP has no exact match' => [ExcelError::NA(), '=VLOOKUP(4,B1:C3,2,)'],
            'HLOOKUP has no exact match' => [ExcelError::NA(), '=HLOOKUP(4,B1:F2,2,)'],
            'MATCH has no exact match' => [ExcelError::NA(), '=MATCH(4,B1:B3,)'],
            'RANK of a number that is not in the list' => [ExcelError::NA(), '=RANK(4,B1:B3,)'],
            'VLOOKUP without a column number' => [ExcelError::VALUE(), '=VLOOKUP(2,B1:C3,,FALSE)'],
        ];
    }
}
