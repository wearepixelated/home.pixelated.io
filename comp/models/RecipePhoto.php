<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Date:    2026-12-01 19:20:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/RecipePhoto.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models;

use homeadmin\core\Application;
use homeadmin\core\ImageUpload;
use homeadmin\core\SafeDownload;

/**
 * The picture files of recipes, nothing about which recipe has which ( that is RecipeImage ).
 * Two kinds of file name, told apart here and nowhere else:
 *   fetched   "dal.jpg"             public/assets/media/recipes/         committed, put there by dev/bin/fetch_recipe_images.py
 *   uploaded  "up-12-1a2b3c4d.webp" public/assets/media/images/recipes/  git ignored, kept by the deploy
 */
final class RecipePhoto
{
    private const FETCHED_URL = '/assets/media/recipes/';
    private const UPLOADED_URL = '/assets/media/images/recipes/';
    private const UPLOADED_NAME = '/^up-\d+-[a-f0-9]{8}\.webp$/';
    private const WIDTH = 900;

    private static function dir(): string
    {
        return Application::$ROOT_DIR . '/public' . self::UPLOADED_URL;
    }

    /**
     * The web path of a stored photo, or null when there is none
     */
    public static function url(?string $file): ?string
    {
        if (!$file) {
            return null;
        }
        return preg_match(self::UPLOADED_NAME, $file) ? self::UPLOADED_URL . $file : self::FETCHED_URL . rawurlencode($file);
    }

    /**
     * What a photo form sent: a file upload, or a link to download, or nothing
     *
     * @param      array|null  $upload  $_FILES['photo']
     * @param      string      $url     the pasted link, blank when none
     *
     * @return     string|null  the stored file name, or null when the form held neither
     *
     * @throws     \RuntimeException  with a message that is fine to show the person
     */
    public static function fromRequest(int $recipe_id, ?array $upload, string $url): ?string
    {
        if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            return self::store($recipe_id, ImageUpload::fromUpload($upload));
        }
        if ($url !== '') {
            return self::store($recipe_id, ImageUpload::fromBytes(SafeDownload::get($url, ImageUpload::MAX_BYTES)));
        }
        return null;
    }

    /**
     * Remove an uploaded photo's file. A fetched one is part of the code and is left alone.
     */
    public static function delete(?string $file): void
    {
        if ($file && preg_match(self::UPLOADED_NAME, $file)) {
            @unlink(self::dir() . $file);
        }
    }

    /**
     * @param      array  $decoded  [ \GdImage, sha1 ] from ImageUpload
     */
    private static function store(int $recipe_id, array $decoded): string
    {
        [$image, $hash] = $decoded;
        $file = 'up-' . $recipe_id . '-' . substr($hash, 0, 8) . '.webp';
        ImageUpload::saveWebp(ImageUpload::scaled($image, self::WIDTH), self::dir(), $file);
        return $file;
    }
}
