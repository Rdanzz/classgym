<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\Report\CsvExporter;
use App\Services\Report\ReportFilter;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReportHelpersTest extends TestCase
{
    public static function formulaProvider(): array
    {
        return [
            ['=SUM(A1)', "'=SUM(A1)"],
            ['+62812', "'+62812"],
            ['-10', "'-10"],
            ['@cmd', "'@cmd"],
            ["\tTab", "'\tTab"],
            ['Yoga', 'Yoga'],
            ['', ''],
        ];
    }

    #[DataProvider('formulaProvider')]
    public function testCsvCellsStartingWithFormulaCharactersArePrefixed(string $value, string $expected): void
    {
        $this->assertSame($expected, (new CsvExporter())->sanitize($value));
    }

    public function testNumbersAreNotPrefixed(): void
    {
        $exporter = new CsvExporter();

        $this->assertSame('-5', $exporter->sanitize(-5));
        $this->assertSame('12.5', $exporter->sanitize(12.5));
    }

    public function testFilterDefaultsToLastSixMonths(): void
    {
        $filter = ReportFilter::fromInput(null, null, null, $this->today());

        $this->assertSame('2026-07-01', $filter->fromDate());
        $this->assertSame('2026-12-31', $filter->toDate());
        $this->assertSame(['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'], $filter->months());
        $this->assertNull($filter->categoryId);
    }

    public function testFilterSwapsReversedDatesAndRejectsInvalidInput(): void
    {
        $filter = ReportFilter::fromInput('2026-12-31', '2026-10-01', 'abc', $this->today());

        $this->assertSame('2026-10-01', $filter->fromDate());
        $this->assertSame('2026-12-31', $filter->toDate());
        $this->assertNull($filter->categoryId);

        $invalid = ReportFilter::fromInput('2026-02-30', "2026-12-01' OR 1=1", '3', $this->today());
        $this->assertSame('2026-07-01', $invalid->fromDate());
        $this->assertSame('2026-12-31', $invalid->toDate());
        $this->assertSame(3, $invalid->categoryId);
    }

    public function testFilterRangeIsCappedAtTwentyFourMonths(): void
    {
        $filter = ReportFilter::fromInput('2020-01-01', '2026-12-31', null, $this->today());

        $this->assertSame('2025-01-01', $filter->fromDate());
        $this->assertCount(24, $filter->months());
    }

    private function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-15', new DateTimeZone('Asia/Jakarta'));
    }
}
