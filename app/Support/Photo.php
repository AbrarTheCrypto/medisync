<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * A photo from a phone, drawn again as a new JPEG: smaller, the right way up,
 * and without hidden data (GPS, scripts). Only this new picture is used, never the upload itself.
 */
class Photo
{
    /** $field is the name of the form field, for the message when the file is not a picture. */
    public static function redraw(UploadedFile $upload, string $field, int $longestSide): string
    {
        $image = @imagecreatefromstring($upload->getContent());

        if (! $image) {
            throw ValidationException::withMessages([$field => __('This picture can not be opened. Try another photo.')]);
        }

        $scale = min(1, $longestSide / max(imagesx($image), imagesy($image)));
        [$width, $height] = [max(1, (int) (imagesx($image) * $scale)), max(1, (int) (imagesy($image) * $scale))];

        $clean = imagecreatetruecolor($width, $height);
        imagefill($clean, 0, 0, imagecolorallocate($clean, 255, 255, 255));
        imagecopyresampled($clean, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        // A phone saves every photo the same way and only notes how it was held. The new picture has no notes, so turn it.
        $held = function_exists('exif_read_data') ? (int) (@exif_read_data($upload->getRealPath())['Orientation'] ?? 1) : 1;
        $clean = imagerotate($clean, [3 => 180, 6 => 270, 8 => 90][$held] ?? 0, 0);

        ob_start();
        imagejpeg($clean, null, 85);

        return ob_get_clean();
    }
}
