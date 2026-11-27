<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:56:14
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/Router.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2023-09-01 08:58:22

------------------------------------------------------------------------------*/

namespace homeadmin\core;

// use homeadmin\core\exception\NotFoundException;

class Router
{
    private Request $request;
    private Response $response;
    private array $routeMap = [];
   

    public function __construct(Request $request, Response $response)
    {
        $this->request = $request;
        $this->response = $response;

    }

    /**
     * Set a GET routeMap
     *
     * @param      string  $url       The url
     * @param      <type>  $callback  The callback
     */
    public function get(string $url, $callback)
    {
        $this->routeMap['get'][$url] = $callback;
    }

    /**
     * Set a POST routeMap
     *
     * @param      string  $url       The url
     * @param      <type>  $callback  The callback
     */
    public function post(string $url, $callback)
    {
        $this->routeMap['post'][$url] = $callback;
    }


    /**
     * Set a POST/JSON routeMap
     *
     * @param      string  $url       The url
     * @param      <type>  $callback  The callback
     */
    public function json(string $url, $callback)
    {
        $this->routeMap['json'][$url] = $callback;
    }


    /**
     * Resolve a route
     *
     * @return     func  ( description_of_the_return_value )
     */
    public function resolve()
    {
        $method = ( $this->request->isJson() ) ? 'json' : $this->request->getMethod();
        $url = $this->request->getUrl();
        $callback = $this->routeMap[$method][$url] ?? false;

        if ( Application::isGuest() && $callback[1] != 'login' && Application::$app->request->url != '/holding' ){
            /* throw new NotFoundException(); */
            http_response_code(404);
            return  $this->response->redirect('/login');
        }elseif (!$callback) {
            /* throw new NotFoundException(); */
            http_response_code(404);
            return $this->renderView('fourofour/fourofour');
        }

        if (is_string($callback)) {
            return $this->renderView($callback);
        }
        if (is_array($callback)) {
            /**
             * @var $controller \homeadmin\core\Controller
             */
            $controller = new $callback[0];
            $controller->action = $callback[1];
            Application::$app->controller = $controller;
            $middlewares = $controller->getMiddlewares();
            foreach ($middlewares as $middleware) {
                $middleware->execute();
            }
            $callback[0] = $controller;
        }
        return call_user_func($callback, $this->request, $this->response);
    }

    /**
     * Return a renderView
     *
     * @param      string  $view    The view
     * @param      array   $params  The parameters
     *
     * @return     string  renderView HTMl Full Page
     */
    public function renderView(string $view, $params = []): string
    {
        return Application::$app->view->renderView($view, $params);
    }

    /**
     * Return a renderViewOnly ( useful for ajax )
     *
     * @param      string  $view    The view
     * @param      array   $params  The parameters
     *
     * @return     <type>  renderView HTMl only
     */
    public function renderViewOnly(string $view, $params = [])
    {
        return Application::$app->view->renderViewOnly($view, $params);
    }
}
