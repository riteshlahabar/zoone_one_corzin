<?php

declare(strict_types=1);

namespace App\Pictures;

use App\Exceptions\PictureRefusedException;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Stores a KYC or FSSAI paper on the private disk. A PDF is kept exactly as
 * sent; a photo or scan is reduced, but stays large enough to read small print.
 */
final class DocumentStore
{
    public const MIMES = ['pdf', 'jpg', 'jpeg', 'png'];

    public const PDF_MAX_KILOBYTES = 4096;

    /** Shown beside every document field. */
    public const HINT = 'PDF up to 4 MB, or a JPG or PNG photo up to 10 MB. We reduce photos automatically.';

    /** Reads after "It must be" when a file did not arrive at all. */
    public const LIMIT_TEXT = 'a PDF of 4 MB or smaller, or a photo of 10 MB or smaller';

    private const DISK = 'local';

    public function __construct(private readonly PictureStore $pictures) {}

    /**
     * @param  PicturePurpose  $purpose  ShopPhoto for the shop photograph only: it gets a small copy, no other paper does
     * @return array{original_name: string, path: string, mime: string, size_bytes: int} columns of seller_documents
     *
     * @throws RuntimeException with a message for the seller
     */
    public function store(UploadedFile $file, string $folder, PicturePurpose $purpose = PicturePurpose::Document): array
    {
        // Guessed from the content, so a .php renamed to .pdf is refused here too.
        $extension = strtolower((string) $file->guessExtension());

        if (! in_array($extension, self::MIMES, true)) {
            throw (new PictureRefusedException('Upload a PDF, JPG or PNG file.'))->about($file);
        }

        // Kept for display only, and basename-ed so a crafted name like
        // "../../x" cannot read as a path anywhere downstream.
        $name = mb_substr(basename((string) $file->getClientOriginalName()), 0, 255);

        if ($extension === 'pdf') {
            return ['original_name' => $name, ...$this->storePdf($file, $folder)];
        }

        $picture = $this->pictures->prepare($file, $purpose);

        return [
            'original_name' => self::nameFor($name, $picture),
            'path' => $this->pictures->write($picture, self::DISK, $folder),
            'mime' => $picture->mime(),
            'size_bytes' => $picture->size(),
        ];
    }

    /** The seller's file name, with the ending of what is really stored. */
    public static function nameFor(string $original, ReducedPicture $picture): string
    {
        $ending = strtolower(pathinfo($original, PATHINFO_EXTENSION));

        return $ending === $picture->extension || ($ending === 'jpeg' && $picture->extension === 'jpg')
            ? $original
            : mb_substr(pathinfo($original, PATHINFO_FILENAME), 0, 250).'.'.$picture->extension;
    }

    /** @return array{path: string, mime: string, size_bytes: int} */
    private function storePdf(UploadedFile $file, string $folder): array
    {
        if ((int) $file->getSize() > self::PDF_MAX_KILOBYTES * 1024) {
            throw (new PictureRefusedException('A PDF must be '.(self::PDF_MAX_KILOBYTES / 1024).' MB or smaller.'))->about($file);
        }

        $path = $file->store($folder, self::DISK);

        if ($path === false) {
            throw new RuntimeException('The document could not be stored. Please try again.');
        }

        return ['path' => $path, 'mime' => 'application/pdf', 'size_bytes' => (int) $file->getSize()];
    }
}
