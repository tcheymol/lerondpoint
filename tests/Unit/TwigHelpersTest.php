<?php

namespace App\Tests\Unit;

use App\Twig\AutolinkExtension;
use App\Twig\Runtime\StringCheckExtensionRuntime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TwigHelpersTest extends TestCase
{
    public function testAutolinkEscapesHtmlAndLinksUrls(): void
    {
        $html = new AutolinkExtension()->autolink("<b>Voir</b> https://example.com/a?b=1\nfin");

        $this->assertStringContainsString('&lt;b&gt;Voir&lt;/b&gt;', $html);
        $this->assertStringContainsString('<a href="https://example.com/a?b=1" class="text-dark" target="_blank" rel="noopener noreferrer">', $html);
        $this->assertStringContainsString("<br />\nfin", $html);
    }

    public function testAutolinkDoesNotLinkJavascriptUrls(): void
    {
        $this->assertStringNotContainsString('<a ', new AutolinkExtension()->autolink('javascript:alert(1)'));
    }

    public function testAutolinkOfEmptyText(): void
    {
        $this->assertSame('', new AutolinkExtension()->autolink(null));
        $this->assertSame('', new AutolinkExtension()->autolink(''));
    }

    #[DataProvider('stringChecks')]
    public function testStringChecks(?string $value, bool $isEmail, bool $isUrl): void
    {
        $runtime = new StringCheckExtensionRuntime();

        $this->assertSame($isEmail, $runtime->isEmail($value));
        $this->assertSame($isUrl, $runtime->isUrl($value));
    }

    /** @return iterable<array{?string, bool, bool}> */
    public static function stringChecks(): iterable
    {
        yield [null, false, false];
        yield ['', false, false];
        yield ['a@example.com', true, false];
        yield ['https://example.com', false, true];
        yield ['not a url', false, false];
    }
}
