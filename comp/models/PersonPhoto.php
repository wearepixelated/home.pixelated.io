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
use homeadmin\core\ImageUpload;

/**
 * A person's picture. What comes in is never trusted: the real type is read from the bytes, the image is decoded and
 * written out again as a square WebP ( so nothing hidden in the upload, and no location data in a phone photo, is kept ),
 * and the file gets a name we choose. Stored under public/assets/media/images/people/ ( git ignored, kept by the deploy ).
 */
final class PersonPhoto
{
    public const URL = '/assets/media/images/people/';

    private const SIZE = 384;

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
        [$image, $hash] = ImageUpload::fromUpload($upload);
        $file = $person_id . '-' . substr($hash, 0, 8) . '.webp';
        ImageUpload::saveWebp(ImageUpload::square($image, self::SIZE), self::dir(), $file);
        return $file;
    }

    /**
     * What a person form asks to do with the picture: a new file, the remove tick, or nothing. Does not touch the
     * database or the old file, the caller stores the result, then deletes the old one.
     *
     * @param      array|null  $upload  $_FILES['photo']
     *
     * @return     string|null|false  the new file name, null for "no picture now", false for "leave it"
     *
     * @throws     \RuntimeException  as store()
     */
    public static function fromRequest(int $person_id, ?array $upload, bool $remove, ?string $old)
    {
        if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            return self::store($person_id, $upload);
        }
        return ($remove && $old) ? null : false;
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
}
