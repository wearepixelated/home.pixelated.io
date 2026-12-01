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
use homeadmin\core\Input;
use homeadmin\models\DietNeeds;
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
     * The family's own record with this id, or null. Someone else's row is never returned, whatever id was sent.
     *
     * @param      class-string  $model  a DbModel with an id and a family_id
     */
    protected function owned(string $model, int $id): ?object
    {
        return $id > 0 ? ($model::get(['id' => $id, 'family_id' => $this->family()]) ?: null) : null;
    }

    /**
     * The family's own record when an id was sent, or a new empty one when it was not ( a form that adds or edits )
     */
    protected function ownedOrNew(string $model, int $id): ?object
    {
        return $id ? $this->owned($model, $id) : new $model();
    }

    /**
     * Send the person back with "That <what> could not be found"
     */
    protected function missing(string $url, string $what): string
    {
        return $this->go($url, null, 'That ' . $what . ' could not be found');
    }

    /**
     * A trimmed text field from the form or query string
     */
    protected function text(string $key, int $max = 255): string
    {
        return Input::text($_POST + $_GET, $key, $max);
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
     * The diet needs the person asked for: the key's list when it was sent ( even empty: they switched everything off ),
     * else the given default ( the household's needs, or none )
     *
     * @param      string[]  $default  what to use when the request did not say
     */
    protected function needs(string $key, array $default): array
    {
        $sent = $_POST[$key] ?? $_GET[$key] ?? null;
        // a form of checkboxes sends nothing at all when every box is off: its marker ( <key>_sent ) says it was submitted
        $submitted = isset($_POST[$key . '_sent']) || isset($_GET[$key . '_sent']);
        return ($sent === null && !$submitted) ? $default : DietNeeds::clean($sent ?? []);
    }

    /**
     * Run at the top of every POST action: refuses a form that did not come from us
     */
    protected function guard(): void
    {
        $this->checkCsrf();
    }

    /**
     * Did the page's own script send this ( fetch, with the X-Enhance header ) rather than a form post: it wants to know it worked, not to be sent a page
     */
    protected function enhanced(): bool
    {
        return ($_SERVER['HTTP_X_ENHANCE'] ?? '') === '1';
    }

    /**
     * Like go(), but for a request from the page's own script ( named answer: ShoppingController has its own finish ): an empty 204 when it worked, 422 when it did not. A plain form post still gets the redirect.
     *
     * @return     string  nothing to render
     */
    protected function answer(string $url, bool $worked = true, ?string $success = null, ?string $fail = null): string
    {
        if ($this->enhanced()) {
            Application::$app->response->statusCode($worked ? 204 : 422);
            return '';
        }
        return $this->go($url, $worked ? $success : null, $worked ? null : ($fail ?? 'That did not work'));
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
