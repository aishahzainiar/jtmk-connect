<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** Draws an uploaded picture again as a small JPEG. This also drops hidden details, such as where it was taken. */
class SquarePhoto
{
    private const int SIZE = 400;

    public static function from(UploadedFile $file): string
    {
        $source = @imagecreatefromstring((string) $file->get());

        if ($source === false) {
            throw ValidationException::withMessages(['photo' => __('ui.staff.invalid.photo')]);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $square = imagecreatetruecolor(self::SIZE, self::SIZE);

        // JPEG has no transparency, so the background becomes white.
        imagefill($square, 0, 0, (int) imagecolorallocate($square, 255, 255, 255));
        imagecopyresampled($square, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), self::SIZE, self::SIZE, $side, $side);

        ob_start();
        imagejpeg($square, null, 82);

        return (string) ob_get_clean();
    }
}
