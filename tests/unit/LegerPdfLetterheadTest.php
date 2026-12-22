<?php

// 🎯 Standar Skill Diterapkan: test-case-writing

use App\Libraries\LegerPdfLetterhead;
use PHPUnit\Framework\TestCase;

final class LegerPdfLetterheadTest extends TestCase
{
    private function png(int $width, int $height): string
    {
        $chunk = static fn (string $type, string $data): string =>
            pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        $png = "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 0, 0, 0, 0))
            . $chunk('IDAT', gzcompress(str_repeat("\0" . str_repeat("\xff", $width), $height)))
            . $chunk('IEND', '');

        return 'data:image/png;base64,' . base64_encode($png);
    }

    public function testNormalLetterheadKeepsItsAspectRatio(): void
    {
        $source = $this->png(1999, 238);
        $result = LegerPdfLetterhead::prepare($source);

        self::assertNotNull($result);
        self::assertSame($source, $result['src']);
        self::assertSame(281.0, $result['widthMm']);
        self::assertEqualsWithDelta(281 * 238 / 1999, $result['heightMm'], 0.001);
    }

    public function testTallLetterheadIsLimitedWithoutStretching(): void
    {
        $result = LegerPdfLetterhead::prepare($this->png(400, 150));

        self::assertNotNull($result);
        self::assertEqualsWithDelta(33.5, $result['heightMm'], 0.001);
        self::assertEqualsWithDelta(33.5 * 400 / 150, $result['widthMm'], 0.001);
    }

    public function testInvalidOrPlaceholderImagesUseTextFallback(): void
    {
        foreach ([null, '', 'data:image/png;base64,invalid!', 'data:image/png;base64,' . base64_encode('not an image'),
                  $this->png(8, 8), $this->png(200, 200), $this->png(100, 200)] as $source) {
            self::assertNull(LegerPdfLetterhead::prepare($source));
        }
    }
}
