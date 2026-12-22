<?php

declare(strict_types=1);

namespace App\ShopQr;

use Composer\InstalledVersions;
use GdImage;

/**
 * Text on the PNG poster: wrapped to a width, centred, in DejaVu Sans, the
 * font the PDF poster prints with (shipped with dompdf, so nothing is added).
 * A word wider than the line is broken between letters, so no name ever runs
 * off the page.
 */
final class PosterText
{
    public const BOLD = 'DejaVuSans-Bold.ttf';

    public const REGULAR = 'DejaVuSans.ttf';

    /** Line height as a share of the font size, as the PDF's 1.2. */
    private const LEADING = 1.25;

    /**
     * The lines $text takes at $size pixels, at most $maxWidth wide each.
     *
     * @return list<string>
     */
    public function wrap(string $text, string $font, float $size, int $maxWidth): array
    {
        $lines = [];
        $line = '';

        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;

            if ($this->width($candidate, $font, $size) <= $maxWidth) {
                $line = $candidate;

                continue;
            }

            if ($line !== '') {
                $lines[] = $line;
            }

            $pieces = $this->breakWord($word, $font, $size, $maxWidth);
            $line = (string) array_pop($pieces);
            array_push($lines, ...$pieces);
        }

        return $line === '' ? $lines : [...$lines, $line];
    }

    /** The height a block of $lines lines takes at $size pixels. */
    public function blockHeight(int $lines, float $size): int
    {
        return (int) ceil($lines * $size * self::LEADING);
    }

    /**
     * Draws each line centred on $centreX from $top down; returns the y below the block.
     *
     * @param  list<string>  $lines
     */
    public function draw(GdImage $image, array $lines, string $font, float $size, int $colour, int $centreX, int $top): int
    {
        $lineHeight = $size * self::LEADING;
        // The baseline sits where the font's own ascent would put it inside the line.
        $baseline = $top + ($lineHeight - $size) / 2 + $size * 0.8;

        foreach ($lines as $index => $line) {
            $x = (int) round($centreX - $this->width($line, $font, $size) / 2);
            imagettftext($image, $this->points($size), 0, $x, (int) round($baseline + $index * $lineHeight), $colour, $this->path($font), $line);
        }

        return $top + $this->blockHeight(count($lines), $size);
    }

    private function width(string $text, string $font, float $size): int
    {
        $box = imagettfbbox($this->points($size), 0, $this->path($font), $text);

        return $box === false ? 0 : (int) (max($box[2], $box[4]) - min($box[0], $box[6]));
    }

    /**
     * A word too wide for a line, cut into pieces that each fit.
     *
     * @return list<string>
     */
    private function breakWord(string $word, string $font, float $size, int $maxWidth): array
    {
        $pieces = [];
        $piece = '';

        foreach (mb_str_split($word) as $letter) {
            if ($piece !== '' && $this->width($piece.$letter, $font, $size) > $maxWidth) {
                $pieces[] = $piece;
                $piece = '';
            }

            $piece .= $letter;
        }

        return [...$pieces, $piece];
    }

    /** GD sizes fonts in points at 96 dpi. */
    private function points(float $pixels): float
    {
        return $pixels * 0.75;
    }

    private function path(string $font): string
    {
        return InstalledVersions::getInstallPath('dompdf/dompdf').'/lib/fonts/'.$font;
    }
}
