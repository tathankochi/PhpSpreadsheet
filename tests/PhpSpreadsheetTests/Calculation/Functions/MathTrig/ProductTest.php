<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\MathTrig;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

class ProductTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerPRODUCT')]
    public function testPRODUCT(mixed $expectedResult, mixed ...$args): void
    {
        $sheet = $this->getSheet();
        $row = 0;
        foreach ($args as $arg) {
            ++$row;
            $sheet->getCell("A$row")->setValue($arg);
        }
        $sheet->getCell('B1')->setValue("=PRODUCT(A1:A$row)");
        $result = $sheet->getCell('B1')->getCalculatedValue();
        self::assertEqualsWithDelta($expectedResult, $result, 1E-12);
    }

    public static function providerPRODUCT(): array
    {
        return require 'tests/data/Calculation/MathTrig/PRODUCT.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerPRODUCTArguments')]
    public function testPRODUCTArguments(int|float|string $expectedResult, string $arguments, string $arrayReturnType): void
    {
        Calculation::getInstance($this->getSpreadsheet())->setInstanceArrayReturnType($arrayReturnType);
        $sheet = $this->getSheet();
        $sheet->fromArray([['text'], [2], [3], [true]], null, 'A1');
        $sheet->getCell('B1')->setValue("=PRODUCT($arguments)");
        self::assertSame($expectedResult, $sheet->getCell('B1')->getCalculatedValue());
    }

    public static function providerPRODUCTArguments(): array
    {
        $arguments = [
            'text and boolean in a range are ignored' => [6.0, 'A1:A4'],
            'text in a single cell is ignored' => [6.0, 'A1,A2,A3'],
            'boolean in a single cell is ignored' => [3.0, 'A4,A3'],
            'text and boolean in an array are ignored' => [2.0, '{1,"x",2,FALSE}'],
            'typed boolean is a number' => [2.0, 'TRUE,A2'],
            'typed numeric text is a number' => [6.0, '"3",A2'],
            'typed text is an error' => [ExcelError::VALUE(), '"x",A2'],
        ];
        $cases = [];
        foreach ([Calculation::RETURN_ARRAY_AS_VALUE, Calculation::RETURN_ARRAY_AS_ARRAY] as $arrayReturnType) {
            foreach ($arguments as $name => [$expectedResult, $argument]) {
                $cases["$name, $arrayReturnType"] = [$expectedResult, $argument, $arrayReturnType];
            }
        }

        return $cases;
    }

    public function testTextIsIgnoredBySubtotalAndDproduct(): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray([['name', 'value'], ['a', 2], ['a', 'x'], ['a', true], ['a', 5], ['b', 7]], null, 'A1');
        $sheet->fromArray([['name'], ['a']], null, 'D1');
        $sheet->getCell('F1')->setValue('=SUBTOTAL(6,B2:B6)');
        $sheet->getCell('F2')->setValue('=DPRODUCT(A1:B6,"value",D1:D2)');
        self::assertSame(70.0, $sheet->getCell('F1')->getCalculatedValue());
        self::assertSame(10.0, $sheet->getCell('F2')->getCalculatedValue());
    }
}
