<?php

namespace App\Support;

class Code128Barcode
{
    private const CODE_C = 99;

    private const CODE_B = 100;

    private const START_B = 104;

    private const START_C = 105;

    private const STOP = 106;

    /**
     * Pola lebar batang-ruang standar Code 128 (indeks 0..106).
     *
     * @var array<int, list<int>>
     */
    private const PATTERNS = [
        [2, 1, 2, 2, 2, 2], [2, 2, 2, 1, 2, 2], [2, 2, 2, 2, 2, 1], [1, 2, 1, 2, 2, 3], [1, 2, 1, 3, 2, 2],
        [1, 3, 1, 2, 2, 2], [1, 2, 2, 2, 1, 3], [1, 2, 2, 3, 1, 2], [1, 3, 2, 2, 1, 2], [2, 2, 1, 2, 1, 3],
        [2, 2, 1, 3, 1, 2], [2, 3, 1, 2, 1, 2], [1, 1, 2, 2, 3, 2], [1, 2, 2, 1, 3, 2], [1, 2, 2, 2, 3, 1],
        [1, 1, 3, 2, 2, 2], [1, 2, 3, 1, 2, 2], [1, 2, 3, 2, 2, 1], [2, 2, 3, 2, 1, 1], [2, 2, 1, 1, 3, 2],
        [2, 2, 1, 2, 3, 1], [2, 1, 3, 2, 1, 2], [2, 2, 3, 1, 1, 2], [3, 1, 2, 1, 3, 1], [3, 1, 1, 2, 2, 2],
        [3, 2, 1, 1, 2, 2], [3, 2, 1, 2, 2, 1], [3, 1, 2, 2, 1, 2], [3, 2, 2, 1, 1, 2], [3, 2, 2, 2, 1, 1],
        [2, 1, 2, 1, 2, 3], [2, 1, 2, 3, 2, 1], [2, 3, 2, 1, 2, 1], [1, 1, 1, 3, 2, 3], [1, 3, 1, 1, 2, 3],
        [1, 3, 1, 3, 2, 1], [1, 1, 2, 3, 1, 3], [1, 3, 2, 1, 1, 3], [1, 3, 2, 3, 1, 1], [2, 1, 1, 3, 1, 3],
        [2, 3, 1, 1, 1, 3], [2, 3, 1, 3, 1, 1], [1, 1, 2, 1, 3, 3], [1, 1, 2, 3, 3, 1], [1, 3, 2, 1, 3, 1],
        [1, 1, 3, 1, 2, 3], [1, 1, 3, 3, 2, 1], [1, 3, 3, 1, 2, 1], [3, 1, 3, 1, 2, 1], [2, 1, 1, 3, 3, 1],
        [2, 3, 1, 1, 3, 1], [2, 1, 3, 1, 1, 3], [2, 1, 3, 3, 1, 1], [2, 1, 3, 1, 3, 1], [3, 1, 1, 1, 2, 3],
        [3, 1, 1, 3, 2, 1], [3, 3, 1, 1, 2, 1], [3, 1, 2, 1, 1, 3], [3, 1, 2, 3, 1, 1], [3, 3, 2, 1, 1, 1],
        [3, 1, 4, 1, 1, 1], [2, 2, 1, 4, 1, 1], [4, 3, 1, 1, 1, 1], [1, 1, 1, 2, 2, 4], [1, 1, 1, 4, 2, 2],
        [1, 2, 1, 1, 2, 4], [1, 2, 1, 4, 2, 1], [1, 4, 1, 1, 2, 2], [1, 4, 1, 2, 2, 1], [1, 1, 2, 2, 1, 4],
        [1, 1, 2, 4, 1, 2], [1, 2, 2, 1, 1, 4], [1, 2, 2, 4, 1, 1], [1, 4, 2, 1, 1, 2], [1, 4, 2, 2, 1, 1],
        [2, 4, 1, 2, 1, 1], [2, 2, 1, 1, 1, 4], [4, 1, 3, 1, 1, 1], [2, 4, 1, 1, 1, 2], [1, 3, 4, 1, 1, 1],
        [1, 1, 1, 2, 4, 2], [1, 2, 1, 1, 4, 2], [1, 2, 1, 2, 4, 1], [1, 1, 4, 2, 1, 2], [1, 2, 4, 1, 1, 2],
        [1, 2, 4, 2, 1, 1], [4, 1, 1, 2, 1, 2], [4, 2, 1, 1, 1, 2], [4, 2, 1, 2, 1, 1], [2, 1, 2, 1, 4, 1],
        [2, 1, 4, 1, 2, 1], [4, 1, 2, 1, 2, 1], [1, 1, 1, 1, 4, 3], [1, 1, 1, 3, 4, 1], [1, 3, 1, 1, 4, 1],
        [1, 1, 4, 1, 1, 3], [1, 1, 4, 3, 1, 1], [4, 1, 1, 1, 1, 3], [4, 1, 1, 3, 1, 1], [1, 1, 3, 1, 4, 1],
        [1, 1, 4, 1, 3, 1], [3, 1, 1, 1, 4, 1], [4, 1, 1, 1, 3, 1], [2, 1, 1, 4, 1, 2], [2, 1, 1, 2, 1, 4],
        [2, 1, 1, 2, 3, 2], [2, 3, 3, 1, 1, 1, 2],
    ];

    /**
     * Render barcode 1D Code 128 sebagai inline SVG yang aman dipindai alat scan.
     */
    public static function svg(string $value, int $moduleWidth = 2, int $barHeight = 68, bool $showText = true): string
    {
        $sanitized = self::sanitize($value);

        if ($sanitized === '') {
            return '';
        }

        $codes = self::encodeCodes($sanitized);
        $quietZone = 10 * $moduleWidth;
        $topPad = 6;
        $bottomPad = $showText ? 20 : 6;

        $totalModules = 0;

        foreach ($codes as $code) {
            $totalModules += array_sum(self::PATTERNS[$code]);
        }

        $barcodeWidth = $totalModules * $moduleWidth;
        $svgWidth = $barcodeWidth + ($quietZone * 2);
        $svgHeight = $barHeight + $topPad + $bottomPad;

        $path = '';
        $cursorX = $quietZone;

        foreach ($codes as $code) {
            $isBar = true;

            foreach (self::PATTERNS[$code] as $units) {
                $width = $units * $moduleWidth;

                if ($isBar) {
                    $path .= "M{$cursorX} {$topPad}h{$width}v{$barHeight}h-{$width}z";
                }

                $cursorX += $width;
                $isBar = ! $isBar;
            }
        }

        $escaped = htmlspecialchars($sanitized, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $textElement = '';

        if ($showText) {
            $textX = $svgWidth / 2;
            $textY = $topPad + $barHeight + 14;
            $textElement = "<text x=\"{$textX}\" y=\"{$textY}\" text-anchor=\"middle\" font-family=\"'Courier New', ui-monospace, monospace\" font-size=\"12\" font-weight=\"700\" letter-spacing=\"0.8\" fill=\"#0f172a\">{$escaped}</text>";
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$svgWidth} {$svgHeight}\" role=\"img\" aria-label=\"Barcode {$escaped}\" shape-rendering=\"crispEdges\">"
            ."<rect x=\"0\" y=\"0\" width=\"{$svgWidth}\" height=\"{$svgHeight}\" fill=\"#ffffff\"/>"
            ."<path d=\"{$path}\" fill=\"#000000\"/>"
            .$textElement
            .'</svg>';
    }

    /**
     * Hitung daftar kode simbol Code 128 termasuk start, checksum mod-103, dan stop.
     *
     * @return list<int>
     */
    public static function encodeCodes(string $value): array
    {
        $sanitized = self::sanitize($value);

        if ($sanitized === '') {
            return [];
        }

        $length = strlen($sanitized);
        $index = 0;

        $leadingDigits = self::countDigitsFrom($sanitized, 0);
        $inCodeC = $leadingDigits >= 4 || ($length === 2 && $leadingDigits === 2);
        $codes = [$inCodeC ? self::START_C : self::START_B];

        while ($index < $length) {
            if ($inCodeC) {
                if ($index + 1 < $length && self::isDigit($sanitized[$index]) && self::isDigit($sanitized[$index + 1])) {
                    $codes[] = (int) substr($sanitized, $index, 2);
                    $index += 2;

                    continue;
                }

                $codes[] = self::CODE_B;
                $inCodeC = false;

                continue;
            }

            $digitRun = self::countDigitsFrom($sanitized, $index);

            if ($digitRun >= 4) {
                if (($digitRun % 2) === 1) {
                    $codes[] = ord($sanitized[$index]) - 32;
                    $index++;
                }

                $codes[] = self::CODE_C;
                $inCodeC = true;

                continue;
            }

            $codes[] = ord($sanitized[$index]) - 32;
            $index++;
        }

        $checksum = $codes[0];
        $symbolCount = count($codes);

        for ($position = 1; $position < $symbolCount; $position++) {
            $checksum += $position * $codes[$position];
        }

        $codes[] = $checksum % 103;
        $codes[] = self::STOP;

        return $codes;
    }

    private static function sanitize(string $value): string
    {
        $trimmed = trim($value);

        if ($trimmed === '') {
            return '';
        }

        return preg_replace('/[^\x20-\x7E]/', '', $trimmed) ?? '';
    }

    private static function countDigitsFrom(string $value, int $offset): int
    {
        $length = strlen($value);
        $count = 0;

        while ($offset + $count < $length && self::isDigit($value[$offset + $count])) {
            $count++;
        }

        return $count;
    }

    private static function isDigit(string $char): bool
    {
        return $char >= '0' && $char <= '9';
    }
}
