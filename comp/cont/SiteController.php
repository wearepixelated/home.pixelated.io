<?php
/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2021-02-17 08:46:26
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/cont/SiteController.php
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2025-09-16 12:32:12

------------------------------------------------------------------------------*/

namespace homeadmin\cont;

use homeadmin\core\Application;
use homeadmin\core\Controller;
use homeadmin\core\Request;
use homeadmin\core\Response;
use homeadmin\models\LoginForm;

/** @package homeadmin\cont */
class SiteController extends Controller
{

    /**
     * log a user in
     *
     * @param      \homeadmin\core\Request  $request  The request
     *
     * @return     bool|string        success or redirect
     */
    public function login(Request $request): bool|string
    {
        $loginForm = new LoginForm();
        if ($request->getMethod() === 'post') {
            $loginForm->loadData($_POST);
            if ($loginForm->validate() && $loginForm->login()) {
                Application::$app->response->redirect('/');
                return true;
            }
        }
        $this->setLayout('auth');
        return $this->render('login', [
            'model' => $loginForm
        ]);
    }

    /**
     * Log a user out
     *
     * @param      \homeadmin\core\Request   $request   The request
     * @param      \homeadmin\core\Response  $response  The response
     */
    public function logout(Request $request, Response $response)
    {
        if ($request->getMethod() === 'get') {
            Application::$app->logout();
            $response->redirect('/');
        }
    }
}
