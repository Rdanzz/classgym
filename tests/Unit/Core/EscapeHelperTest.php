<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use stdClass;

final class EscapeHelperTest extends TestCase
{
    public function testEscapesHtmlSpecialCharacters(): void
    {
        $this->assertSame(
            '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;',
            e('<script>alert("x")</script>'),
        );
    }

    public function testEscapesSingleQuotesForAttributes(): void
    {
        $this->assertSame('&apos; onmouseover=&apos;alert(1)', e("' onmouseover='alert(1)"));
    }

    public function testReturnsEmptyStringForNullArraysAndPlainObjects(): void
    {
        $this->assertSame('', e(null));
        $this->assertSame('', e(['<b>']));
        $this->assertSame('', e(new stdClass()));
    }

    public function testCastsScalars(): void
    {
        $this->assertSame('42', e(42));
    }

    public function testSubstitutesInvalidUtf8InsteadOfReturningEmpty(): void
    {
        $this->assertNotSame('', e("abc\xC3\x28"));
    }
}
