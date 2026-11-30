<?php

declare(strict_types=1);

namespace Tests\Unit\Helpers;

use DateTimeImmutable;
use DateTimeZone;
use Tests\Support\TestCase;

final class FormatHelpersTest extends TestCase
{
    public function testFormatsRupiahWithThousandSeparators(): void
    {
        $this->assertSame('Rp 250.000', format_rupiah(250000));
        $this->assertSame('Rp 1.530.000', format_rupiah('1530000'));
        $this->assertSame('Rp 0', format_rupiah(null));
    }

    public function testFormatsIndonesianLongDate(): void
    {
        $this->assertSame('Senin, 05 Januari 2026', format_date('2026-01-05'));
        $this->assertSame('Sabtu, 28 November 2026', format_date(new DateTimeImmutable('2026-11-28 23:59', new DateTimeZone('Asia/Jakarta'))));
    }

    public function testFormatsDateTimeWithTimezoneSuffix(): void
    {
        $this->assertSame('Senin, 05 Januari 2026 07:00 WIB', format_datetime('2026-01-05 07:00:00'));
    }

    public function testFormatsTimeAndShortDate(): void
    {
        $this->assertSame('18:30', format_time('2026-01-05 18:30:00'));
        $this->assertSame('05 Jan 2026', format_short_date('2026-01-05'));
    }

    public function testEmptyValuesProduceEmptyStrings(): void
    {
        $this->assertSame('', format_date(null));
        $this->assertSame('', format_datetime(''));
    }

    public function testClassListKeepsTruthyConditionalClasses(): void
    {
        $this->assertSame('base active', class_list(['base', 'active' => true, 'hidden' => false, '']));
    }

    public function testHtmlAttributesEscapeValuesAndSkipInvalidNames(): void
    {
        $rendered = html_attributes([
            'data-confirm' => '"><script>alert(1)</script>',
            'disabled' => true,
            'hidden' => false,
            'aria-label' => null,
            'onclick="x"' => 'alert(1)',
        ]);

        $this->assertSame('data-confirm="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;" disabled', $rendered);
    }

    public function testIconRejectsUnsafeNames(): void
    {
        $this->assertSame('', icon('x"><script>'));
        $this->assertStringContainsString('sprite.svg', icon('calendar'));
        $this->assertStringContainsString('#calendar"', icon('calendar'));
    }
}
