<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 21:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/PersonPhoto.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\Application;

/**
 * A person's picture. What comes in is never trusted: the real type is read from the bytes, the image is decoded and
 * written out again as a square WebP ( so nothing hidden in the upload, and no location data in a phone photo, is kept ),
 * and the file gets a name we choose. Stored under public/assets/media/images/people/ ( git ignored, kept by the deploy ).
 */
final class PersonPhoto
{
    public const URL = '/assets/media/images/people/';

    private const MAX_BYTES = 10 * 1024 * 1024;
    private const MAX_PIXELS = 40_000_000;
    private const SIZE = 384;
    private const TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    private static function dir(): string
    {
        return Application::$ROOT_DIR . '/public/assets/media/images/people/';
    }

    /**
     * Turn an upload into the person's picture
     *
     * @param      int    $person_id  whose
     * @param      array  $upload     one entry of $_FILES
     *
     * @return     string  the stored file name
     *
     * @throws     \RuntimeException  with a message that is fine to show the person
     */
    public static function store(int $person_id, array $upload): string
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

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $size = @getimagesize($path);
        if (!in_array($mime, self::TYPES, true) || !$size || $size[0] < 64 || $size[1] < 64) {
            throw new \RuntimeException('Use a JPEG, PNG, WebP or GIF picture, at least 64 pixels across.');
        }
        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw new \RuntimeException('That picture is huge. Resize it a little and try again.');
        }

        $bytes = (string) file_get_contents($path);
        $image = @imagecreatefromstring($bytes);
        if (!$image) {
            throw new \RuntimeException('That file could not be read as a picture.');
        }

        // phones store a sideways photo as upright pixels plus a note: apply the note
        $turn = $mime === 'image/jpeg' ? self::orientation($bytes) : 1;
        $image = match ($turn) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        // the middle square, at one size for everyone
        $w = imagesx($image);
        $h = imagesy($image);
        $side = min($w, $h);
        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($square, false);
        imagesavealpha($square, true);
        imagecopyresampled($square, $image, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), self::SIZE, self::SIZE, $side, $side);

        $file = $person_id . '-' . substr(sha1($bytes), 0, 8) . '.webp';
        $target = self::dir() . $file;
        $temp = $target . '.tmp';
        if (!is_dir(self::dir()) || !imagewebp($square, $temp, 82) || !rename($temp, $target)) {
            @unlink($temp);
            throw new \RuntimeException('The picture could not be saved. Tell Scott, the folder may not be writable.');
        }

        return $file;
    }

    /**
     * Remove a stored picture. A name that is not one of ours is ignored.
     */
    public static function delete(?string $file): void
    {
        if ($file && preg_match('/^\d+-[a-f0-9]{8}\.webp$/', $file)) {
            @unlink(self::dir() . $file);
        }
    }

    public static function url(?string $file): ?string
    {
        return ($file && preg_match('/^\d+-[a-f0-9]{8}\.webp$/', $file)) ? self::URL . $file : null;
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
