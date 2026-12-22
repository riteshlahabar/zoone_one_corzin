<?php

declare(strict_types=1);

namespace App\ShopQr;

use GdImage;

/**
 * The shop QR poster as one portrait PNG on white, laid out like the A4 PDF:
 * logo (else the marketplace name), store name, code, scan line, link.
 *
 * Sizes are the PDF's CSS pixels times the ratio of the code's real width to
 * its 150 mm on paper, so the two look alike. The code is copied pixel for
 * pixel from QrPng, never resized, so its modules stay whole and sharp.
 */
final class PosterPng
{
    /** The PDF's measures in CSS pixels (1 mm = 3.78 px). */
    private const PDF_QR = 567;

    private const PAGE_MARGIN = 53;

    private const LOGO_HEIGHT = 98;

    private const MARKETPLACE_SIZE = 28;

    private const NAME_ABOVE = 30;

    private const NAME_BELOW = 19;

    private const SCAN_ABOVE = 30;

    private const SCAN_BELOW = 11;

    private const SCAN_SIZE = 22;

    private const LINK_SIZE = 15;

    /** A name taking more lines than this steps down until it fits, to MIN_NAME_SIZE. */
    private const MAX_NAME_LINES = 3;

    private const MIN_NAME_SIZE = 10;

    private const INK = 0x111827;

    private const LINK_INK = 0x374151;

    private const QR_BORDER = 0xD1D5DB;

    public function __construct(
        private readonly QrPng $qr,
        private readonly PosterLogo $logo,
        private readonly PosterText $text,
    ) {}

    /** PNG bytes, made on request and kept nowhere. */
    public function render(PosterContent $content): string
    {
        $code = imagecreatefromstring($this->qr->render($content->linkUrl));
        $side = imagesx($code);
        $scale = $side / self::PDF_QR;
        $margin = (int) round(self::PAGE_MARGIN * $scale);
        $width = $side + 2 * $margin;

        [$header, $headerHeight] = $this->header($content, $scale, $side);
        [$name, $nameSize] = $this->name($content, $scale, $side);
        $scan = $this->text->wrap($content->scanLine(), PosterText::BOLD, self::SCAN_SIZE * $scale, $side);
        $link = $this->text->wrap($content->linkLabel, PosterText::REGULAR, self::LINK_SIZE * $scale, $side);

        $height = $margin + $headerHeight
            + (int) round((self::NAME_ABOVE + self::NAME_BELOW) * $scale) + $this->text->blockHeight(count($name), $nameSize)
            + $side + 2
            + (int) round((self::SCAN_ABOVE + self::SCAN_BELOW) * $scale)
            + $this->text->blockHeight(count($scan), self::SCAN_SIZE * $scale)
            + $this->text->blockHeight(count($link), self::LINK_SIZE * $scale) + $margin;

        $page = imagecreatetruecolor($width, $height);
        imagefill($page, 0, 0, 0xFFFFFF);
        $centre = intdiv($width, 2);

        $y = $margin;
        if ($header instanceof GdImage) {
            imagecopy($page, $header, $centre - intdiv(imagesx($header), 2), $y, 0, 0, imagesx($header), imagesy($header));
            $y += $headerHeight;
        } else {
            $y = $this->text->draw($page, $header, PosterText::BOLD, self::MARKETPLACE_SIZE * $scale, self::INK, $centre, $y);
        }

        $y += (int) round(self::NAME_ABOVE * $scale);
        $y = $this->text->draw($page, $name, PosterText::BOLD, $nameSize, self::INK, $centre, $y);
        $y += (int) round(self::NAME_BELOW * $scale);

        imagerectangle($page, $margin - 1, $y, $margin + $side, $y + $side + 1, self::QR_BORDER);
        imagecopy($page, $code, $margin, $y + 1, 0, 0, $side, $side);
        $y += $side + 2 + (int) round(self::SCAN_ABOVE * $scale);

        $y = $this->text->draw($page, $scan, PosterText::BOLD, self::SCAN_SIZE * $scale, self::INK, $centre, $y);
        $y += (int) round(self::SCAN_BELOW * $scale);
        $this->text->draw($page, $link, PosterText::REGULAR, self::LINK_SIZE * $scale, self::LINK_INK, $centre, $y);

        ob_start();
        imagepng($page, null, 6);

        return (string) ob_get_clean();
    }

    /**
     * The logo scaled to its poster height (narrower than the code), or the
     * marketplace name's lines when there is no logo; and the height it takes.
     *
     * @return array{0: GdImage|list<string>, 1: int}
     */
    private function header(PosterContent $content, float $scale, int $maxWidth): array
    {
        $logo = $this->logo->image();

        if ($logo === null) {
            $size = self::MARKETPLACE_SIZE * $scale;
            $lines = $this->text->wrap($content->marketplace, PosterText::BOLD, $size, $maxWidth);

            return [$lines, $this->text->blockHeight(count($lines), $size)];
        }

        $ratio = min(self::LOGO_HEIGHT * $scale / imagesy($logo), $maxWidth / imagesx($logo));
        $width = max(1, (int) round(imagesx($logo) * $ratio));
        $height = max(1, (int) round(imagesy($logo) * $ratio));
        $scaled = imagecreatetruecolor($width, $height);
        imagecopyresampled($scaled, $logo, 0, 0, 0, 0, $width, $height, imagesx($logo), imagesy($logo));

        return [$scaled, $height];
    }

    /**
     * The store name's lines and size: the PDF's step-down by length, then
     * smaller still while it takes more than MAX_NAME_LINES lines.
     *
     * @return array{0: list<string>, 1: float}
     */
    private function name(PosterContent $content, float $scale, int $maxWidth): array
    {
        $size = $content->nameSize() * $scale;

        while (true) {
            $lines = $this->text->wrap($content->storeName, PosterText::BOLD, $size, $maxWidth);

            if (count($lines) <= self::MAX_NAME_LINES || $size <= self::MIN_NAME_SIZE * $scale) {
                return [$lines, $size];
            }

            $size = max(self::MIN_NAME_SIZE * $scale, $size * 0.85);
        }
    }
}
