<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-23 09:20:42
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/Tools.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2025-01-07 11:39:48

------------------------------------------------------------------------------*/

namespace homeadmin\core;

/** @package homeadmin\core */
class Tools
{

    /**
     * Generate a hashed password
     *
     * @param      string  $password  The password
     *
     * @return     string  ( description_of_the_return_value )
     */
    public static function genPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }


    /**
     * Creates a url slug from a string.
     *
     * @param      ?string  $urlString  The url string
     *
     * @return     string  slugged string
     */
    public static function slug(?string $urlString): string
    {
        $urlString = htmlspecialchars_decode($urlString, ENT_QUOTES);
        $urlString = trim($urlString);
        $urlString = preg_replace('/[\']+/', '', $urlString);
        $slug = preg_replace('/[^A-Za-z0-9-]+/', '-', $urlString);
        $slug = preg_replace('/-+/', '-', $slug); // Replace multiple hyphens with a single hyphen
        return rtrim(strtolower($slug), '-');
    }

    /**
     * Escape text for HTML. Values that came in through the request are already entity encoded,
     * so existing entities are left alone rather than encoded twice.
     *
     * @param      mixed   $value  The value
     *
     * @return     string  safe html
     */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8', false);
    }

    /**
     * A public asset's url with the file's modified time on the end, so a browser fetches it again
     * the moment the file changes and never before ( /assets/css/main.css?v=1760951234 ).
     * A file that is not there is left without a version rather than failing the page.
     *
     * @param      string  $path   url path under public/, starting with a slash
     *
     * @return     string  the url, versioned
     */
    public static function asset(string $path): string
    {
        $mtime = @filemtime(Application::$ROOT_DIR . '/public' . $path);
        return $mtime ? $path . '?v=' . $mtime : $path;
    }

}
