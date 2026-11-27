<?php


/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:53:23
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/Application.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2025-09-10 09:05:07

------------------------------------------------------------------------------*/

namespace homeadmin\core;

use homeadmin\core\db\Database;

/** @package homeadmin\core */
class Application
{
    public static Application $app;
    public static string $ROOT_DIR;
    public string $userClass;
    public string $layout = 'main';
    public Router $router;
    public Request $request;
    public Response $response;
    public ?Controller $controller = null;
    public Database $db;
    public Session $session;
    public View $view;
    public bool|null|UserModel $user;

    public function __construct($rootDir, $config)
    {
        $this->user = null;
        $this->userClass = $config['userClass'];
        self::$ROOT_DIR = $rootDir;
        self::$app = $this;
        $this->request = new Request();
        $this->response = new Response();
        $this->router = new Router($this->request, $this->response);
        $this->db = new Database($config['db']);
        $this->session = new Session();
        $this->view = new View();

        $userId = Application::$app->session->get('user');
        
        if ($userId) {
            $key = $this->userClass::primaryKey();
            $this->user = $this->userClass::get([$key => $userId, 'active' => 1]) ?: null;

            // A user who was switched off, or deleted, is signed out on their next request
            if (!$this->user) {
                $this->logout();
            }
        }
    }


    /**
     * Determines if guest.
     *
     * @return     bool  True if guest, False otherwise.
     */
    public static function isGuest()
    {
        return !self::$app->user;
    }
    

    /**
     * Log a user in
     *
     * @param      UserModel  $user   The user
     *
     * @return     bool       user logged in
     */
    public function login(UserModel $user)
    {
        $this->user = $user;
        $primaryKey = $user->primaryKey();
        $value = $user->{$primaryKey};
        Application::$app->session->set('user', $value);
        $user->updateSessionId();
        return true;
    }


    /**
     * Log a user out
     */
    public function logout()
    {
        $this->user = null;
        self::$app->session->remove('user');
    }


    /**
     * Determine route and run application
     */
    public function run()
    {
        try {
            echo $this->router->resolve();
        } catch (\Exception $e) {
            // PDOException codes are SQLSTATE strings ( "42S22" ), only an int is an HTTP status
            if (is_int($e->getCode()) && $e->getCode() >= 400 && $e->getCode() < 600) {
                http_response_code($e->getCode());
            }
            echo $this->router->renderView('_error', [
                'exception' => $e,
            ]);
        }
    }


    /**
     * Determine error reporting LEVEL based ON ENV
     */
    public function set_error_reporting()
    {

        match($_ENV['ENV']) {
            'DEV' => error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED),
            'TEST' => error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED),
            'STAGING' => error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED),
            'LIVE' => error_reporting(0),
            default => error_reporting(0)
        };
    }


}