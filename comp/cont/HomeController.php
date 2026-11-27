<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 22:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/HomeController.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\core\Application;
use homeadmin\core\Controller;
use homeadmin\models\Family;

/**
 * What every page controller here shares: the family scope, raw form input ( not the HTML encoded getBody(),
 * output is escaped by Tools::e instead ), the CSRF check and the flash-then-redirect.
 */
abstract class HomeController extends Controller
{
    protected function family(): int
    {
        return Family::id();
    }

    /**
     * A trimmed text field from the form or query string
     */
    protected function text(string $key, int $max = 255): string
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? '';
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    protected function int(string $key): int
    {
        return (int) $this->text($key, 12);
    }

    /**
     * A Y-m-d date field, or $default when it is blank or not a real date
     */
    protected function date(string $key, ?string $default = null): ?string
    {
        $value = $this->text($key, 10);
        $parsed = \DateTime::createFromFormat('Y-m-d', $value);
        return ($parsed && $parsed->format('Y-m-d') === $value) ? $value : $default;
    }

    /**
     * An array field ( ingredient rows ) from the form
     */
    protected function list(string $key): array
    {
        return is_array($_POST[$key] ?? null) ? $_POST[$key] : [];
    }

    /**
     * Run at the top of every POST action: refuses a form that did not come from us
     */
    protected function guard(): void
    {
        $this->checkCsrf();
    }

    /**
     * Flash a message and send the browser on
     *
     * @return     string  nothing to render
     */
    protected function go(string $url, ?string $success = null, ?string $fail = null): string
    {
        if ($fail !== null) {
            Application::$app->session->setFlash('fail', $fail);
        } elseif ($success !== null) {
            Application::$app->session->setFlash('success', $success);
        }
        Application::$app->response->redirect($url);
        return '';
    }
}
