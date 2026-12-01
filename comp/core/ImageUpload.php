<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Date:    2026-12-01 19:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/ImageUpload.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\core;

/**
 * Pictures that come from outside. What comes in is never trusted: the real type is read from the bytes, the image is
 * decoded and written out again as WebP ( so nothing hidden in the file, and no location data in a phone photo, is kept ),
 * and the caller picks the file name. Used by PersonPhoto and RecipePhoto, so the checks live once.
 */
final class ImageUpload
{
    public const MAX_BYTES = 10 * 1024 * 1024;

    private const MAX_PIXELS = 40_000_000;
    private const TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /**
     * Decode one entry of $_FILES
     *
     * @return     array  [ \GdImage, sha1 of the bytes ]
     *
     * @throws     \RuntimeException  with a message that is fine to show the person
     */
    public static function fromUpload(array $upload): array
    {
        $problem = match ($upload['error'] ?? UPLOAD_ERR_NO_FILE) {
            UPLOAD_ERR_OK => null,
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'That picture is too big. Pick one under 10 MB.',
            UPLOAD_ERR_NO_FILE => 'Choose a picture first.',
            default => 'The picture did not upload. Try again.',
        };
        if ($problem) {
            throw new \RuntimeException($problem);
        }

        $path = (string) $upload['tmp_name'];
        if (!is_uploaded_file($path) || filesize($path) > self::MAX_BYTES) {
            throw new \RuntimeException('That picture is too big. Pick one under 10 MB.');
        }
        return self::fromBytes((string) file_get_contents($path));
    }

    /**
     * Decode the bytes of a picture, turned upright
     *
     * @return     array  [ \GdImage, sha1 of the bytes ]
     *
     * @throws     \RuntimeException  with a message that is fine to show the person
     */
    public static function fromBytes(string $bytes): array
    {
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new \RuntimeException('That picture is too big. Pick one under 10 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $size = @getimagesizefromstring($bytes);
        if (!in_array($mime, self::TYPES, true) || !$size || $size[0] < 64 || $size[1] < 64) {
            throw new \RuntimeException('Use a JPEG, PNG, WebP or GIF picture, at least 64 pixels across.');
        }
        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw new \RuntimeException('That picture is huge. Resize it a little and try again.');
        }

        $image = @imagecreatefromstring($bytes);
        if (!$image) {
            throw new \RuntimeException('That file could not be read as a picture.');
        }
        // a GIF or an 8 bit PNG is palette based, which WebP can not be written from
        imagepalettetotruecolor($image);

        // phones store a sideways photo as upright pixels plus a note: apply the note
        $turn = $mime === 'image/jpeg' ? self::orientation($bytes) : 1;
        $image = match ($turn) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
        return [$image, sha1($bytes)];
    }

    /**
     * The middle square of a picture, at one size
     */
    public static function square(\GdImage $image, int $side): \GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $crop = min($w, $h);
        $out = self::blank($side, $side);
        imagecopyresampled($out, $image, 0, 0, intdiv($w - $crop, 2), intdiv($h - $crop, 2), $side, $side, $crop, $crop);
        return $out;
    }

    /**
     * The same picture no wider than $max ( never made bigger )
     */
    public static function scaled(\GdImage $image, int $max): \GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        if ($w <= $max) {
            return $image;
        }
        $height = max(1, (int) round($h * $max / $w));
        $out = self::blank($max, $height);
        imagecopyresampled($out, $image, 0, 0, 0, 0, $max, $height, $w, $h);
        return $out;
    }

    /**
     * Write a picture as WebP into a folder, through a temporary name so a half written file is never served
     *
     * @throws     \RuntimeException  when the folder is not writable
     */
    public static function saveWebp(\GdImage $image, string $dir, string $file): void
    {
        $target = $dir . $file;
        $temp = $target . '.tmp';
        if (!is_dir($dir) || !imagewebp($image, $temp, 82) || !rename($temp, $target)) {
            @unlink($temp);
            throw new \RuntimeException('The picture could not be saved. Tell Scott, the folder may not be writable.');
        }
    }

    private static function blank(int $w, int $h): \GdImage
    {
        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        return $out;
    }

    /**
     * The EXIF orientation of a JPEG ( 1 when there is none ), read by hand because the exif extension is not always there
     */
    private static function orientation(string $bytes): int
    {
        if (substr($bytes, 0, 2) !== "\xFF\xD8") {
            return 1;
        }
        $i = 2;
        $length = min(strlen($bytes), 131072);
        while ($i + 4 < $length && $bytes[$i] === "\xFF") {
            $marker = ord($bytes[$i + 1]);
            $size = unpack('n', substr($bytes, $i + 2, 2))[1];
            if ($marker === 0xE1 && substr($bytes, $i + 4, 6) === "Exif\0\0") {
                $tiff = $i + 10;
                $little = substr($bytes, $tiff, 2) === 'II';
                $u16 = fn(int $o): int => unpack($little ? 'v' : 'n', substr($bytes, $tiff + $o, 2))[1] ?? 0;
                $u32 = fn(int $o): int => unpack($little ? 'V' : 'N', substr($bytes, $tiff + $o, 4))[1] ?? 0;
                $ifd = $u32(4);
                $entries = $u16($ifd);
                for ($k = 0; $k < min($entries, 64); $k++) {
                    $entry = $ifd + 2 + 12 * $k;
                    if ($u16($entry) === 0x0112) {
                        return $u16($entry + 8);
                    }
                }
                return 1;
            }
            $i += 2 + $size;
        }
        return 1;
    }
}
