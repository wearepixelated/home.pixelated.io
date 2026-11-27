<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:53:52
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/Controller.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2024-03-15 07:55:49

------------------------------------------------------------------------------*/

namespace homeadmin\core;

use homeadmin\core\exception\ForbiddenException;
use homeadmin\core\middlewares\BaseMiddleware;

/** @package homeadmin\core */
class Controller
{
    public string $layout = 'main';
    public string $action = '';

    public array $errors = [];

    
    protected array $middlewares = [];


    /**
     * The session's CSRF token, made on first use. A form that makes or changes a login carries it and the POST checks it, so a page
     * on another site can not post the form for a signed in member of staff.
     *
     * @return     string  token
     */
    public function csrfToken(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    /**
     * The hidden input for a form
     *
     * @return     string  html
     */
    public function csrfField(): string
    {
        return '<input type="hidden" name="csrf" value="' . $this->csrfToken() . '">';
    }

    /**
     * Refuse a POST that did not come from one of our forms
     *
     * @throws     ForbiddenException  token missing or wrong
     */
    protected function checkCsrf(): void
    {
        if (!hash_equals($this->csrfToken(), (string) ($_POST['csrf'] ?? ''))) {
            throw new ForbiddenException('That form has expired. Go back, reload the page and try again.');
        }
    }

    /**
     * Is the signed in user an admin ( the only other role is a plain user )
     *
     * @return     bool  admin
     */
    public function isAdmin(): bool
    {
        return Application::$app->user?->role === 'admin';
    }

    /**
     * Sets the layout.
     *
     * @param      <type>  $layout  The layout
     */
    public function setLayout($layout): void
    {
        $this->layout = $layout;
    }

    /**
     * Render the full page
     *
     * @param      <type>  $view    The view
     * @param      array   $params  The parameters
     *
     * @return     string  ( description_of_the_return_value )
     */
    public function render($view, $params = []): string
    {
        return Application::$app->router->renderView($view, $params);
    }

    /**
     * Render the explicit view ( useful for Ajax )
     *
     * @param      <type>  $view    The view
     * @param      array   $params  The parameters
     *
     * @return     string  ( description_of_the_return_value )
     */
    public function renderViewOnly($view, $params = []): string
    {
        return Application::$app->router->renderViewOnly($view, $params);
    }

    /**
     * Register Middleware
     *
     * @param      \homeadmin\core\middlewares\BaseMiddleware  $middleware  The middleware
     */
    public function registerMiddleware(BaseMiddleware $middleware)
    {
        $this->middlewares[] = $middleware;
    }

    /**
     * Gets the middlewares.
     *
     * @return     array  The middlewares.
     */
    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    /**
     * Gets the errors.
     *
     * @return     <type>  The errors.
     */
    public function getErrors()
    {
        return $this->errors;
    }

    /**
     * Sets the errors.
     *
     * @param      array  $errors  The errors
     */
    public function setErrors( array $errors )
    {
        $this->errors = (array) $errors;
    }

    /**
     * Gets the error.
     *
     * @param      <type>       $attribute  The attribute
     *
     * @return     bool|string  The error.
     */
    public function getError($attribute = null )
    {
        if( array_key_exists($attribute, $this->errors) ) {
            $errors = $this->errors[$attribute] ?? [];
            return '<p class="err">' . $errors[0] . '</p>';
        }
        return false;
    }

   
    
}