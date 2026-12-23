<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\MathTrig;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

class SumSqTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerSUMSQ')]
    public function testSUMSQ(mixed $expectedResult, mixed ...$args): void
    {
        $this->mightHaveException($expectedResult);
        $maxRow = 0;
        $funcArg = '';
        $sheet = $this->getSheet();
        foreach ($args as $arg) {
            ++$maxRow;
            $funcArg = "A1:A$maxRow";
            if ($arg !== null) {
                $sheet->getCell("A$maxRow")->setValue($arg);
            }
        }
        $sheet->getCell('B1')->setValue("=SUMSQ($funcArg)");
        $result = $sheet->getCell('B1')->getCalculatedValue();
        self::assertEqualsWithDelta($expectedResult, $result, 1E-12);
    }

    public static function providerSUMSQ(): array
    {
        return require 'tests/data/Calculation/MathTrig/SUMSQ.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerSUMSQArguments')]
    public function testSUMSQArguments(int|float|string $expectedResult, string $arguments, string $arrayReturnType): void
    {
        Calculation::getInstance($this->getSpreadsheet())->setInstanceArrayReturnType($arrayReturnType);
        $sheet = $this->getSheet();
        $sheet->fromArray([['text'], [2], [3], [true]], null, 'A1');
        $sheet->getCell('B1')->setValue("=SUMSQ($arguments)");
        self::assertSame($expectedResult, $sheet->getCell('B1')->getCalculatedValue());
    }

    public static function providerSUMSQArguments(): array
    {
        $arguments = [
            'text and boolean in a range are ignored' => [13, 'A1:A4'],
            'text in a single cell is ignored' => [13, 'A1,A2,A3'],
            'boolean in a single cell is ignored' => [9, 'A4,A3'],
            'text and boolean in an array are ignored' => [5, '{1,"x",2,FALSE}'],
            'typed boolean is a number' => [5, 'TRUE,A2'],
            'typed numeric text is a number' => [13, '"3",A2'],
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
}
